<?php

namespace App\Http\Controllers;

use App\Models\ExportDocument;
use App\Models\Product;
use App\Services\Documents\DocumentDefinitions;
use App\Services\Documents\DocumentGenerator;
use App\Services\Documents\DocumentNumber;
use App\Services\Documents\DocumentPrefiller;
use App\Services\Products\ExportDocumentPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Export Documents module (Generate Document).
 * Reads product and exporter data ONLY through ExportDocumentPayload and
 * never writes to products.
 *
 * Save actions on the form (field "action"):
 *   draft    -> save what is typed (nothing mandatory), stay on the editor
 *   preview  -> save as draft, then open the preview
 *   generate -> full validation, then create the DOCX file
 */
class DocumentController extends Controller
{
    private const ACTIONS = ['draft', 'preview', 'generate'];

    public function __construct(
        private readonly ExportDocumentPayload $payloads,
        private readonly DocumentPrefiller $prefiller,
        private readonly DocumentGenerator $generator,
    ) {
    }

    /** Export Document Center: pick a product + history of documents. */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        return view('documents.index', [
            'products' => Product::where('user_id', $userId)
                ->where('status', 'completed')
                ->latest('updated_at')
                ->get(),
            'documents' => ExportDocument::with('product')
                ->where('user_id', $userId)
                ->latest()
                ->get(),
            'types' => DocumentDefinitions::all(),
        ]);
    }

    /** Document Center of ONE product: summary, progress and the document checklist. */
    public function types(Request $request, string $productId)
    {
        $product = $this->findProduct($request, $productId);
        $payload = $this->payloads->forUser($request->user()->id, $productId);

        $documents = ExportDocument::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->latest()
            ->get()
            ->groupBy('document_type');

        $types = DocumentDefinitions::all();
        $available = array_filter($types, fn ($t) => $t['available']);
        $generatedTypes = collect($available)->filter(
            fn ($t, $key) => ($documents[$key] ?? collect())->contains('status', 'generated')
        )->count();

        return view('documents.types', [
            'product' => $product,
            'profileComplete' => (bool) $request->user()->exporterProfile?->isComplete(),
            'payload' => $payload,
            'hsUnverified' => $this->prefiller->hsIsUnverified($payload),
            'types' => $types,
            'documents' => $documents,
            'stats' => [
                'supported' => count($types),
                'available' => count($available),
                'drafts' => $documents->flatten()->where('status', 'draft')->count(),
                'generated' => $documents->flatten()->where('status', 'generated')->count(),
                'generated_types' => $generatedTypes,
                'percent' => count($available) > 0 ? (int) round($generatedTypes / count($available) * 100) : 0,
            ],
        ]);
    }

    /** Editor for a NEW document, pre-filled from the product and exporter profile. */
    public function create(Request $request, string $productId, string $type)
    {
        $product = $this->findProduct($request, $productId);
        abort_unless(DocumentDefinitions::available($type), 404);

        $payload = $this->payloads->forUser($request->user()->id, $productId);
        $values = $this->prefiller->forType($type, $payload, $this->referenceInvoiceNumber($request, $productId));

        return $this->editorView($type, $product->name, $values, [
            'autofilled' => $this->prefiller->autofilledKeys($values),
            'hsUnverified' => $this->prefiller->hsIsUnverified($payload),
            'action' => route('documents.store', [$productId, $type]),
            'method' => 'POST',
            'title' => 'Create '.DocumentDefinitions::get($type)['label'],
            'document' => null,
        ]);
    }

    public function store(Request $request, string $productId, string $type)
    {
        $this->findProduct($request, $productId);
        abort_unless(DocumentDefinitions::available($type), 404);

        $action = $this->action($request);
        $data = $this->validated($request, $type, $action !== 'generate');

        $payload = $this->payloads->forUser($request->user()->id, $productId);
        $values = $this->prefiller->forType($type, $payload, $this->referenceInvoiceNumber($request, $productId));
        $definition = DocumentDefinitions::get($type);

        $document = ExportDocument::create([
            'user_id' => $request->user()->id,
            'product_id' => $productId,
            'document_type' => $type,
            'document_number' => $data[$definition['number_field']] ?? null,
            'document_date' => $data[$definition['date_field']] ?? null,
            'status' => 'draft',
            'data' => $data,
            'source_snapshot' => array_merge($payload, [
                'document_meta' => ['autofilled' => $this->prefiller->autofilledKeys($values)],
            ]),
        ]);

        return $this->afterSave($document, $action);
    }

    /** Preview (paper view) + final review. */
    public function show(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);
        $data = $document->data;
        $hsUnverified = $this->prefiller->hsIsUnverified($document->source_snapshot ?? []);

        return view('documents.show', [
            'document' => $document,
            'definition' => DocumentDefinitions::get($document->document_type),
            'totals' => $this->generator->totals($data),
            'hsUnverified' => $hsUnverified,
            'completion' => DocumentDefinitions::completion($document->document_type, $data),
            'checklist' => $this->checklist($document->document_type, $data, $hsUnverified),
        ]);
    }

    public function edit(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);

        return $this->editorView($document->document_type, $document->product->name ?? '', $document->data, [
            'autofilled' => $document->source_snapshot['document_meta']['autofilled'] ?? [],
            'hsUnverified' => $this->prefiller->hsIsUnverified($document->source_snapshot ?? []),
            'action' => route('documents.update', $document->id),
            'method' => 'PUT',
            'title' => 'Edit '.($document->document_number ?: 'draft document'),
            'document' => $document,
        ]);
    }

    public function update(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);
        $action = $this->action($request);
        $data = $this->validated($request, $document->document_type, $action !== 'generate');
        $definition = DocumentDefinitions::get($document->document_type);

        // Only this document's own data changes. The product is untouched.
        $document->update([
            'data' => $data,
            'document_number' => $data[$definition['number_field']] ?? null,
            'document_date' => $data[$definition['date_field']] ?? null,
            'status' => 'draft',
            'revision' => $document->revision + 1,
        ]);

        return $this->afterSave($document, $action);
    }

    /** "Generate DOCX" from the preview page, using the data already saved. */
    public function generate(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);
        $type = $document->document_type;

        // Re-run the same validation used by the form, including the invoice total
        // cross-field rule and the shared number normalizer.
        try {
            $this->validated(Request::create('/', 'POST', $document->data), $type, false);
        } catch (ValidationException $exception) {
            return redirect()->route('documents.edit', $document->id)->withErrors($exception->validator);
        }

        return $this->afterSave($document, 'generate');
    }

    public function download(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);

        abort_unless(
            $document->status === 'generated'
            && $document->file_path
            && Storage::disk($document->file_disk)->exists($document->file_path),
            404
        );

        $label = Str::slug(DocumentDefinitions::get($document->document_type)['label']);
        $number = Str::slug((string) $document->document_number);

        return Storage::disk($document->file_disk)->download($document->file_path, "{$label}-{$number}.docx");
    }

    // ---------------------------------------------------------------------

    private function editorView(string $type, string $productName, array $values, array $extra)
    {
        return view('documents.form', array_merge([
            'type' => $type,
            'definition' => DocumentDefinitions::get($type),
            'completionRules' => DocumentDefinitions::completionRules($type),
            'productName' => $productName,
            'sections' => DocumentDefinitions::sections($type),
            'values' => $values,
            'completion' => DocumentDefinitions::completion($type, $values),
        ], $extra));
    }

    private function action(Request $request): string
    {
        $action = (string) $request->input('action', 'generate');

        return in_array($action, self::ACTIONS, true) ? $action : 'generate';
    }

    private function afterSave(ExportDocument $document, string $action)
    {
        if ($action === 'generate') {
            try {
                $this->generator->generate($document);
            } catch (RuntimeException $e) {
                return redirect()->route('documents.edit', $document->id)
                    ->withErrors(['file' => 'Your data was saved, but the DOCX file could not be generated. Please try again.']);
            }

            return redirect()->route('documents.show', $document->id)
                ->with('success', 'Document generated successfully. You can review and download it below.');
        }

        if ($action === 'preview') {
            return redirect()->route('documents.show', $document->id)
                ->with('success', 'Draft saved. This is a preview; generate the DOCX when everything is complete.');
        }

        return redirect()->route('documents.edit', $document->id)
            ->with('success', 'Draft saved.');
    }


    private function validated(Request $request, string $type, bool $draft): array
    {
        $numberErrors = $this->normalizeNumbers($request, $type);

        // Fields whose number could not be read are reported with our own clear message,
        // so they are left out of the normal rules (no duplicate messages).
        $rules = array_diff_key(DocumentDefinitions::rules($type, $draft), $numberErrors);

        $validator = Validator::make($request->all(), $rules, DocumentDefinitions::messages($type));
        $validator->after(function ($validator) use ($numberErrors) {
            foreach ($numberErrors as $key => $message) {
                $validator->errors()->add($key, $message);
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $data = $validator->validated();

        // Cross-field rule (invoice only): the grand total can never be negative.
        // This rule applies only when generating, not when saving a draft.
        if (
            !$draft &&
            $type === DocumentDefinitions::COMMERCIAL_INVOICE &&
            $this->generator->totals($data)['grand_total'] < 0
        ) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot be larger than the total of the goods and other amounts.',
            ]);
        }

        return $data;
    }

    /**
     * Number fields are typed as text so people can use "12,5" or "1.000.000".
     * Ambiguous input such as "1.000" is rejected with a clear message instead of being guessed.
     * Readable numbers are written back into the request in a standard form ("1000.5").
     *
     * @return array<string,string> field => error message (only the fields that could not be read)
     */
    private function normalizeNumbers(Request $request, string $type): array
    {
        $errors = [];
        $normalized = [];

        foreach (DocumentDefinitions::fields($type) as $key => $field) {
            if (($field['input'] ?? '') !== 'number') {
                continue;
            }
            $raw = $request->input($key);
            if ($raw === null || trim((string) $raw) === '') {
                continue;
            }

            [$value, $error] = DocumentNumber::normalize((string) $raw);
            if ($error !== null) {
                $errors[$key] = $field['label'].': '.$error;
            } else {
                $normalized[$key] = $value;
            }
        }

        $request->merge($normalized);

        return $errors;
    }

    /** Number of the latest Commercial Invoice made for the same product (used by the Packing List). */
    private function referenceInvoiceNumber(Request $request, string $productId): ?string
    {
        $invoice = ExportDocument::where('user_id', $request->user()->id)
            ->where('product_id', $productId)
            ->where('document_type', DocumentDefinitions::COMMERCIAL_INVOICE)
            ->latest()
            ->first();

        $number = $invoice?->document_number;

        return ($number !== null && $number !== '') ? $number : null;
    }

    /** "Final review" items shown next to the preview. Computed from the data, never typed by hand. */
    private function checklist(string $type, array $data, bool $hsUnverified): array
    {
        $filled = fn ($v) => is_string($v) ? trim($v) !== '' : ($v !== null && $v !== '');
        $all = fn (array $keys) => collect($keys)->every(fn ($k) => $filled($data[$k] ?? null));
        $hs = ['label' => 'HS Code verified', 'ok' => ! $hsUnverified && $filled($data['hs_code'] ?? null)];

        return match ($type) {
            DocumentDefinitions::PACKING_LIST => [
                ['label' => 'Buyer details completed', 'ok' => $all(['buyer_name', 'buyer_address'])],
                ['label' => 'Goods and quantity completed', 'ok' => $all(['product_name', 'quantity', 'unit'])],
                ['label' => 'Packages, package type and weights completed', 'ok' => $all(['number_of_packages', 'package_type', 'net_weight_kg', 'gross_weight_kg'])],
                $hs,
            ],
            DocumentDefinitions::SHIPPING_INSTRUCTION => [
                ['label' => 'Shipper and consignee completed', 'ok' => $all(['shipper_name', 'shipper_address', 'consignee_name', 'consignee_address'])],
                ['label' => 'Ports of loading and destination completed', 'ok' => $all(['port_of_loading', 'port_of_destination'])],
                ['label' => 'Cargo (packages and gross weight) completed', 'ok' => $all(['goods_description', 'number_of_packages', 'package_type', 'gross_weight_kg'])],
                $hs,
            ],
            default => [
                ['label' => 'Buyer details completed', 'ok' => $all(['buyer_name', 'buyer_address'])],
                ['label' => 'Exporter identity (NIB or NPWP) provided', 'ok' => $filled($data['exporter_nib'] ?? null) || $filled($data['exporter_npwp'] ?? null)],
                ['label' => 'Goods, quantity and price completed', 'ok' => $all(['product_name', 'quantity', 'unit', 'unit_price'])],
                $hs,
            ],
        };
    }

    /** Only the owner's COMPLETED products can be used. Others get 404. */
    private function findProduct(Request $request, string $productId): Product
    {
        return Product::where('user_id', $request->user()->id)
            ->where('status', 'completed')
            ->findOrFail($productId);
    }

    private function findDocument(Request $request, string $documentId): ExportDocument
    {
        return ExportDocument::with('product')
            ->where('user_id', $request->user()->id)
            ->findOrFail($documentId);
    }
}

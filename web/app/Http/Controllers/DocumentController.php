<?php

namespace App\Http\Controllers;

use App\Models\ExportDocument;
use App\Models\ProductExportCase;
use App\Services\Documents\DocumentDefinitions;
use App\Services\Documents\DocumentGenerator;
use App\Services\Documents\DocumentNumber;
use App\Services\Documents\DocumentPrefiller;
use App\Services\Products\ExportDocumentPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * Export Documents module (Generate Document).
 * Reads identification results ONLY through ExportDocumentPayload and
 * never writes to product_export_cases.
 *
 * Save actions on the form (field "action"):
 *   draft    -> save what is typed (nothing mandatory), stay on the editor
 *   preview  -> save as draft, then open the preview
 *   generate -> full validation, then create the DOCX file
 */
class DocumentController extends Controller
{
    private const ACTIONS = ['draft', 'preview', 'generate'];
    private const HISTORY_PER_PAGE = 15;
    private const RECENT_ON_CENTER = 5;

    public function __construct(
        private readonly ExportDocumentPayload $payloads,
        private readonly DocumentPrefiller $prefiller,
        private readonly DocumentGenerator $generator,
    ) {
    }

    /** Export Document Center: pick an identified product + the most recent documents. */
    public function index(Request $request)
    {
        $userId = $request->user()->id;
        $documents = ExportDocument::with('exportCase')
            ->where('user_id', $userId)
            ->latest()
            ->limit(self::RECENT_ON_CENTER)
            ->get();

        return view('documents.index', [
            'cases' => ProductExportCase::where('user_id', $userId)
                ->where('status', 'completed')
                ->latest('classified_at')
                ->get(),
            'documents' => $documents,
            'rowStates' => $this->rowStates($documents),
            'totalDocuments' => ExportDocument::where('user_id', $userId)->count(),
            'types' => DocumentDefinitions::all(),
        ]);
    }

    /**
     * Document History: every document of the signed-in user (all four types), with search and filters.
     * Records are never removed here, even when the DOCX file is missing.
     */
    public function history(Request $request)
    {
        $userId = $request->user()->id;
        $types = DocumentDefinitions::all();

        // Unknown or malformed filter values (e.g. arrays) are ignored instead of failing the page.
        $param = fn (string $key): string => is_string($value = $request->query($key)) ? trim($value) : '';
        $q = Str::limit($param('q'), 100, '');
        $type = array_key_exists($param('type'), $types) ? $param('type') : '';
        $status = array_key_exists($param('status'), DocumentDefinitions::STATUSES) ? $param('status') : '';
        $cases = ProductExportCase::where('user_id', $userId)
            ->whereIn('id', ExportDocument::where('user_id', $userId)->select('product_export_case_id'))
            ->orderBy('product_name')
            ->get(['id', 'product_name']);
        $product = $cases->contains('id', $param('product')) ? $param('product') : '';

        $query = ExportDocument::with('exportCase')->where('user_id', $userId);

        if ($type !== '') {
            $query->where('document_type', $type);
        }
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($product !== '') {
            $query->where('product_export_case_id', $product);
        }
        if ($q !== '') {
            // Only unencrypted columns can be searched: document number and product name.
            // "!" is used as LIKE escape character so it works on PostgreSQL and SQLite (tests).
            $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($q)).'%';
            $query->where(function ($w) use ($like) {
                $w->whereRaw("LOWER(COALESCE(document_number, '')) LIKE ? ESCAPE '!'", [$like])
                    ->orWhereHas('exportCase', fn ($c) => $c->whereRaw("LOWER(COALESCE(product_name, '')) LIKE ? ESCAPE '!'", [$like]));
            });
        }

        $documents = $query->latest()->paginate(self::HISTORY_PER_PAGE)->withQueryString();

        return view('documents.history', [
            'documents' => $documents,
            'rowStates' => $this->rowStates($documents->getCollection()),
            'types' => $types,
            'statuses' => DocumentDefinitions::STATUSES,
            'cases' => $cases,
            'filters' => ['q' => $q, 'type' => $type, 'status' => $status, 'product' => $product],
            'filtered' => $q !== '' || $type !== '' || $status !== '' || $product !== '',
        ]);
    }

    /** Document Center of ONE product: summary, progress and the document checklist. */
    public function types(Request $request, string $caseId)
    {
        $case = $this->findCase($request, $caseId);
        $payload = $this->payloads->forUser($request->user()->id, $caseId);

        $documents = ExportDocument::where('user_id', $request->user()->id)
            ->where('product_export_case_id', $caseId)
            ->latest()
            ->get()
            ->groupBy('document_type');

        $types = DocumentDefinitions::all();
        $available = array_filter($types, fn ($t) => $t['available']);

        // File state of every generated document of this product, so a lost or unchecked file is never shown as "Generated".
        $allDocuments = $documents->flatten();
        $fileStates = $allDocuments
            ->filter(fn (ExportDocument $d) => $d->status === 'generated')
            ->mapWithKeys(fn (ExportDocument $d) => [$d->id => $this->fileState($d)]);
        $latestStates = collect($types)->map(fn ($t, $key) => ($latest = ($documents[$key] ?? collect())->first())
            ? ($fileStates[$latest->id] ?? $this->fileState($latest))
            : null);

        $generatedTypes = collect($available)->filter(
            fn ($t, $key) => ($documents[$key] ?? collect())->contains(
                fn (ExportDocument $d) => $d->status === 'generated' && ($fileStates[$d->id] ?? null) === 'available'
            )
        )->count();

        return view('documents.types', [
            'exportCase' => $case,
            'payload' => $payload,
            'hsUnverified' => $this->prefiller->hsIsUnverified($payload),
            'types' => $types,
            'documents' => $documents,
            'latestStates' => $latestStates,
            'stats' => [
                'supported' => count($types),
                'available' => count($available),
                'drafts' => $allDocuments->where('status', 'draft')->count(),
                // "Generated" card = number of document TYPES with at least one generated DOCX that really
                // exists. This is exactly the basis of the progress bar ("x of N available documents generated"),
                // so making several invoices never makes the card and the progress bar disagree.
                'generated' => $generatedTypes,
                // Records that are NOT counted above, shown separately under "Needs attention".
                'generated_missing' => $fileStates->filter(fn ($state) => $state === 'missing')->count(),
                'generated_unchecked' => $fileStates->filter(fn ($state) => $state === 'unreadable')->count(),
                'failed' => $allDocuments->where('status', 'failed')->count(),
                'generated_types' => $generatedTypes,
                'percent' => count($available) > 0 ? (int) round($generatedTypes / count($available) * 100) : 0,
            ],
        ]);
    }

    /** Editor for a NEW document, pre-filled from the identification data. */
    public function create(Request $request, string $caseId, string $type)
    {
        $case = $this->findCase($request, $caseId);
        abort_unless(DocumentDefinitions::available($type), 404);

        $payload = $this->payloads->forUser($request->user()->id, $caseId);
        $values = $this->prefiller->forType($type, $payload, $this->referenceInvoiceNumber($request, $caseId), $this->supportingDocuments($request, $caseId, $type));

        return $this->editorView($type, $case->product_name, $values, [
            'autofilled' => $this->prefiller->autofilledKeys($values),
            'hsUnverified' => $this->prefiller->hsIsUnverified($payload),
            'action' => route('documents.store', [$caseId, $type]),
            'method' => 'POST',
            'title' => 'Create '.DocumentDefinitions::get($type)['label'],
            'document' => null,
        ]);
    }

    public function store(Request $request, string $caseId, string $type)
    {
        $this->findCase($request, $caseId);
        abort_unless(DocumentDefinitions::available($type), 404);

        $action = $this->action($request);
        $data = $this->validated($request, $type, $action !== 'generate');

        $payload = $this->payloads->forUser($request->user()->id, $caseId);
        $values = $this->prefiller->forType($type, $payload, $this->referenceInvoiceNumber($request, $caseId), $this->supportingDocuments($request, $caseId, $type));
        $definition = DocumentDefinitions::get($type);

        $document = ExportDocument::create([
            'user_id' => $request->user()->id,
            'product_export_case_id' => $caseId,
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
        $definition = DocumentDefinitions::get($document->document_type);
        abort_unless($definition && ! empty($definition['paper']), 404);

        if (! $this->isReadable($document)) {
            return $this->unreadable();
        }

        $data = $document->data;
        $hsUnverified = $this->prefiller->hsIsUnverified($document->source_snapshot ?? []);

        return view('documents.show', [
            'document' => $document,
            'definition' => $definition,
            'totals' => $this->generator->totals($data),
            'hsUnverified' => $hsUnverified,
            'completion' => DocumentDefinitions::completion($document->document_type, $data),
            'checklist' => $this->checklist($document->document_type, $data, $hsUnverified),
            'fileState' => $this->fileState($document),
        ]);
    }

    public function edit(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);
        abort_unless(DocumentDefinitions::available($document->document_type), 404);

        if (! $this->isReadable($document)) {
            return $this->unreadable();
        }

        return $this->editorView($document->document_type, $document->exportCase->product_name ?? '', $document->data, [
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
        abort_unless(DocumentDefinitions::available($document->document_type), 404);
        $action = $this->action($request);
        $data = $this->validated($request, $document->document_type, $action !== 'generate');
        $definition = DocumentDefinitions::get($document->document_type);

        // Only this document's own data changes. product_export_cases is untouched.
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
        abort_unless(DocumentDefinitions::available($type), 404);

        if (! $this->isReadable($document)) {
            return $this->unreadable();
        }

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

        // Drafts, failed generations and outdated files have nothing to download.
        abort_unless($document->status === 'generated', 404);

        $fallback = route('documents.history');

        if ($this->fileState($document) !== 'available') {
            return redirect()->back(302, [], $fallback)->withErrors([
                'file' => 'The DOCX file of this document is no longer available. Your document data is kept; '
                    .'open the preview and generate the DOCX again.',
            ]);
        }

        // Safe file name: slugs only (letters, digits and "-").
        $label = Str::slug(DocumentDefinitions::get($document->document_type)['label'] ?? $document->document_type);
        $number = Str::slug((string) $document->document_number) ?: Str::lower(Str::substr($document->id, 0, 8));

        try {
            return Storage::disk($document->file_disk)->download($document->file_path, "{$label}-{$number}.docx");
        } catch (Throwable $e) {
            report($e);

            return redirect()->back(302, [], $fallback)->withErrors([
                'file' => 'The DOCX file could not be read. Please try again or generate it again.',
            ]);
        }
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

        // Cross-field rule (PEB Draft only, on generate): the planned export date cannot be
        // earlier than the preparation date of the sheet.
        if (
            ! $draft &&
            $type === DocumentDefinitions::PEB_DRAFT &&
            ! empty($data['export_date']) && ! empty($data['peb_prepared_date']) &&
            Carbon::parse($data['export_date'])->lt(Carbon::parse($data['peb_prepared_date'])->startOfDay())
        ) {
            throw ValidationException::withMessages([
                'export_date' => 'Planned export date cannot be earlier than the preparation date.',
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
    private function referenceInvoiceNumber(Request $request, string $caseId): ?string
    {
        $invoice = ExportDocument::where('user_id', $request->user()->id)
            ->where('product_export_case_id', $caseId)
            ->where('document_type', DocumentDefinitions::COMMERCIAL_INVOICE)
            ->latest()
            ->first();

        $number = $invoice?->document_number;

        return ($number !== null && $number !== '') ? $number : null;
    }

    /**
     * Latest Commercial Invoice and Packing List numbers/dates of the same product (PEB Draft only).
     * Only documents of the signed-in user are read.
     *
     * @return array<string, array{number: ?string, date: ?string}>
     */
    private function supportingDocuments(Request $request, string $caseId, string $type): array
    {
        if ($type !== DocumentDefinitions::PEB_DRAFT) {
            return [];
        }

        $supporting = [];
        foreach ([DocumentDefinitions::COMMERCIAL_INVOICE, DocumentDefinitions::PACKING_LIST] as $sourceType) {
            $document = ExportDocument::where('user_id', $request->user()->id)
                ->where('product_export_case_id', $caseId)
                ->where('document_type', $sourceType)
                ->whereNotNull('document_number')
                ->where('document_number', '!=', '')
                ->latest()
                ->first();

            if ($document) {
                $supporting[$sourceType] = [
                    'number' => $document->document_number,
                    'date' => $document->document_date?->toDateString(),
                ];
            }
        }

        return $supporting;
    }

    /**
     * State of the DOCX file of a document (never throws):
     *  available  - generated and the file exists on the configured disk
     *  missing    - generated, but the file is gone
     *  unreadable - the storage could not be checked (error is reported)
     *  outdated   - a file exists from an earlier revision, but the data changed (draft) or generation failed
     *  none       - no file was ever generated
     */
    private function fileState(ExportDocument $document): string
    {
        if ($document->status !== 'generated') {
            return $document->file_path ? 'outdated' : 'none';
        }
        if (! $document->file_path || ! $document->file_disk) {
            return 'missing';
        }

        try {
            return Storage::disk($document->file_disk)->exists($document->file_path) ? 'available' : 'missing';
        } catch (Throwable $e) {
            report($e);

            return 'unreadable';
        }
    }

    /** True when the encrypted data of the document can be read (e.g. APP_KEY was not changed). */
    private function isReadable(ExportDocument $document): bool
    {
        try {
            return is_array($document->data) && is_array($document->source_snapshot ?? []);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private function unreadable()
    {
        return redirect()->route('documents.history')->withErrors([
            'document' => 'The data of this document cannot be read (it may have been encrypted with another application key). '
                .'The record is kept in your history, but it cannot be opened.',
        ]);
    }

    /**
     * What each history row may offer, computed once per row so the views never show a button that does not work.
     *
     * @param  iterable<ExportDocument>  $documents
     * @return array<string, array{file: string, readable: bool, preview: bool, editable: bool, download: bool}>
     */
    private function rowStates(iterable $documents): array
    {
        $states = [];
        foreach ($documents as $document) {
            $definition = DocumentDefinitions::get($document->document_type);
            $readable = $this->isReadable($document);
            $file = $this->fileState($document);

            $states[$document->id] = [
                'file' => $file,
                'readable' => $readable,
                'preview' => $readable && $definition && ! empty($definition['paper']),
                'editable' => $readable && DocumentDefinitions::available($document->document_type) !== null,
                'download' => $file === 'available',
            ];
        }

        return $states;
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
            DocumentDefinitions::PEB_DRAFT => [
                ['label' => 'Exporter name, address and NIB or NPWP completed', 'ok' => $all(['exporter_name', 'exporter_address']) && ($filled($data['exporter_nib'] ?? null) || $filled($data['exporter_npwp'] ?? null))],
                ['label' => 'Buyer and destination country completed', 'ok' => $all(['buyer_name', 'buyer_address', 'destination_country'])],
                ['label' => 'Goods, country of origin, quantity, weights and packages completed', 'ok' => $all(['product_name', 'goods_description', 'country_of_origin', 'quantity', 'unit', 'net_weight_kg', 'gross_weight_kg', 'number_of_packages', 'package_type'])],
                ['label' => 'Value, Incoterms and payment method completed', 'ok' => $all(['currency', 'unit_price', 'incoterms', 'payment_method'])],
                ['label' => 'Ports and planned export date completed', 'ok' => $all(['port_of_loading', 'port_of_destination', 'export_date'])],
                ['label' => 'Supporting invoice and packing list referenced', 'ok' => $all(['invoice_number', 'packing_list_number'])],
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

    /** Only the owner's COMPLETED identification can be used. Others get 404 (same as Maya's module). */
    private function findCase(Request $request, string $caseId): ProductExportCase
    {
        return ProductExportCase::where('user_id', $request->user()->id)
            ->where('status', 'completed')
            ->findOrFail($caseId);
    }

    private function findDocument(Request $request, string $documentId): ExportDocument
    {
        return ExportDocument::with('exportCase')
            ->where('user_id', $request->user()->id)
            ->findOrFail($documentId);
    }
}

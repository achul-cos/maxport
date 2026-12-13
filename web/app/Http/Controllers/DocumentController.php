<?php

namespace App\Http\Controllers;

use App\Models\ExportDocument;
use App\Models\ProductExportCase;
use App\Services\Documents\DocumentDefinitions;
use App\Services\Documents\DocumentGenerator;
use App\Services\Documents\DocumentPrefiller;
use App\Services\Products\ExportDocumentPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Export Documents module (Generate Document).
 * Reads identification results ONLY through ExportDocumentPayload and
 * never writes to product_export_cases.
 */
class DocumentController extends Controller
{
    public function __construct(
        private readonly ExportDocumentPayload $payloads,
        private readonly DocumentPrefiller $prefiller,
        private readonly DocumentGenerator $generator,
    ) {
    }

    /** Step 1-3: completed product identifications + history of generated documents. */
    public function index(Request $request)
    {
        $userId = $request->user()->id;

        return view('documents.index', [
            'cases' => ProductExportCase::where('user_id', $userId)
                ->where('status', 'completed')
                ->latest('classified_at')
                ->get(),
            'documents' => ExportDocument::with('exportCase')
                ->where('user_id', $userId)
                ->latest()
                ->get(),
            'types' => DocumentDefinitions::all(),
        ]);
    }

    /** Step 4-6: choose the document type for one product. */
    public function types(Request $request, string $caseId)
    {
        return view('documents.types', [
            'exportCase' => $this->findCase($request, $caseId),
            'types' => DocumentDefinitions::all(),
        ]);
    }

    /** Step 7-9: form pre-filled from the identification data. */
    public function create(Request $request, string $caseId, string $type)
    {
        $this->findCase($request, $caseId);
        abort_unless(DocumentDefinitions::available($type), 404);

        $payload = $this->payloads->forUser($request->user()->id, $caseId);

        return view('documents.form', [
            'title' => 'Create '.DocumentDefinitions::get($type)['label'],
            'type' => $type,
            'sections' => DocumentDefinitions::sections($type),
            'values' => $this->prefiller->commercialInvoice($payload),
            'hsUnverified' => $this->prefiller->hsIsUnverified($payload),
            'action' => route('documents.store', [$caseId, $type]),
            'method' => 'POST',
        ]);
    }

    /** Step 10-14: validate, save snapshot, generate the DOCX. */
    public function store(Request $request, string $caseId, string $type)
    {
        $this->findCase($request, $caseId);
        abort_unless(DocumentDefinitions::available($type), 404);

        $data = $this->validated($request, $type);
        $payload = $this->payloads->forUser($request->user()->id, $caseId);

        $document = ExportDocument::create([
            'user_id' => $request->user()->id,
            'product_export_case_id' => $caseId,
            'document_type' => $type,
            'document_number' => $data['invoice_number'],
            'document_date' => $data['invoice_date'],
            'status' => 'draft',
            'data' => $data,
            'source_snapshot' => $payload,
        ]);

        try {
            $this->generator->generate($document);
        } catch (RuntimeException $e) {
            return redirect()->route('documents.edit', $document->id)
                ->withErrors(['file' => 'Your data was saved, but the DOCX file could not be generated. Please try saving again.']);
        }

        return redirect()->route('documents.show', $document->id)
            ->with('success', 'Document generated successfully.');
    }

    /** Step 15: preview. */
    public function show(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);

        return view('documents.show', [
            'document' => $document,
            'definition' => DocumentDefinitions::get($document->document_type),
            'sections' => DocumentDefinitions::sections($document->document_type),
            'totals' => $this->generator->totals($document->data),
            'hsUnverified' => $this->prefiller->hsIsUnverified($document->source_snapshot ?? []),
        ]);
    }

    /** Step 16-17: edit again. */
    public function edit(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);

        return view('documents.form', [
            'title' => 'Edit '.$document->document_number,
            'type' => $document->document_type,
            'sections' => DocumentDefinitions::sections($document->document_type),
            'values' => $document->data,
            'hsUnverified' => $this->prefiller->hsIsUnverified($document->source_snapshot ?? []),
            'action' => route('documents.update', $document->id),
            'method' => 'PUT',
        ]);
    }

    public function update(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);
        $data = $this->validated($request, $document->document_type);

        // Only this document's own data changes. product_export_cases is untouched.
        $document->update([
            'data' => $data,
            'document_number' => $data['invoice_number'],
            'document_date' => $data['invoice_date'],
            'revision' => $document->revision + 1,
        ]);

        try {
            $this->generator->generate($document);
        } catch (RuntimeException $e) {
            return redirect()->route('documents.edit', $document->id)
                ->withErrors(['file' => 'Your changes were saved, but the DOCX file could not be regenerated. Please try saving again.']);
        }

        return redirect()->route('documents.show', $document->id)
            ->with('success', 'Changes saved and the document was regenerated.');
    }

    /** Step 18: download. */
    public function download(Request $request, string $documentId)
    {
        $document = $this->findDocument($request, $documentId);

        abort_unless(
            $document->file_path
            && Storage::disk($document->file_disk)->exists($document->file_path),
            404
        );

        $label = Str::slug(DocumentDefinitions::get($document->document_type)['label']);
        $number = Str::slug((string) $document->document_number);

        return Storage::disk($document->file_disk)->download(
            $document->file_path,
            "{$label}-{$number}.docx"
        );
    }

    // ---------------------------------------------------------------------

    private function validated(Request $request, string $type): array
    {
        $data = $request->validate(
            DocumentDefinitions::rules($type),
            DocumentDefinitions::messages($type)
        );

        // Cross-field rule: the grand total can never be negative.
        if ($this->generator->totals($data)['grand_total'] < 0) {
            throw ValidationException::withMessages([
                'discount' => 'Discount cannot be larger than the total of the goods and other amounts.',
            ]);
        }

        return $data;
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
        return ExportDocument::where('user_id', $request->user()->id)->findOrFail($documentId);
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

use App\Services\Compliance\UsbCHsDataset;
use App\Models\ExportDocument;
use App\Models\ProductExportCase;
use App\Services\Documents\DocumentDefinitions;
use App\Services\Documents\DocumentPrefiller;
use App\Services\Documents\InvoiceReviewer;
use App\Services\Products\AvailableProductCatalog;
use App\Services\Products\ProductTechnicalEligibility;
use App\Services\Products\UsbCBackendIntegration;

class ProductScreeningController extends Controller
{
    private function findCase(Request $request, string $caseId): ProductExportCase
    {
        return ProductExportCase::with('product.category')
            ->where('id', $caseId)
            ->where('user_id', $request->user()->id)
            ->firstOrFail();
    }

    public function create(AvailableProductCatalog $catalog): View
    {
        $categories = $catalog->categories();

        return view('products.create', compact('categories'));
    }

    public function store(
        Request $request,
        AvailableProductCatalog $catalog
    ): RedirectResponse {
        $validated = $request->validate([
            'product_id' => ['required', 'integer'],
        ]);

        $product = $catalog->query()
            ->whereKey($validated['product_id'])
            ->first();

        if (!$product) {
            throw ValidationException::withMessages([
                'product_id' => 'This product is not currently available for automatic HS classification. Please select an available product.',
            ]);
        }

        $exportCase = ProductExportCase::create([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_description' => $product->description,
            'status' => 'draft',
            'current_step' => 2,
        ]);

        return redirect()->route('products.show', $exportCase->id);
    }

    public function show(Request $request, string $caseId): View
    {
        $exportCase = $this->findCase($request, $caseId);

        $isUsbC = $exportCase->product->slug === 'usb-c-cable';

        $questions = $isUsbC
            ? app(UsbCBackendIntegration::class)->questions()
            : ($exportCase->product->questions ?? []);

        $unsupportedOptions = app(ProductTechnicalEligibility::class)
            ->unsupportedChoices($exportCase->product);

        return view('products.show', compact(
            'exportCase',
            'questions',
            'isUsbC',
            'unsupportedOptions'
        ));
    }

    public function saveTechnical(
        Request $request,
        string $caseId
    ): RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        $product = $exportCase->product;

        $validated = $request->validate([
            'product_name' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],
            'product_description' => [
                'required',
                'string',
                'min:5',
                'max:3000',
            ],
            'technical' => [
                'required',
                'array',
            ],
        ]);

        $submitted = $validated['technical'];

        $attributes = $product->slug === 'usb-c-cable'
            ? app(UsbCBackendIntegration::class)
                ->validatedAnswers($submitted)
            : $this->validatedCatalogAnswers(
                $product->questions ?? [],
                $submitted
            );

        $exportCase->fill([
            'product_name' => $validated['product_name'],
            'product_description' => $validated['product_description'],
            'technical_answers' => $attributes,
            'classification_result' => null,
            'classified_at' => null,
            'status' => 'draft',
            'current_step' => 2,
        ]);

        $exportCase->save();

        $eligibility = app(ProductTechnicalEligibility::class);

        $preflight = $eligibility->assess(
            $exportCase->load('product.category')
        );

        $exportCase->update([
            'classification_result' => $preflight,
        ]);

        if (!$eligibility->canProceed($preflight)) {
            return redirect()
                ->route('products.show', $exportCase->id)
                ->with(
                    'classification_feedback',
                    $eligibility->feedback($preflight)
                );
        }

        $exportCase->update([
            'current_step' => 3,
        ]);

        return redirect()->route(
            'products.exporter',
            $exportCase->id
        );
    }

    private function validatedCatalogAnswers(
        array $questions,
        array $input
    ): array {
        $rules = [];
        $fixed = [];

        foreach ($questions as $question) {
            $key = $question['key'] ?? null;

            if (!is_string($key) || $key === '') {
                continue;
            }

            $dependsOn = $question['depends_on'] ?? null;
            $dependsValue = $question['depends_value'] ?? null;

            if (
                $dependsOn &&
                ($input[$dependsOn] ?? null) !== $dependsValue
            ) {
                continue;
            }

            $type = $question['type'] ?? 'text';
            $required = (bool) ($question['required'] ?? true);

            $rule = [
                $required ? 'required' : 'nullable',
            ];

            if (in_array($type, ['select', 'enum'], true)) {
                $options = $question['options'] ?? [];

                $values = array_is_list($options)
                    ? array_column($options, 'value')
                    : array_keys($options);

                if (count($values) === 1) {
                    $only = (string) $values[0];

                    if (
                        array_key_exists($key, $input)
                        && (string) $input[$key] !== $only
                    ) {
                        throw ValidationException::withMessages([
                            'technical.' . $key =>
                                'The product specifications do not match the selected product type.',
                        ]);
                    }

                    $input[$key] = $only;
                    $fixed[$key] = $only;
                }

                $rule[] = Rule::in($values);
            } elseif (
                in_array(
                    $type,
                    ['boolean', 'boolean_plus_text'],
                    true
                )
            ) {
                $rule[] = Rule::in(['yes', 'no']);

                if ($type === 'boolean_plus_text') {
                    $rules[$key . '_detail'] = [
                        ($input[$key] ?? null) === 'yes'
                            ? 'required'
                            : 'nullable',
                        'string',
                        'max:1000',
                    ];
                }
            } elseif (
                in_array($type, ['number', 'integer'], true)
            ) {
                $rule[] = $type === 'integer'
                    ? 'integer'
                    : 'numeric';

                $rule[] = 'gt:0';

                $rule[] = 'max:' . (
                    $question['max'] ?? 100000000
                );
            } else {
                $rule[] = 'string';
                $rule[] = 'max:1000';
            }

            $rules[$key] = $rule;
        }

        if ($rules === []) {
            throw ValidationException::withMessages([
                'technical' =>
                    'The technical questionnaire is not available for this product.',
            ]);
        }

        $answers = Validator::make(
            $input,
            $rules
        )->validate();

        return array_replace($answers, $fixed);
    }

    private function hasEarlyCandidate(
        ProductExportCase $exportCase
    ): bool {
        return app(ProductTechnicalEligibility::class)
            ->canProceed(
                $exportCase->classification_result ?? []
            );
    }

    public function exporter(
        Request $request,
        string $caseId
    ): View|RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (
            !$exportCase->technical_answers ||
            !$this->hasEarlyCandidate($exportCase)
        ) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        return view(
            'products.exporter',
            compact('exportCase')
        );
    }

    public function saveExporter(
        Request $request,
        string $caseId
    ): RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (
            !$exportCase->technical_answers ||
            !$this->hasEarlyCandidate($exportCase)
        ) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        $validated = $request->validate([
            'business_name' => [
                'required',
                'string',
                'max:200',
            ],
            'business_address' => [
                'required',
                'string',
                'max:1000',
            ],
            'identity_type' => [
                'required',
                Rule::in(['NIB', 'NPWP']),
            ],
            'identity_number' => [
                'required',
                'string',
                'regex:/^[0-9]{13,16}$/',
            ],
            'contact_email' => [
                'required',
                'email:rfc',
                'max:254',
            ],
            'contact_phone' => [
                'required',
                'string',
                'regex:/^\+?[0-9\s()\-]{7,25}$/',
            ],
        ]);

        $digits = strlen(
            $validated['identity_number']
        );

        if (
            (
                $validated['identity_type'] === 'NIB'
                && $digits !== 13
            )
            ||
            (
                $validated['identity_type'] === 'NPWP'
                && !in_array(
                    $digits,
                    [15, 16],
                    true
                )
            )
        ) {
            throw ValidationException::withMessages([
                'identity_number' =>
                    'An NIB must contain 13 digits, and an NPWP must contain 15 or 16 digits.',
            ]);
        }

        $exportCase->update([
            'exporter_information' => $validated,
            'current_step' => max(
                (int) $exportCase->current_step,
                4
            ),
        ]);

        return redirect()->route(
            'products.shipment',
            $exportCase->id
        );
    }

    public function shipment(
        Request $request,
        string $caseId
    ): View|RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (!$this->hasEarlyCandidate($exportCase)) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        if (!$exportCase->exporter_information) {
            return redirect()->route(
                'products.exporter',
                $caseId
            );
        }

        return view(
            'products.shipment',
            compact('exportCase')
        );
    }

    public function saveShipment(
        Request $request,
        string $caseId
    ): RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (!$this->hasEarlyCandidate($exportCase)) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        if (!$exportCase->exporter_information) {
            return redirect()->route(
                'products.exporter',
                $caseId
            );
        }

        $validator = Validator::make(
            $request->all(),
            [
                'quantity' => [
                    'required',
                    'numeric',
                    'gt:0',
                    'max:999999999',
                ],
                'quantity_unit' => [
                    'required',
                    Rule::in([
                        'PCS',
                        'KG',
                        'BOX',
                        'SET',
                        'CARTON',
                        'UNIT',
                    ]),
                ],
                'net_weight_kg' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:999999999',
                ],
                'gross_weight_kg' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:999999999',
                ],
                'packaging_type' => [
                    'required',
                    Rule::in([
                        'karton',
                        'palet',
                        'peti',
                        'karung',
                        'lainnya',
                    ]),
                ],
                'length_cm' => [
                    'nullable',
                    'numeric',
                    'gt:0',
                    'max:999999',
                ],
                'width_cm' => [
                    'nullable',
                    'numeric',
                    'gt:0',
                    'max:999999',
                ],
                'height_cm' => [
                    'nullable',
                    'numeric',
                    'gt:0',
                    'max:999999',
                ],
                'unit_price' => [
                    'required',
                    'numeric',
                    'min:0',
                    'max:999999999999',
                ],
                'currency' => [
                    'required',
                    Rule::in([
                        'IDR',
                        'USD',
                        'SGD',
                    ]),
                ],
                'buyer_unknown' => [
                    'nullable',
                    'boolean',
                ],
                'buyer_name' => [
                    'required_unless:buyer_unknown,1',
                    'nullable',
                    'string',
                    'max:200',
                ],
                'buyer_address' => [
                    'required_unless:buyer_unknown,1',
                    'nullable',
                    'string',
                    'max:1000',
                ],
                'incoterm' => [
                    'required',
                    Rule::in([
                        'FOB',
                        'CIF',
                        'CFR',
                    ]),
                ],
                'incoterm_place' => [
                    'required',
                    'string',
                    'max:180',
                ],
                'payment_method' => [
                    'required',
                    Rule::in([
                        'TT',
                        'LC',
                        'DP',
                        'OPEN_ACCOUNT',
                        'OTHER',
                    ]),
                ],
            ]
        );

        $validator->after(
            function ($validator) use ($request) {
                $net = $request->input(
                    'net_weight_kg'
                );

                $gross = $request->input(
                    'gross_weight_kg'
                );

                if (
                    is_numeric($net)
                    && is_numeric($gross)
                    && (float) $net > (float) $gross
                ) {
                    $validator->errors()->add(
                        'gross_weight_kg',
                        'Gross weight must not be less than net weight.'
                    );
                }

                $dimensions = [
                    $request->input('length_cm'),
                    $request->input('width_cm'),
                    $request->input('height_cm'),
                ];

                $count = count(
                    array_filter(
                        $dimensions,
                        fn ($value) =>
                            $value !== null
                            && $value !== ''
                    )
                );

                if ($count > 0 && $count < 3) {
                    $validator->errors()->add(
                        'length_cm',
                        'Please enter all three package dimensions or leave all three blank.'
                    );
                }
            }
        );

        $validated = $validator->validate();

        $validated['buyer_unknown'] = (bool) (
            $validated['buyer_unknown'] ?? false
        );

        if ($validated['buyer_unknown']) {
            $validated['buyer_name'] = null;
            $validated['buyer_address'] = null;
        }

        $exportCase->update([
            'shipment_information' => $validated,
            'current_step' => 5,
        ]);

        return redirect()->route(
            'products.processing',
            $exportCase->id
        );
    }

    public function processing(
        Request $request,
        string $caseId
    ): View|RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (
            !$exportCase->technical_answers ||
            !$this->hasEarlyCandidate($exportCase)
        ) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        if (!$exportCase->exporter_information) {
            return redirect()->route(
                'products.exporter',
                $caseId
            );
        }

        if (!$exportCase->shipment_information) {
            return redirect()->route(
                'products.shipment',
                $caseId
            );
        }

        return view(
            'products.processing',
            compact('exportCase')
        );
    }

    public function classify(
        Request $request,
        string $caseId
    ): RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (
            !$exportCase->technical_answers ||
            !$this->hasEarlyCandidate($exportCase)
        ) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        if (!$exportCase->exporter_information) {
            return redirect()->route(
                'products.exporter',
                $caseId
            );
        }

        if (!$exportCase->shipment_information) {
            return redirect()->route(
                'products.shipment',
                $caseId
            );
        }

        $eligibility = app(
            ProductTechnicalEligibility::class
        );

        $result = $eligibility->assess($exportCase);

        if (!$eligibility->canProceed($result)) {
            $exportCase->update([
                'classification_result' => $result,
                'classified_at' => null,
                'status' => 'draft',
                'current_step' => 2,
            ]);

            return redirect()
                ->route('products.show', $caseId)
                ->with(
                    'classification_feedback',
                    $eligibility->feedback($result)
                );
        }

        $isUsbC =
            $exportCase->product->slug === 'usb-c-cable';

        $exportCase->update([
            'classification_result' => $result,
            'classified_at' => now(),
            'status' => 'completed',
            'current_step' => 6,
            'backend_engine' => $isUsbC
                ? 'usb_c_php_dataset'
                : 'product_catalog_rule_based',
            'backend_dataset_hash' =>
                $isUsbC
                    ? app(UsbCHsDataset::class)->classificationHash()
                    : null,
        ]);

        return redirect()->route(
            'products.result',
            $exportCase->id
        );
    }

    public function result(
        Request $request,
        string $caseId
    ): View|RedirectResponse {
        $exportCase = $this->findCase($request, $caseId);

        if (
            !$exportCase->classification_result ||
            $exportCase->status !== 'completed'
        ) {
            return redirect()->route(
                'products.show',
                $caseId
            );
        }

        return view(
            'products.result',
            compact('exportCase')
        );
    }

    /** Shows the latest screening of this login session; results are not stored yet. */
    public function screenings(Request $request, InvoiceReviewer $reviewer, DocumentPrefiller $prefiller): View
    {
        $document = $this->screenedInvoice($request);
        $reviews = collect($this->screeningReviews($request, $reviewer, $document));
        $statuses = $reviews->flatMap(fn (array $review) => array_column($review['checks'] ?? [], 'status'));

        return view('screenings.index', [
            'selectedProduct' => $document === null ? null : [
                'name' => ($document->data['product_name'] ?? null) ?: $document->exportCase?->product_name,
                'description' => $document->data['product_description'] ?? '',
                'hsCode' => $document->data['hs_code'] ?? '',
                'hsUnverified' => $prefiller->hsIsUnverified($document->source_snapshot ?? []),
                'exporter' => $document->data['exporter_name'] ?? '',
                'buyer' => $document->data['buyer_name'] ?? '',
            ],
            'stats' => [
                'submitted' => $reviews->count(),
                'successful' => $reviews->where('read', true)->count(),
                'attention' => $reviews->filter(fn (array $review) => ! $review['read']
                    || array_diff(array_column($review['checks'] ?? [], 'status'), ['passed']) !== [])->count(),
                'status' => match (true) {
                    $reviews->isEmpty() => 'Not Started',
                    $statuses->contains('failed') => 'Needs Correction',
                    $statuses->contains('review') => 'Needs Review',
                    $reviews->contains('checks', null) => 'Not Fully Checked',
                    default => 'Passed',
                },
            ],
            'workflow' => [
                [
                    'step' => 1,
                    'title' => 'Document upload',
                    'description' => 'Upload export documents (PDF, DOCX, JPG, PNG, WebP).',
                ],
                [
                    'step' => 2,
                    'title' => 'OCR extraction',
                    'description' => 'Read text and identify document fields.',
                ],
                [
                    'step' => 3,
                    'title' => 'Rule-based validation',
                    'description' => 'Check completeness, calculations and differences with your MAXPORT invoice.',
                ],
                [
                    'step' => 4,
                    'title' => 'Review findings',
                    'description' => 'See what to correct, why, and how.',
                ],
            ],
        ]);
    }

    public function screeningUpload(Request $request): View
    {
        // Set by "Check Filled Document". Otherwise the invoice is found by its number after OCR.
        $documentId = $request->query('document');

        return view('screenings.upload', [
            'selectedDocumentId' => is_string($documentId)
                ? ($this->screenableInvoices($request)->find($documentId)?->id ?? '')
                : '',
        ]);
    }

    /** Finds the user's MAXPORT invoice that has the same number as an uploaded invoice. */
    private function matchInvoice(Request $request, array $results): ?string
    {
        foreach ($results as $result) {
            $number = $result['fields']['invoice_number'] ?? null;
            if (($result['document_type'] ?? null) !== DocumentDefinitions::COMMERCIAL_INVOICE
                || ! is_string($number) || trim($number) === '') {
                continue;
            }

            $document = $this->screenableInvoices($request)
                ->where('document_number', trim($number))
                ->latest('generated_at')
                ->first();
            if ($document) {
                return $document->id;
            }
        }

        return null;
    }

    /** The user's own Commercial Invoices that have been generated at least once. */
    private function screenableInvoices(Request $request)
    {
        return ExportDocument::where('user_id', $request->user()->id)
            ->where('document_type', DocumentDefinitions::COMMERCIAL_INVOICE)
            ->whereNotNull('generated_at');
    }

    public function screeningProcessing(Request $request): View|RedirectResponse
    {
        $results = $request->session()->get('screening_results');

        if (! is_array($results) || count($results) === 0) {
            return redirect()->route('screenings.upload');
        }

        return view('screenings.processing', [
            'results' => $results,
            'filenames' => $request->session()->get('screening_filenames', []),
        ]);
    }

    public function screeningValidation(Request $request, InvoiceReviewer $reviewer): View|RedirectResponse
    {
        $document = $this->screenedInvoice($request);
        $reviews = $this->screeningReviews($request, $reviewer, $document);

        if ($reviews === []) {
            return redirect()->route('screenings.upload');
        }

        return view('screenings.validation', [
            'reviews' => $reviews,
            'document' => $document,
        ]);
    }

    /** The MAXPORT invoice chosen for the latest screening, if any. */
    private function screenedInvoice(Request $request): ?ExportDocument
    {
        $documentId = $request->session()->get('screening_document_id');

        return $documentId
            ? $this->screenableInvoices($request)->with('exportCase')->find($documentId)
            : null;
    }

    /**
     * Checks the latest OCR results. Runs on every visit, so edits to the invoice in
     * MAXPORT count immediately.
     *
     * @return array<int, array{filename:string,type:string,read:bool,checks:?array}>
     */
    private function screeningReviews(Request $request, InvoiceReviewer $reviewer, ?ExportDocument $document): array
    {
        $results = $request->session()->get('screening_results');
        $filenames = $request->session()->get('screening_filenames', []);
        $reviews = [];

        foreach (is_array($results) ? array_values($results) : [] as $index => $result) {
            $filename = $filenames[$index] ?? basename((string) ($result['source_file'] ?? 'Document'));
            $type = $result['document_type'] ?? 'unknown';
            $fields = is_array($result['fields'] ?? null) ? $result['fields'] : [];

            $reviews[] = [
                'filename' => $filename,
                'type' => $type,
                'read' => $fields !== [] || trim((string) ($result['raw_text'] ?? '')) !== '',
                'checks' => $type === DocumentDefinitions::COMMERCIAL_INVOICE
                    ? $reviewer->review($fields, $document, strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'docx')
                    : null,
            ];
        }

        return $reviews;
    }

    public function startScreening(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'mimes:pdf,docx,jpg,jpeg,png,webp', 'max:20480'],
            'document_id' => ['nullable', 'uuid'],
        ]);

        $documentId = $validated['document_id'] ?? null;
        if ($documentId && ! $this->screenableInvoices($request)->whereKey($documentId)->exists()) {
            throw ValidationException::withMessages([
                'document_id' => 'The selected invoice is not available. Choose another invoice.',
            ]);
        }

        $configuredUrl = rtrim((string) config('services.ai.url', 'http://ai:8000'), '/');
        $candidateUrls = array_values(array_unique([
            $configuredUrl,
            'http://127.0.0.1:8001',
        ]));

        $response = null;
        foreach ($candidateUrls as $baseUrl) {
            try {
                $ocrRequest = Http::timeout(300)
                    ->acceptJson()
                    ->asMultipart();

                foreach ($validated['files'] as $file) {
                    $ocrRequest->attach(
                        'files',
                        (string) file_get_contents($file->getRealPath()),
                        $file->getClientOriginalName(),
                    );
                }

                $response = $ocrRequest->post(
                    $baseUrl.'/ocr/extract/batch',
                    [],
                );
                break;
            } catch (ConnectionException $exception) {
                continue;
            }
        }

        if (! $response) {
            return response()->json([
                'message' => 'OCR service is unavailable.',
                'details' => 'Start the FastAPI OCR service locally with: cd ai && python -m uvicorn app.main:app --host 127.0.0.1 --port 8001. Docker is not required.',
            ], 503);
        }

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Document OCR could not process the uploaded files.',
                'details' => $response->json('detail') ?? $response->body(),
            ], $response->status());
        }

        $results = $response->json();

        if (! is_array($results)) {
            return response()->json([
                'message' => 'OCR service returned an invalid response.',
                'details' => 'The OCR response did not contain a valid result list.',
            ], 502);
        }

        $request->session()->put('screening_results', $results);
        $request->session()->put('screening_document_id', $documentId ?? $this->matchInvoice($request, $results));
        $request->session()->put(
            'screening_filenames',
            collect($validated['files'])
                ->map(fn ($file) => $file->getClientOriginalName())
                ->all()
        );

        return response()->json([
            'message' => 'Document screening OCR completed.',
            'results' => $results,
            'redirect' => route('screenings.processing'),
        ]);
    }

    public function history(Request $request): View
    {
        $cases = ProductExportCase::with(
            'product.category'
        )
            ->where(
                'user_id',
                $request->user()->id
            )
            ->orderByDesc('updated_at')
            ->paginate(10);

        return view(
            'history.index',
            compact('cases')
        );
    }
}

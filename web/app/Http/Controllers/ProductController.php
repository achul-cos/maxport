<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\Compliance\UsbCHsDataset;
use App\Services\Products\AvailableProductCatalog;
use App\Services\Products\ProductTechnicalEligibility;
use App\Services\Products\UsbCBackendIntegration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Produk milik eksportir. Menambah produk terdiri dari empat langkah:
 * 1. type (kategori dan jenis), 2. information (spesifikasi, jumlah, harga, kemasan),
 * 3. description, 4. images (ProductImageController). Hasil HS Code tampil di halaman detail.
 */
class ProductController extends Controller
{
    private const FILTERS = ['draft', 'review'];

    public function __construct(private readonly ProductTechnicalEligibility $eligibility) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('q')->toString());
        $filter = in_array($request->query('status'), self::FILTERS, true) ? $request->query('status') : 'all';
        $mine = fn () => $request->user()->products();

        $products = $mine()->with(['type.category', 'coverImage'])->withExists('documents')
            ->search($search)
            ->when($filter === 'draft', fn ($query) => $query->where('status', Product::DRAFT))
            ->when($filter === 'review', fn ($query) => $query->needsHsReview())
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', [
            'products' => $products,
            'search' => $search,
            'filter' => $filter,
            'counts' => [
                'all' => $mine()->count(),
                'draft' => $mine()->where('status', Product::DRAFT)->count(),
                'review' => $mine()->needsHsReview()->count(),
            ],
        ]);
    }

    public function show(Request $request, Product $product): View
    {
        $this->ensureOwner($request, $product);

        return view('products.show', [
            'product' => $product->load(['type.category', 'images', 'coverImage']),
            'specifications' => $this->specifications($product),
            'documents' => $product->documents()->latest()->get(),
            'feedback' => $product->hs_code === null && $product->classification_result
                ? $this->eligibility->feedback($product->classification_result)
                : null,
        ]);
    }

    // ---- Langkah 1: kategori dan jenis produk ---------------------------

    public function create(AvailableProductCatalog $catalog): View
    {
        return view('products.type', ['categories' => $catalog->categories(), 'product' => null]);
    }

    public function store(Request $request, AvailableProductCatalog $catalog): RedirectResponse
    {
        $type = $this->selectedType($request, $catalog);

        $product = $request->user()->products()->create([
            'product_type_id' => $type->id,
            'name' => $type->name,
            'status' => Product::DRAFT,
            'current_step' => 2,
        ]);

        return redirect()->route('products.information', $product);
    }

    public function editType(Request $request, Product $product, AvailableProductCatalog $catalog): View
    {
        $this->ensureOwner($request, $product);

        return view('products.type', ['categories' => $catalog->categories(), 'product' => $product]);
    }

    public function updateType(Request $request, Product $product, AvailableProductCatalog $catalog): RedirectResponse
    {
        $this->ensureOwner($request, $product);
        $type = $this->selectedType($request, $catalog);

        // Jenis lain berarti pertanyaan teknis lain, jadi hasil lama tidak berlaku lagi.
        if ((int) $product->product_type_id !== $type->id) {
            $product->update([
                'product_type_id' => $type->id,
                'technical_answers' => null,
                'classification_result' => null,
                'classified_at' => null,
                'backend_engine' => null,
                'backend_dataset_hash' => null,
                'hs_code' => null,
                'status' => Product::DRAFT,
                'current_step' => 2,
            ]);
        }

        return redirect()->route('products.information', $product);
    }

    // ---- Langkah 2: informasi produk ------------------------------------

    public function information(Request $request, Product $product): View|RedirectResponse
    {
        $this->ensureOwner($request, $product);

        if (! $product->type) {
            return redirect()->route('products.type', $product);
        }

        return view('products.information', [
            'product' => $product,
            'questions' => $this->questions($product),
            'isUsbC' => $this->isUsbC($product),
        ]);
    }

    public function saveInformation(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwner($request, $product);

        if (! $product->type) {
            return redirect()->route('products.type', $product);
        }

        $validated = $this->validatedInformation($request, $product);
        $answers = $this->isUsbC($product)
            ? app(UsbCBackendIntegration::class)->validatedAnswers($validated['technical'])
            : $this->validatedCatalogAnswers($product->type->questions ?? [], $validated['technical']);
        unset($validated['technical']);

        // Hasil (termasuk kode yang sudah direview) hanya dihitung ulang saat spesifikasi berubah.
        $reclassify = $product->hs_code === null || $product->technical_answers != $answers;

        $product->fill($validated + ['technical_answers' => $answers]);
        if ($reclassify) {
            $this->classify($product);
        }
        if (! $product->isCompleted()) {
            $product->current_step = 3;
        }
        $product->save();

        return $product->isCompleted()
            ? redirect()->route('products.show', $product)->with('success', 'Product information updated.')
            : redirect()->route('products.description', $product);
    }

    // ---- Langkah 3: deskripsi produk ------------------------------------

    public function description(Request $request, Product $product): View|RedirectResponse
    {
        $this->ensureOwner($request, $product);

        if (! $product->isCompleted() && ! $product->readyForDescription()) {
            return redirect()->to($this->previousStepUrl($product));
        }

        return view('products.description', ['product' => $product]);
    }

    public function saveDescription(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwner($request, $product);

        if (! $product->isCompleted() && ! $product->readyForDescription()) {
            return redirect()->to($this->previousStepUrl($product));
        }

        $validated = $request->validate([
            'description' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        if ($product->isCompleted()) {
            $product->update($validated);

            return redirect()->route('products.show', $product)->with('success', 'Product description updated.');
        }

        $product->update($validated + ['current_step' => 4]);

        return redirect()->route('products.images', $product);
    }

    // ---- Aksi di halaman detail -----------------------------------------

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $this->ensureOwner($request, $product);

        // Dokumen ikut terhapus bersama produknya, jadi produk yang sudah punya dokumen dipertahankan.
        if ($product->documents()->exists()) {
            return back()->withErrors([
                'product' => 'This product has export documents and cannot be deleted.',
            ]);
        }

        $paths = $product->images()->pluck('path')->all();
        $product->delete();
        Storage::disk(config('filesystems.documents_disk'))->delete($paths);

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }

    // ---------------------------------------------------------------------

    private function selectedType(Request $request, AvailableProductCatalog $catalog)
    {
        $id = $request->validate(['product_type_id' => ['required', 'integer']])['product_type_id'];

        return $catalog->query()->whereKey($id)->first() ?? throw ValidationException::withMessages([
            'product_type_id' => 'This product type is not available yet. Please select another one.',
        ]);
    }

    private function validatedInformation(Request $request, Product $product): array
    {
        $measure = ['nullable', 'numeric', 'gt:0', 'max:999999'];

        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'technical' => ['required', 'array'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999999999'],
            // Satuan bebas dari katalog lama tetap boleh dipertahankan.
            'unit' => ['required', Rule::in(array_filter([...Product::UNITS, $product->unit]))],
            'moq' => ['nullable', 'integer', 'min:1', 'max:999999999'],
            'price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:999999999999'],
            'currency' => ['required', Rule::in(Product::CURRENCIES)],
            'net_weight_kg' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'gross_weight_kg' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'packaging_type' => ['required', Rule::in(array_keys(Product::PACKAGING))],
            'length_cm' => $measure,
            'width_cm' => $measure,
            'height_cm' => $measure,
        ], [
            'quantity.integer' => 'Export quantity must be a whole number, without decimals.',
            'moq.integer' => 'Minimum order must be a whole number, without decimals.',
        ]);

        $validator->after(function ($validator) use ($request) {
            $net = $request->input('net_weight_kg');
            $gross = $request->input('gross_weight_kg');

            if (is_numeric($net) && is_numeric($gross) && (float) $net > (float) $gross) {
                $validator->errors()->add('gross_weight_kg', 'Gross weight must not be less than net weight.');
            }

            $filled = count(array_filter($request->only(['length_cm', 'width_cm', 'height_cm']), 'filled'));
            if ($filled > 0 && $filled < 3) {
                $validator->errors()->add('length_cm', 'Please enter all three package dimensions or leave all three blank.');
            }
        });

        return $validator->validate();
    }

    private function classify(Product $product): void
    {
        $result = $this->eligibility->assess($product);
        $found = $this->eligibility->canProceed($result);
        $isUsbC = $this->isUsbC($product);

        $product->fill([
            'classification_result' => $result,
            'hs_code' => $found ? ($result['hs_code_8'] ?? $result['hs_code_8_candidate']) : null,
            'classified_at' => $found ? now() : null,
            'backend_engine' => $isUsbC ? 'usb_c_php_dataset' : 'product_catalog_rule_based',
            'backend_dataset_hash' => $isUsbC ? app(UsbCHsDataset::class)->classificationHash() : null,
        ]);
    }

    private function isUsbC(Product $product): bool
    {
        return $product->type?->slug === 'usb-c-cable';
    }

    private function questions(Product $product): array
    {
        return $this->isUsbC($product)
            ? app(UsbCBackendIntegration::class)->questions()
            : ($product->type?->questions ?? []);
    }

    /** Jawaban teknis dalam bentuk "label => nilai" untuk halaman detail. */
    private function specifications(Product $product): array
    {
        $answers = $product->technical_answers ?? [];
        $rows = [];

        foreach ($this->questions($product) as $question) {
            $value = $answers[$question['key']] ?? null;
            if ($value === null || $value === '') {
                continue;
            }

            $options = $question['options'] ?? [];
            $labels = array_is_list($options) ? array_column($options, 'label', 'value') : $options;
            $text = $labels[$value] ?? (in_array($value, ['yes', 'no'], true) ? ucfirst($value) : $value);

            $rows[$question['label']] = trim($text.' '.($question['unit'] ?? ''));
        }

        return $rows;
    }

    private function previousStepUrl(Product $product): string
    {
        return route($product->type ? 'products.information' : 'products.type', $product);
    }

    private function ensureOwner(Request $request, Product $product): void
    {
        abort_unless((int) $product->user_id === $request->user()->id, 404);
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
}

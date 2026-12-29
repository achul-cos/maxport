@extends('products.layout')

@section('step', '2')
@section('page_title', $product->isCompleted() ? 'Edit Product Information' : 'Add Product')
@section('subtitle', 'Enter the specifications, quantity, price, and packaging of your product.')

@section('content')
<div class="card">
    <h2>Product information</h2>
    <p class="sub">
        Product type: <strong>{{ $product->type->name }}</strong>
        &middot; <a class="link" href="{{ route('products.type', $product) }}">Change</a>
    </p>

    <form method="POST" action="{{ route('products.information.update', $product) }}" id="product-tech-form">
        @csrf
        @method('PUT')

        <div class="fields">
            <div class="field field-full">
                <label for="name">Product Name <span class="required">*</span></label>
                <input id="name" name="name" required minlength="2" maxlength="255" value="{{ old('name', $product->name) }}">
                <p class="hint">Use a name you will recognize in your product list, for example the brand, model, or size.</p>
            </div>
        </div>

        <div class="sep"></div>
        <h3 class="section-title">Technical specifications</h3>
        <p class="sub">MAXPORT uses these answers to find an HS Code candidate.</p>

        <div class="fields">
            @foreach($questions as $q)
                @php
                    $key = $q['key'];
                    $type = $q['type'];

                    $previous = old(
                        'technical.' . $key,
                        ($product->technical_answers ?? [])[$key] ?? ''
                    );

                    $detail = old(
                        'technical.' . $key . '_detail',
                        ($product->technical_answers ?? [])[$key . '_detail'] ?? ''
                    );

                    $options = $q['options'] ?? [];

                    if (!array_is_list($options)) {
                        $options = array_map(
                            fn ($value, $label) => [
                                'value' => $label,
                                'label' => $value,
                            ],
                            array_values($options),
                            array_keys($options)
                        );
                    }

                    $fixed = !$isUsbC
                        && in_array($type, ['enum', 'select'])
                        && count($options) === 1;
                @endphp

                @if($fixed)
                    <input
                        type="hidden"
                        name="technical[{{ $key }}]"
                        value="{{ $options[0]['value'] }}"
                        data-technical-key="{{ $key }}"
                    >
                @else
                    <div
                        class="field"
                        data-question="{{ $key }}"
                        data-depends-on="{{ $q['depends_on'] ?? '' }}"
                        data-depends-value="{{ $q['depends_value'] ?? '' }}"
                    >
                        <label for="q_{{ $key }}">
                            {{ $q['label'] }}

                            @if($q['required'] ?? true)
                                <span class="required">*</span>
                            @endif
                        </label>

                        @if(in_array($type, ['enum', 'select']))
                            <select
                                id="q_{{ $key }}"
                                name="technical[{{ $key }}]"
                                data-technical-key="{{ $key }}"
                                data-base-required="{{ ($q['required'] ?? true) ? '1' : '0' }}"
                                @if($q['required'] ?? true) required @endif
                            >
                                <option value="">
                                    Select an answer
                                </option>

                                @foreach($options as $option)
                                    <option
                                        value="{{ $option['value'] }}"
                                        @selected((string) $previous === (string) $option['value'])
                                    >
                                        {{ $option['label'] }}
                                    </option>
                                @endforeach
                            </select>

                        @elseif(in_array($type, ['boolean', 'boolean_plus_text']))
                            <select
                                id="q_{{ $key }}"
                                name="technical[{{ $key }}]"
                                data-technical-key="{{ $key }}"
                                data-base-required="{{ ($q['required'] ?? true) ? '1' : '0' }}"
                                @if($q['required'] ?? true) required @endif
                            >
                                <option value="">
                                    Select an answer
                                </option>

                                <option
                                    value="yes"
                                    @selected($previous === 'yes')
                                >
                                    Yes
                                </option>

                                <option
                                    value="no"
                                    @selected($previous === 'no')
                                >
                                    No
                                </option>
                            </select>

                            @if($type === 'boolean_plus_text')
                                <textarea
                                    name="technical[{{ $key }}_detail]"
                                    data-detail-for="{{ $key }}"
                                    style="margin-top:8px"
                                    placeholder="Additional details"
                                >{{ $detail }}</textarea>
                            @endif

                        @elseif(in_array($type, ['number', 'integer']))
                            <input
                                id="q_{{ $key }}"
                                type="number"
                                step="{{ $type === 'integer' ? '1' : 'any' }}"
                                name="technical[{{ $key }}]"
                                data-technical-key="{{ $key }}"
                                data-base-required="{{ ($q['required'] ?? true) ? '1' : '0' }}"
                                min="0.0001"
                                max="{{ $q['max'] ?? 100000000 }}"
                                @if($q['required'] ?? true) required @endif
                                value="{{ $previous }}"
                            >

                            @if(!empty($q['unit']))
                                <span class="small-meta">
                                    Unit: {{ $q['unit'] }}
                                </span>
                            @endif
                        @else
                            <input
                                id="q_{{ $key }}"
                                name="technical[{{ $key }}]"
                                data-technical-key="{{ $key }}"
                                data-base-required="{{ ($q['required'] ?? true) ? '1' : '0' }}"
                                @if($q['required'] ?? true) required @endif
                                value="{{ $previous }}"
                            >
                        @endif
                    </div>
                @endif
            @endforeach
        </div>

        <div class="sep"></div>
        <h3 class="section-title">Quantity and price</h3>

        <div class="fields">
            <div class="field">
                <label for="quantity">Export Quantity <span class="required">*</span></label>
                <input id="quantity" type="number" inputmode="numeric" step="1" min="1" max="999999999" name="quantity" required
                       value="{{ old('quantity', $product->quantity) }}" placeholder="1000">
                <p class="hint">Whole numbers only.</p>
            </div>

            <div class="field">
                <label for="unit">Unit <span class="required">*</span></label>
                <select id="unit" name="unit" required>
                    <option value="">Select unit...</option>
                    @foreach(array_unique(array_filter([...\App\Models\Product::UNITS, $product->unit])) as $unit)
                        <option value="{{ $unit }}" @selected(old('unit', $product->unit) === $unit)>{{ $unit }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="price">Unit Price</label>
                <input id="price" type="number" step="0.01" min="0" name="price" value="{{ old('price', $product->price) }}" placeholder="12.50">
                <p class="hint">Leave blank to show &ldquo;Price on request&rdquo;.</p>
            </div>

            <div class="field">
                <label for="currency">Currency <span class="required">*</span></label>
                <select id="currency" name="currency" required>
                    @foreach(\App\Models\Product::CURRENCIES as $currency)
                        <option value="{{ $currency }}" @selected(old('currency', $product->currency ?? 'USD') === $currency)>{{ $currency }}</option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label for="moq">Minimum Order</label>
                <input id="moq" type="number" inputmode="numeric" step="1" min="1" name="moq" value="{{ old('moq', $product->moq) }}" placeholder="100">
            </div>
        </div>

        <div class="sep"></div>
        <h3 class="section-title">Weight and packaging</h3>

        <div class="fields">
            @foreach(['net_weight_kg' => 'Net Weight (kg)', 'gross_weight_kg' => 'Gross Weight (kg)'] as $key => $label)
                <div class="field">
                    <label for="{{ $key }}">{{ $label }} <span class="required">*</span></label>
                    <input id="{{ $key }}" type="number" step="any" min="0" name="{{ $key }}" required value="{{ old($key, $product->{$key}) }}">
                    <p class="hint">{{ $key === 'net_weight_kg' ? 'Total for the export quantity, without packaging.' : 'Total including packaging.' }}</p>
                </div>
            @endforeach

            <div class="field field-full">
                <label for="packaging_type">Packaging Type <span class="required">*</span></label>
                <select id="packaging_type" name="packaging_type" required>
                    <option value="">Select packaging...</option>
                    @foreach(\App\Models\Product::PACKAGING as $value => $label)
                        <option value="{{ $value }}" @selected(old('packaging_type', $product->packaging_type) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="fields fields-3" style="margin-top:18px">
            @foreach(['length_cm' => 'Package Length (cm)', 'width_cm' => 'Package Width (cm)', 'height_cm' => 'Package Height (cm)'] as $key => $label)
                <div class="field">
                    <label for="{{ $key }}">{{ $label }}</label>
                    <input id="{{ $key }}" type="number" step="any" min="0" name="{{ $key }}" value="{{ old($key, $product->{$key}) }}">
                </div>
            @endforeach
        </div>

        <div class="actions">
            <a class="btn btn-secondary" href="{{ $product->isCompleted() ? route('products.show', $product) : route('products.type', $product) }}">
                {{ $product->isCompleted() ? 'Cancel' : '← Back' }}
            </a>
            <button class="btn btn-primary" type="submit">{{ $product->isCompleted() ? 'Save Changes' : 'Save & Continue →' }}</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('product-tech-form');

    if (!form) return;

    const get = key =>
        form.querySelector(
            '[data-technical-key="' + key + '"]'
        )?.value || '';

    function refresh() {
        form.querySelectorAll('[data-question]').forEach(box => {
            const key = box.dataset.question;
            const dep = box.dataset.dependsOn;

            let active =
                !dep || get(dep) === box.dataset.dependsValue;

            @if($isUsbC)
                if (
                    key === 'connector_type' ||
                    key === 'voltage_rating_v'
                ) {
                    active =
                        get('connector_present') === 'yes';
                }

                if (key === 'telecommunication_use') {
                    active =
                        get('connector_present') === 'yes'
                        && get('voltage_rating_v') !== ''
                        && Number(get('voltage_rating_v')) <= 1000;
                }

                if (key === 'core_diameter_mm') {
                    active =
                        get('insulation_material') === 'plastic';
                }
            @endif

            @if($product->type->slug === 'power-cable')
                if (key === 'core_diameter_mm') {
                    active =
                        get('connector_present') === 'yes'
                        && get('insulation_material') === 'plastic';
                }
            @endif

            box.hidden = !active;

            box.style.display =
                active ? '' : 'none';

            box.querySelectorAll(
                'input,select,textarea'
            ).forEach(input => {
                input.disabled = !active;

                if (input.dataset.detailFor) {
                    input.required =
                        active
                        && get(input.dataset.detailFor) === 'yes';
                } else {
                    input.required =
                        active
                        && (
                            input.dataset.baseRequired !== '0'
                            || key === 'core_diameter_mm'
                        );
                }
            });
        });
    }

    form.addEventListener('change', refresh);
    form.addEventListener('input', refresh);

    refresh();
})();
</script>
@endpush
@endsection

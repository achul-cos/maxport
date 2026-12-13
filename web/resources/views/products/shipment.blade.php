@extends('products.layout')

@section('step', '4')
@section('page_title', 'Export & Transaction Details')
@section('subtitle', 'Enter product quantities, packaging, buyer information, pricing, and transaction terms.')

@section('content')
@php
    $info = $exportCase->shipment_information ?? [];
@endphp

<div class="card">
    <form
        method="post"
        action="{{ route('products.shipment.save', $exportCase->id) }}"
    >
        @csrf

        <h3 class="section-title">
            A. Quantity and Packaging
        </h3>

        <div class="fields">
            <div class="field">
                <label>
                    Export Quantity
                    <span class="required">*</span>
                </label>

                <input
                    type="number"
                    step="any"
                    min="0.001"
                    name="quantity"
                    required
                    value="{{ old('quantity', $info['quantity'] ?? '') }}"
                    placeholder="1000"
                >
            </div>

            <div class="field">
                <label>
                    Unit of Measurement
                    <span class="required">*</span>
                </label>

                <select name="quantity_unit" required>
                    <option value="">Select unit...</option>

                    @foreach(['PCS', 'KG', 'BOX', 'SET', 'CARTON', 'UNIT'] as $v)
                        <option
                            value="{{ $v }}"
                            @selected(old('quantity_unit', $info['quantity_unit'] ?? '') === $v)
                        >
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>
                    Net Weight (kg)
                    <span class="required">*</span>
                </label>

                <input
                    type="number"
                    step="any"
                    min="0"
                    name="net_weight_kg"
                    required
                    value="{{ old('net_weight_kg', $info['net_weight_kg'] ?? '') }}"
                >
            </div>

            <div class="field">
                <label>
                    Gross Weight (kg)
                    <span class="required">*</span>
                </label>

                <input
                    type="number"
                    step="any"
                    min="0"
                    name="gross_weight_kg"
                    required
                    value="{{ old('gross_weight_kg', $info['gross_weight_kg'] ?? '') }}"
                >

                <p class="hint">
                    Gross weight must not be less than net weight.
                </p>
            </div>

            <div class="field">
                <label>
                    Packaging Type
                    <span class="required">*</span>
                </label>

                <select name="packaging_type" required>
                    <option value="">Select packaging...</option>

                    @foreach([
                        'karton' => 'Carton',
                        'palet' => 'Pallet',
                        'peti' => 'Crate',
                        'karung' => 'Sack',
                        'lainnya' => 'Other'
                    ] as $k => $v)
                        <option
                            value="{{ $k }}"
                            @selected(old('packaging_type', $info['packaging_type'] ?? '') === $k)
                        >
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Package Length (cm)</label>

                <input
                    type="number"
                    step="any"
                    min="0"
                    name="length_cm"
                    value="{{ old('length_cm', $info['length_cm'] ?? '') }}"
                    placeholder="40"
                >
            </div>

            <div class="field">
                <label>Package Width (cm)</label>

                <input
                    type="number"
                    step="any"
                    min="0"
                    name="width_cm"
                    value="{{ old('width_cm', $info['width_cm'] ?? '') }}"
                    placeholder="30"
                >
            </div>

            <div class="field">
                <label>Package Height (cm)</label>

                <input
                    type="number"
                    step="any"
                    min="0"
                    name="height_cm"
                    value="{{ old('height_cm', $info['height_cm'] ?? '') }}"
                    placeholder="25"
                >
            </div>
        </div>

        <div class="sep"></div>

        <h3 class="section-title">
            B. Pricing and Buyer Information
        </h3>

        <div class="fields">
            <div class="field">
                <label>
                    Unit Price
                    <span class="required">*</span>
                </label>

                <input
                    type="number"
                    step="any"
                    min="0"
                    name="unit_price"
                    required
                    value="{{ old('unit_price', $info['unit_price'] ?? '') }}"
                    placeholder="25000"
                >
            </div>

            <div class="field">
                <label>
                    Currency
                    <span class="required">*</span>
                </label>

                <select name="currency" required>
                    <option value="">Select currency...</option>

                    @foreach(['IDR', 'USD', 'SGD'] as $v)
                        <option
                            value="{{ $v }}"
                            @selected(old('currency', $info['currency'] ?? '') === $v)
                        >
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>Buyer / Importer Name</label>

                <input
                    name="buyer_name"
                    id="buyer-name"
                    maxlength="200"
                    value="{{ old('buyer_name', $info['buyer_name'] ?? '') }}"
                    placeholder="Buyer's registered company name"
                >
            </div>

            <div class="field">
                <label>Buyer Address</label>

                <textarea
                    name="buyer_address"
                    id="buyer-address"
                    maxlength="1000"
                    placeholder="Buyer's full business address"
                >{{ old('buyer_address', $info['buyer_address'] ?? '') }}</textarea>
            </div>

            <div class="field field-full">
                <input
                    type="hidden"
                    name="buyer_unknown"
                    value="0"
                >

                <label class="checkline">
                    <input
                        type="checkbox"
                        name="buyer_unknown"
                        id="buyer-unknown"
                        value="1"
                        @checked((bool) old('buyer_unknown', $info['buyer_unknown'] ?? false))
                    >

                    Buyer information is not available yet
                </label>
            </div>
        </div>

        <div class="sep"></div>

        <h3 class="section-title">
            C. Transaction Terms
        </h3>

        <div class="fields">
            <div class="field">
                <label>
                    Incoterms
                    <span class="required">*</span>
                </label>

                <select name="incoterm" required>
                    <option value="">Select...</option>

                    @foreach([
                        'FOB' => 'FOB — Free On Board',
                        'CFR' => 'CFR — Cost and Freight',
                        'CIF' => 'CIF — Cost, Insurance and Freight'
                    ] as $k => $v)
                        <option
                            value="{{ $k }}"
                            @selected(old('incoterm', $info['incoterm'] ?? '') === $k)
                        >
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>
                    Named Port / Place
                    <span class="required">*</span>
                </label>

                <input
                    name="incoterm_place"
                    maxlength="180"
                    required
                    value="{{ old('incoterm_place', $info['incoterm_place'] ?? '') }}"
                    placeholder="Example: Port of Singapore"
                >

                <p class="hint">
                    FOB, CFR, and CIF apply to sea and inland waterway transport.
                </p>
            </div>

            <div class="field">
                <label>
                    Payment Method
                    <span class="required">*</span>
                </label>

                <select name="payment_method" required>
                    <option value="">Select...</option>

                    @foreach([
                        'TT' => 'T/T — Telegraphic Transfer',
                        'LC' => 'L/C — Letter of Credit',
                        'DP' => 'D/P — Documents Against Payment',
                        'OPEN_ACCOUNT' => 'Open Account',
                        'OTHER' => 'Other'
                    ] as $k => $v)
                        <option
                            value="{{ $k }}"
                            @selected(old('payment_method', $info['payment_method'] ?? '') === $k)
                        >
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="info" style="margin-top:22px">
            This information will be used to prepare draft export documents.
            It does not affect the HS Code classification.
            Select Incoterms according to the actual transport method
            and the agreed commercial terms.
        </div>

        <div class="actions">
            <a
                class="btn btn-secondary"
                href="{{ route('products.exporter', $exportCase->id) }}"
            >
                ← Back
            </a>

            <button class="btn btn-primary" type="submit">
                Save & Continue →
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(() => {
    const box = document.querySelector('#buyer-unknown');

    const fields = [
        document.querySelector('#buyer-name'),
        document.querySelector('#buyer-address')
    ];

    function apply() {
        fields.forEach(field => {
            field.disabled = box.checked;
            field.required = !box.checked;

            if (box.checked) {
                field.value = '';
            }
        });
    }

    box.addEventListener('change', apply);

    apply();
})();
</script>
@endpush
@endsection

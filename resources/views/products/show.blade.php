@extends('products.layout')

@section('step', '2')
@section('page_title', 'Technical Specifications')
@section('subtitle', 'Enter the actual technical specifications of your product.')

@section('content')
@php
    $feedback = session('classification_feedback');

    if (!$feedback && $exportCase->status === 'draft') {
        $r = $exportCase->classification_result ?? [];

        if (
            $r &&
            !in_array(
                $r['status'] ?? '',
                ['candidate_found', 'candidate_unverified'],
                true
            )
        ) {
            $feedback = app(
                \App\Services\Products\ProductTechnicalEligibility::class
            )->feedback($r);
        }
    }
@endphp

<div class="card" style="max-width:850px;margin:auto">
    <h2>{{ $exportCase->product->name }}</h2>

    @if($feedback)
        <div class="warning" role="alert">
            <b>
                {{ $feedback['title'] ?? 'The specifications require further review.' }}
            </b>

            @if(!empty($feedback['fields']))
                <p style="margin-top:7px">
                    Please review:
                    {{ implode(', ', $feedback['fields']) }}
                </p>
            @endif
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('products.technical.save', $exportCase->id) }}"
        id="product-tech-form"
    >
        @csrf

        <div class="fields">
            <div class="field field-full">
                <label for="product_name">
                    Product Name
                    <span class="required">*</span>
                </label>

                <input
                    id="product_name"
                    name="product_name"
                    required
                    maxlength="255"
                    value="{{ old('product_name', $exportCase->product_name) }}"
                >
            </div>

            <div class="field field-full">
                <label for="product_description">
                    Product Description
                    <span class="required">*</span>
                </label>

                <textarea
                    id="product_description"
                    name="product_description"
                    required
                    maxlength="3000"
                >{{ old('product_description', $exportCase->product_description) }}</textarea>
            </div>

            @foreach($questions as $q)
                @php
                    $key = $q['key'];
                    $type = $q['type'];

                    $previous = old(
                        'technical.' . $key,
                        ($exportCase->technical_answers ?? [])[$key] ?? ''
                    );

                    $detail = old(
                        'technical.' . $key . '_detail',
                        ($exportCase->technical_answers ?? [])[$key . '_detail'] ?? ''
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
                        class="field field-full"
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

        <div class="actions">
            <a
                class="btn btn-secondary"
                href="{{ route('products.create') }}"
            >
                ← Back
            </a>

            <button
                class="btn btn-primary"
                type="submit"
            >
                Check HS Code & Continue →
            </button>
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

            @if($exportCase->product->slug === 'power-cable')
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

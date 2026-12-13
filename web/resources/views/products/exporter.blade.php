@extends('products.layout')

@section('step', '3')
@section('page_title', 'Exporter Information')
@section('subtitle', 'Enter your business details and contact information for export document preparation.')

@section('content')
@php
    $info = $exportCase->exporter_information ?? [];

    $hsPreview = $exportCase->classification_result['hs_code_8_candidate'] ?? null;
@endphp

<div class="card">
    @if($hsPreview)
        <div class="info" style="margin-bottom:18px">
            <b>Preliminary classification completed.</b>

            HS Code candidate:

            <strong>
                {{ substr($hsPreview, 0, 4) }}.{{ substr($hsPreview, 4, 2) }}.{{ substr($hsPreview, 6, 2) }}
            </strong>

            <div style="margin-top:6px">
                {{ $exportCase->classification_result['code_description'] ?? '' }}
            </div>

            @if(!empty($exportCase->classification_result['reference']['url']))
                <div style="margin-top:8px">
                    <a
                        href="{{ $exportCase->classification_result['reference']['url'] }}"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        View Classification Reference
                    </a>
                </div>
            @endif

            <small>
                This HS Code candidate requires verification before official use.
            </small>
        </div>
    @endif

    <h2>Business and Contact Details</h2>

    <p class="sub">
        This information is used to prepare export documents.
        It does not affect the HS Code classification.
    </p>

    <form
        method="post"
        action="{{ route('products.exporter.save', $exportCase->id) }}"
    >
        @csrf

        <div class="fields">
            <div class="field">
                <label>
                    Business / Exporter Name
                    <span class="required">*</span>
                </label>

                <input
                    name="business_name"
                    required
                    maxlength="200"
                    value="{{ old('business_name', $info['business_name'] ?? '') }}"
                    placeholder="Registered business name"
                >
            </div>

            <div class="field">
                <label>
                    Business Address
                    <span class="required">*</span>
                </label>

                <textarea
                    name="business_address"
                    required
                    maxlength="1000"
                    placeholder="Street, building number, city, province, postal code, Indonesia"
                >{{ old('business_address', $info['business_address'] ?? '') }}</textarea>
            </div>

            <div class="field">
                <label>
                    Business Identification Type
                    <span class="required">*</span>
                </label>

                <select name="identity_type" required>
                    <option value="">Select...</option>

                    @foreach([
                        'NIB' => 'NIB — Business Identification Number',
                        'NPWP' => 'NPWP — Taxpayer Identification Number'
                    ] as $k => $v)
                        <option
                            value="{{ $k }}"
                            @selected(old('identity_type', $info['identity_type'] ?? '') === $k)
                        >
                            {{ $v }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="field">
                <label>
                    NIB / NPWP Number
                    <span class="required">*</span>
                </label>

                <input
                    name="identity_number"
                    inputmode="numeric"
                    required
                    maxlength="16"
                    value="{{ old('identity_number', $info['identity_number'] ?? '') }}"
                    placeholder="Numbers only, without punctuation"
                >

                <p class="hint">
                    NIB: 13 digits. NPWP: 15 or 16 digits.
                </p>
            </div>

            <div class="field">
                <label>
                    Contact Email
                    <span class="required">*</span>
                </label>

                <input
                    type="email"
                    name="contact_email"
                    required
                    maxlength="254"
                    value="{{ old('contact_email', $info['contact_email'] ?? '') }}"
                    placeholder="name@company.com"
                >
            </div>

            <div class="field">
                <label>
                    Phone Number
                    <span class="required">*</span>
                </label>

                <input
                    name="contact_phone"
                    required
                    maxlength="25"
                    value="{{ old('contact_phone', $info['contact_phone'] ?? '') }}"
                    placeholder="+62..."
                >
            </div>
        </div>

        <div class="info" style="margin-top:25px">
            <b>Business Data Privacy</b>

            <p style="margin-top:6px">
                Your information is stored in the application database.
                Access to this page requires authentication.
                Use sample business information during development
                and conduct a security review before public deployment.
            </p>
        </div>

        <div class="actions">
            <a
                class="btn btn-secondary"
                href="{{ route('products.show', $exportCase->id) }}"
            >
                ← Back
            </a>

            <div class="actions-right">
                <button class="btn btn-primary" type="submit">
                    Save & Continue →
                </button>
            </div>
        </div>
    </form>
</div>
@endsection

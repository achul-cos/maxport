@extends('products.layout')

@section('step', '6')
@section('page_title', 'Product Classification Result')
@section('subtitle', 'View the HS Code candidate identified for your product.')

@section('content')
@php
    $result = $exportCase->classification_result ?? [];

    $hs = $result['hs_code_8_candidate']
        ?? $result['hs_code_8']
        ?? null;

    $valid = is_string($hs)
        && preg_match('/^[0-9]{8}$/', $hs);
@endphp

<div class="card" style="max-width:760px;margin:0 auto">
    <h2>Product Classification Result</h2>

    <strong style="font-size:16px;color:#194b88">
        {{ $exportCase->product_name }}
    </strong>

    <div class="result-panel" style="margin-top:22px">
        <div class="small-meta">
            HS CODE CANDIDATE
        </div>

        <div class="result-code" style="font-size:36px">
            {{
                $valid
                    ? substr($hs, 0, 4) . '.' . substr($hs, 4, 2) . '.' . substr($hs, 6, 2)
                    : 'Not Yet Classified'
            }}
        </div>

        @if($valid)
            <div style="font-weight:700;color:#324864">
                {{ $result['code_description'] ?? 'Product Classification' }}
            </div>

            <div class="small-meta" style="margin-top:8px">
                8-Digit HS Code Candidate
            </div>
        @else
            <div class="small-meta">
                Please review the product's technical specifications.
            </div>
        @endif
    </div>

    <div class="actions">
        <a
            class="btn btn-secondary"
            href="{{ route('products.show', $exportCase->id) }}"
        >
            Edit Specifications
        </a>

        <a
            class="btn btn-primary"
            href="{{ route('history.index') }}"
        >
            View History
        </a>
    </div>
</div>
@endsection

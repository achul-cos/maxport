@extends('documents.layout')

@section('page_title', 'Preview: '.$definition['label'])
@section('subtitle', 'Check the data below. You can edit it or download the DOCX file.')

@section('content')
<div class="card">
    <h2>{{ $document->document_number }}</h2>
    <p class="sub">
        Status: <strong>{{ ucfirst($document->status) }}</strong>
        &middot; Revision {{ $document->revision }}
        @if($document->generated_at)
            &middot; Generated {{ $document->generated_at->format('d M Y H:i') }}
        @endif
    </p>

    @if($hsUnverified)
        <div class="warning">
            HS Code is an unverified candidate. Confirm it before any official use.
        </div>
    @endif

    @foreach($sections as $section)
        <h3 class="section-title">{{ $section['title'] }}</h3>
        <div class="summary-rows">
            @foreach($section['fields'] as $key => $field)
                @php
                    $raw = $document->data[$key] ?? '';
                    $shown = $field['input'] === 'select' ? ($field['options'][$raw] ?? $raw) : $raw;
                @endphp
                <div class="row-layout">
                    <span class="label">{{ $field['label'] }}</span>
                    <span style="white-space: pre-line">{{ $shown !== '' ? $shown : '-' }}</span>
                </div>
            @endforeach
        </div>
    @endforeach

    <h3 class="section-title">Calculated Totals ({{ $document->data['currency'] ?? '' }})</h3>
    <div class="summary-rows">
        <div class="row-layout"><span class="label">Subtotal (quantity x unit price)</span><span>{{ number_format($totals['subtotal'], 2) }}</span></div>
        <div class="row-layout"><span class="label">Discount</span><span>- {{ number_format($totals['discount'], 2) }}</span></div>
        <div class="row-layout"><span class="label">Additional charges</span><span>{{ number_format($totals['additional_charges'], 2) }}</span></div>
        <div class="row-layout"><span class="label">Freight</span><span>{{ number_format($totals['freight'], 2) }}</span></div>
        <div class="row-layout"><span class="label">Insurance</span><span>{{ number_format($totals['insurance'], 2) }}</span></div>
        <div class="row-layout"><span class="label"><strong>Grand total</strong></span><span><strong>{{ number_format($totals['grand_total'], 2) }}</strong></span></div>
    </div>

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('documents.index') }}">Back to documents</a>
        <div class="actions-right">
            <a class="btn btn-secondary" href="{{ route('documents.edit', $document->id) }}">Edit</a>
            @if($document->status === 'generated')
                <a class="btn btn-primary" href="{{ route('documents.download', $document->id) }}">Download DOCX</a>
            @endif
        </div>
    </div>
</div>
@endsection

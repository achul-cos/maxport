@extends('documents.layout')

@section('page_title', 'Export Document Center')
@section('subtitle', 'Review the documents available for this product and continue where you left off.')
@section('step', '1')

@section('content')
@php
    $product = $payload['product'] ?? [];
    $exporter = $payload['exporter'] ?? [];
    $shipment = $payload['shipment_and_transaction'] ?? [];
    $hs = $product['hs_code_8'] ?? ($product['hs_code_8_candidate'] ?? null);
    $buyer = empty($shipment['buyer_unknown']) ? ($shipment['buyer_name'] ?? null) : null;
    // Product Identification (ExportDocumentPayload) does not record a destination country today.
    // Show it only if the payload provides one; never assume a country.
    $destination = is_string($shipment['destination_country'] ?? null) ? trim($shipment['destination_country']) : '';
@endphp

<div class="card">
    <div class="summary-head">
        <div>
            <div class="k">Selected export product</div>
            <h2>{{ $exportCase->product_name }}</h2>
            <p class="sub">{{ $exportCase->product_description }}</p>
            <div>
                @if($hs)
                    <span class="chip chip-info">HS {{ $hs }}</span>
                    @if($hsUnverified) <span class="chip chip-warn">Needs verification</span> @else <span class="chip chip-ok">Verified</span> @endif
                @else
                    <span class="chip chip-warn">HS Code not available</span>
                @endif
            </div>
        </div>
        <div>
            <div class="k">Exporter</div>
            <p><strong>{{ $exporter['business_name'] ?? '-' }}</strong></p>
            <div class="k">Buyer</div>
            <p>{{ $buyer ?: 'Not available (enter it in the document)' }}</p>
            <div class="k">Destination</div>
            <p>{{ $destination !== '' ? $destination : 'Not specified (enter the destination country in the PEB Draft)' }}</p>
        </div>
    </div>
</div>

<div class="card">
    <h2>Document preparation progress</h2>
    <div class="progress-row">
        <span>{{ $stats['generated_types'] }} of {{ $stats['available'] }} available document{{ $stats['available'] === 1 ? '' : 's' }} generated</span>
        <div class="progress"><span style="width: {{ $stats['percent'] }}%"></span></div>
        <span class="progress-pct">{{ $stats['percent'] }}%</span>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card"><div class="stat-label">Supported documents</div><div class="stat-value">{{ $stats['supported'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Available now</div><div class="stat-value">{{ $stats['available'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Drafts</div><div class="stat-value">{{ $stats['drafts'] }}</div></div>
    <div class="stat-card"><div class="stat-label">Document types generated (DOCX available)</div><div class="stat-value">{{ $stats['generated'] }} of {{ $stats['available'] }}</div></div>
</div>

@if($stats['generated_missing'] > 0 || $stats['generated_unchecked'] > 0 || $stats['failed'] > 0)
    <div class="warning" role="status">
        <strong>Needs attention:</strong>
        @if($stats['generated_missing'] > 0)
            {{ $stats['generated_missing'] }} generated document{{ $stats['generated_missing'] === 1 ? '' : 's' }} with the DOCX file missing.
        @endif
        @if($stats['generated_unchecked'] > 0)
            {{ $stats['generated_unchecked'] }} generated document{{ $stats['generated_unchecked'] === 1 ? '' : 's' }} whose file cannot be checked right now (storage not responding; the file may still exist).
        @endif
        @if($stats['failed'] > 0)
            {{ $stats['failed'] }} document{{ $stats['failed'] === 1 ? '' : 's' }} where generation failed.
        @endif
        These documents have no downloadable DOCX. A document type only counts as generated when at least one of its documents has an available DOCX.
    </div>
@endif

<div class="card">
    <h2>Document checklist</h2>
    <p class="sub">Documents MAXPORT can prepare for you. Always confirm the final requirements with the official rules for your shipment.</p>

    @foreach($types as $key => $type)
        @php
            $latest = ($documents[$key] ?? collect())->first();
            $latestFile = $latestStates[$key] ?? null;
            // Status of the latest document of this type. A storage error is never reported as "missing".
            if (! $type['available']) { $chipClass = 'chip-muted'; $chipText = 'Coming soon'; }
            elseif (! $latest) { $chipClass = 'chip-muted'; $chipText = 'Not started'; }
            elseif ($latest->status === 'generated' && $latestFile === 'available') { $chipClass = 'chip-ok'; $chipText = 'Generated'; }
            elseif ($latest->status === 'generated' && $latestFile === 'unreadable') { $chipClass = 'chip-warn'; $chipText = 'File cannot be checked - storage not responding'; }
            elseif ($latest->status === 'generated') { $chipClass = 'chip-warn'; $chipText = 'DOCX file missing - generate again'; }
            elseif ($latest->status === 'failed') { $chipClass = 'chip-warn'; $chipText = 'Generation failed - try again'; }
            elseif ($latestFile === 'outdated') { $chipClass = 'chip-warn'; $chipText = 'Draft - DOCX outdated'; }
            else { $chipClass = 'chip-warn'; $chipText = 'Draft - needs completion'; }
        @endphp
        <div class="doc-row">
            <div class="doc-main">
                <div class="doc-name">{{ $type['label'] }}</div>
                <div class="doc-desc">{{ $type['description'] }}</div>
            </div>
            <span class="chip {{ $chipClass }}">{{ $chipText }}</span>
            <div class="doc-actions">
                @if($type['available'])
                    @if($latest)
                        <a class="btn btn-primary" href="{{ $latest->status === 'generated' ? route('documents.show', $latest->id) : route('documents.edit', $latest->id) }}">
                            {{ $latest->status === 'generated' ? 'Open' : 'Continue' }}
                        </a>
                        @if($latest->status === 'generated' && $latestFile === 'available')
                            <a href="{{ route('documents.download', $latest->id) }}">Download</a>
                        @endif
                        <a href="{{ route('documents.create', [$exportCase->id, $key]) }}">New</a>
                    @else
                        <a class="btn btn-primary" href="{{ route('documents.create', [$exportCase->id, $key]) }}">Create</a>
                    @endif
                @endif
            </div>
        </div>
    @endforeach

    <p class="small-meta mt-3.5">
        Documents issued by third parties (for example the Bill of Lading from the carrier or an official Certificate of Origin)
        are not generated by MAXPORT.
    </p>

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('documents.index') }}">&larr; Back</a>
        <a class="btn btn-secondary" href="{{ route('documents.history', ['product' => $exportCase->id]) }}">Document History for this product</a>
    </div>
</div>
@endsection

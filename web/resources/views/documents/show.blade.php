@extends('documents.layout')

@section('page_title', 'Document Preview')
@section('subtitle', 'Review the document before downloading it.')
@section('step', '3')

@section('content')
<div class="doc-grid">
    <div class="card" style="margin:0">
        <h2>{{ $definition['label'] }} - {{ $document->document_number ?: 'no number yet' }}</h2>
        @if(! empty($definition['notice']))
            <div class="warning" role="note">{{ $definition['notice'] }}</div>
        @endif
        @include($definition['paper'])
    </div>

    <aside class="card doc-aside" style="margin:0">
        <h2>Final review</h2>

        <p>
            @if($document->status === 'generated' && $fileState === 'available')
                <span class="chip chip-ok">DOCX generated</span>
            @elseif($document->status === 'generated' && $fileState === 'unreadable')
                <span class="chip chip-warn">DOCX file cannot be checked</span>
            @elseif($document->status === 'generated')
                <span class="chip chip-warn">DOCX file missing</span>
            @elseif($document->status === 'failed')
                <span class="chip chip-warn">Generation failed</span>
            @else
                <span class="chip chip-info">Draft preview</span>
            @endif
            <span class="small-meta">Revision {{ $document->revision }}</span>
        </p>

        <div class="progress-row">
            <span>{{ $completion['done'] }} / {{ $completion['total'] }}</span>
            <div class="progress"><span style="width: {{ $completion['percent'] }}%"></span></div>
        </div>

        <strong>Review checklist</strong>
        <ul class="review-list">
            @foreach($checklist as $item)
                <li class="{{ $item['ok'] ? 'ok' : '' }}">{{ $item['label'] }}</li>
            @endforeach
        </ul>

        @if($document->status !== 'generated' && $document->file_path)
            <p class="small-meta">The existing DOCX file is outdated. Generate it again to include your latest changes.</p>
        @endif
        @if($document->status === 'generated' && $fileState === 'missing')
            <p class="small-meta">This document was generated, but its DOCX file is no longer in storage. Your data is kept; generate the DOCX again.</p>
        @elseif($document->status === 'generated' && $fileState === 'unreadable')
            <p class="small-meta">The storage could not be checked right now, so MAXPORT cannot confirm whether the DOCX file still exists. Try again later or generate it again.</p>
        @endif

        <div class="aside-actions">
            <a class="btn btn-secondary" href="{{ route('documents.edit', $document->id) }}">Edit Information</a>

            @if($document->status === 'generated' && $fileState === 'available')
                <a class="btn btn-primary" href="{{ route('documents.download', $document->id) }}">Download DOCX</a>
            @elseif($completion['complete'])
                <form method="post" action="{{ route('documents.generate', $document->id) }}">
                    @csrf
                    <button class="btn btn-primary" type="submit" style="width:100%">Generate DOCX</button>
                </form>
            @else
                <p class="small-meta">Complete the missing information to generate the DOCX:
                    {{ implode(', ', $completion['missing']) }}.</p>
            @endif

            <a class="btn btn-secondary" href="{{ route('documents.types', $document->product_export_case_id) }}">Back to Document Center</a>
            <a class="btn btn-secondary" href="{{ route('documents.history') }}">Document History</a>
        </div>
    </aside>
</div>
@endsection

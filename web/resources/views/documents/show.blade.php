@extends('documents.layout')

@section('page_title', 'Document Preview')
@section('subtitle', 'Review the document before downloading it.')
@section('step', '3')

@section('content')
<div class="doc-grid">
    <div class="card m-0">
        <h2>{{ $definition['label'] }} - {{ $document->document_number ?: 'no number yet' }}</h2>
        @include('documents.partials.invoice-paper')
    </div>

    <aside class="card doc-aside m-0">
        <h2>Final review</h2>

        <p>
            @if($document->status === 'generated')
                <span class="chip chip-ok">DOCX generated</span>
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

        <div class="aside-actions">
            <a class="btn btn-secondary" href="{{ route('documents.edit', $document->id) }}">Edit Information</a>

            @if($document->status === 'generated')
                <a class="btn btn-primary" href="{{ route('documents.download', $document->id) }}">Download DOCX</a>
                <a class="btn btn-secondary" href="{{ route('screenings.upload', ['document' => $document->id]) }}">Check Filled Document</a>
            @elseif($completion['complete'])
                <form method="post" action="{{ route('documents.generate', $document->id) }}">
                    @csrf
                    <button class="btn btn-primary w-full" type="submit">Generate DOCX</button>
                </form>
            @else
                <p class="small-meta">Complete the missing information to generate the DOCX:
                    {{ implode(', ', $completion['missing']) }}.</p>
            @endif

            <a class="btn btn-secondary" href="{{ route('documents.types', $document->product_export_case_id) }}">Back to Document Center</a>
        </div>
    </aside>
</div>
@endsection

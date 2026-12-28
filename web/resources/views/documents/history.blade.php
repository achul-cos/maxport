@extends('documents.layout')

@section('page_title', 'Document History')
@section('subtitle', 'All export documents you have saved or generated: Commercial Invoice, Packing List, Shipping Instruction and PEB Draft.')

@section('content')
<div class="card">
    <form method="get" action="{{ route('documents.history') }}" class="fields" role="search" aria-label="Search and filter documents">
        <div class="field">
            <label for="history-q">Search (document number or product)</label>
            <input id="history-q" type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" placeholder="e.g. INV-2026 or Electric Kettle">
        </div>
        <div class="field">
            <label for="history-type">Document type</label>
            <select id="history-type" name="type">
                <option value="">All types</option>
                @foreach($types as $key => $type)
                    <option value="{{ $key }}" @selected($filters['type'] === $key)>{{ $type['label'] }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="history-status">Status</label>
            <select id="history-status" name="status">
                <option value="">All statuses</option>
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="field">
            <label for="history-product">Product</label>
            <select id="history-product" name="product">
                <option value="">All products</option>
                @foreach($cases as $case)
                    <option value="{{ $case->id }}" @selected($filters['product'] === $case->id)>{{ $case->product_name ?: '(unnamed product)' }}</option>
                @endforeach
            </select>
        </div>
        <div class="field-full" style="display:flex;gap:10px;flex-wrap:wrap">
            <button class="btn btn-primary" type="submit">Apply</button>
            @if($filtered)
                <a class="btn btn-secondary" href="{{ route('documents.history') }}">Reset filters</a>
            @endif
        </div>
    </form>
</div>

<div class="card">
    <h2>Documents ({{ $documents->total() }})</h2>

    @if($documents->isEmpty())
        @if($filtered)
            <p class="sub">No documents match your search or filters.</p>
        @else
            <p class="sub">No documents created yet. Open the Document Center, choose an identified product and create your first document.</p>
        @endif
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Document</th>
                        <th>Number</th>
                        <th>Product</th>
                        <th>Created</th>
                        <th>Status</th>
                        <th>File</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @foreach($documents as $doc)
                    @php $state = $rowStates[$doc->id]; @endphp
                    <tr>
                        <td>
                            {{ $types[$doc->document_type]['label'] ?? $doc->document_type }}
                            @if($doc->revision > 1)<br><span class="small-meta">Revision {{ $doc->revision }}</span>@endif
                        </td>
                        <td>{{ $doc->document_number ?: '(no number yet)' }}</td>
                        <td>{{ $doc->exportCase->product_name ?? '-' }}</td>
                        <td>{{ $doc->created_at->format('d M Y H:i') }}</td>
                        <td>@include('documents.partials.status-chip', ['doc' => $doc])</td>
                        <td>@include('documents.partials.file-state', ['doc' => $doc, 'state' => $state])</td>
                        <td>@include('documents.partials.document-actions', ['doc' => $doc, 'state' => $state])</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:18px">
            {{ $documents->links() }}
        </div>

        <p class="small-meta" style="margin-top:10px">
            "File missing" means the document was generated but its DOCX file is no longer in storage. The record and its data are kept:
            open the preview and generate the DOCX again. "File cannot be checked" means the storage did not answer; the file may still exist.
        </p>
    @endif

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('documents.index') }}">&larr; Back to Document Center</a>
        <span></span>
    </div>
</div>
@endsection

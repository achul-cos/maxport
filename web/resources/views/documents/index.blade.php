@extends('documents.layout')

@section('page_title', 'Export Document Center')
@section('subtitle', 'Prepare and manage your export documentation in one place.')
@section('step', '1')

@section('content')
<div class="card">
    <h2>Select a product</h2>

    @if($products->isEmpty())
        <div class="warning">
            You do not have any completed products yet. Add a product first, then come back here.
        </div>

        <div class="actions">
            <span></span>
            <a class="btn btn-primary" href="{{ route('products.create') }}">Add Product</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>HS Code</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($products as $product)
                    <tr>
                        <td>{{ $product->name }}</td>
                        <td>
                            {{ $product->hsLabel() ?? '-' }}
                            @if($product->hs_code && ! $product->hsVerified())
                                <span class="chip chip-warn">Needs verification</span>
                            @endif
                        </td>
                        <td>{{ $product->updated_at->format('d M Y') }}</td>
                        <td>
                            <a class="btn btn-primary" href="{{ route('documents.types', $product->id) }}">Open</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <div class="summary-head" style="align-items:center">
        <h2 style="margin:0">Recent documents</h2>
        <a class="btn btn-secondary" href="{{ route('documents.history') }}">Open Document History{{ $totalDocuments > 0 ? ' ('.$totalDocuments.')' : '' }}</a>
    </div>

    @if($documents->isEmpty())
        <p class="sub">No documents created yet.</p>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Number</th>
                        <th>Type</th>
                        <th>Product</th>
                        <th>Status</th>
                        <th>File</th>
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($documents as $doc)
                    @php $state = $rowStates[$doc->id]; @endphp
                    <tr>
                        <td>{{ $doc->document_number ?: '(no number yet)' }}</td>
                        <td>{{ $types[$doc->document_type]['label'] ?? $doc->document_type }}</td>
                        <td>{{ $doc->product->name ?? '-' }}</td>
                        <td>@include('documents.partials.status-chip', ['doc' => $doc])</td>
                        <td>@include('documents.partials.file-state', ['doc' => $doc, 'state' => $state])</td>
                        <td>{{ $doc->updated_at->format('d M Y H:i') }}</td>
                        <td>@include('documents.partials.document-actions', ['doc' => $doc, 'state' => $state])</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        @if($totalDocuments > $documents->count())
            <p class="small-meta" style="margin-top:10px">Showing the {{ $documents->count() }} most recent of {{ $totalDocuments }} documents. Open Document History to search and filter all of them.</p>
        @endif
    @endif
</div>
@endsection

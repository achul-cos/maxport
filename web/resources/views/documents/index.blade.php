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
    <h2>Document history</h2>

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
                        <th>Updated</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($documents as $doc)
                    <tr>
                        <td>{{ $doc->document_number ?: '(no number yet)' }}</td>
                        <td>{{ $types[$doc->document_type]['label'] ?? $doc->document_type }}</td>
                        <td>{{ $doc->product->name ?? '-' }}</td>
                        <td>
                            <span class="chip {{ $doc->status === 'generated' ? 'chip-ok' : ($doc->status === 'failed' ? 'chip-warn' : 'chip-info') }}">{{ ucfirst($doc->status) }}</span>
                        </td>
                        <td>{{ $doc->updated_at->format('d M Y H:i') }}</td>
                        <td>
                            <a href="{{ route('documents.show', $doc->id) }}">Preview</a>
                            @if($doc->status === 'generated')
                                &middot; <a href="{{ route('documents.download', $doc->id) }}">Download DOCX</a>
                            @else
                                &middot; <a href="{{ route('documents.edit', $doc->id) }}">Continue editing</a>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

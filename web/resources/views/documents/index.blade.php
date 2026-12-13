@extends('documents.layout')

@section('page_title', 'Export Documents')
@section('subtitle', 'Choose a product you have identified, then create its draft documents.')

@section('content')
<div class="card">
    <h2>Your Identified Products</h2>

    @if($cases->isEmpty())
        <div class="warning">
            You do not have any identified product yet. Complete a Product Identification first, then come back here.
        </div>

        <div class="actions">
            <span></span>
            <a class="btn btn-primary" href="{{ route('products.create') }}">Go to Product Identification</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>HS Code</th>
                        <th>Identified</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($cases as $case)
                    @php
                        $hs = $case->classification_result['hs_code_8'] ?? ($case->classification_result['hs_code_8_candidate'] ?? null);
                        $verified = ! empty($case->classification_result['hs_code_8']) && ! ($case->classification_result['review_required'] ?? true);
                    @endphp
                    <tr>
                        <td>{{ $case->product_name }}</td>
                        <td>
                            {{ $hs ?? '-' }}
                            @if($hs && ! $verified)
                                <span class="pill">Unverified</span>
                            @endif
                        </td>
                        <td>{{ optional($case->classified_at)->format('d M Y') }}</td>
                        <td>
                            <a class="btn btn-primary" href="{{ route('documents.types', $case->id) }}">Create document</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>

<div class="card">
    <h2>Document History</h2>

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
                        <th>Created</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($documents as $doc)
                    <tr>
                        <td>{{ $doc->document_number }}</td>
                        <td>{{ $types[$doc->document_type]['label'] ?? $doc->document_type }}</td>
                        <td>{{ $doc->exportCase->product_name ?? '-' }}</td>
                        <td>{{ ucfirst($doc->status) }}</td>
                        <td>{{ $doc->created_at->format('d M Y H:i') }}</td>
                        <td>
                            <a href="{{ route('documents.show', $doc->id) }}">Open</a>
                            @if($doc->status === 'generated')
                                &middot; <a href="{{ route('documents.download', $doc->id) }}">Download DOCX</a>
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

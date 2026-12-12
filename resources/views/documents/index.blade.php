@extends('documents.layout')

@section('page_title', 'Export Document Center')
@section('subtitle', 'Prepare and manage your export documentation in one place.')
@section('step', '1')

@section('content')
<div class="card">
    <h2>Select an identified product</h2>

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
                                <span class="chip chip-warn">Needs verification</span>
                            @endif
                        </td>
                        <td>{{ optional($case->classified_at)->format('d M Y') }}</td>
                        <td>
                            <a class="btn btn-primary" href="{{ route('documents.types', $case->id) }}">Open</a>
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
                        <td>{{ $doc->exportCase->product_name ?? '-' }}</td>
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

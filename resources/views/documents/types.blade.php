@extends('documents.layout')

@section('page_title', 'Choose Document')
@section('subtitle', 'Select the document you want to prepare for this product.')

@section('content')
<div class="card">
    <h2>{{ $exportCase->product_name }}</h2>

    <div class="choice-grid">
        @foreach($types as $key => $type)
            <div class="choice">
                <div class="choice-top">
                    <strong>{{ $type['label'] }}</strong>
                    @unless($type['available'])
                        <span class="pill">Coming soon</span>
                    @endunless
                </div>
                <p class="small-meta">{{ $type['description'] }}</p>

                @if($type['available'])
                    <a class="btn btn-primary" href="{{ route('documents.create', [$exportCase->id, $key]) }}">Create</a>
                @endif
            </div>
        @endforeach
    </div>

    <div class="actions">
        <a class="btn btn-secondary" href="{{ route('documents.index') }}">&larr; Back</a>
        <span></span>
    </div>
</div>
@endsection

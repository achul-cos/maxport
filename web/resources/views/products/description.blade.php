@extends('products.layout')

@section('step', '3')
@section('page_title', $product->isCompleted() ? 'Edit Product Description' : 'Add Product')
@section('subtitle', 'Describe your product.')

@section('content')
<div class="card">
    <h2>Product description</h2>
    <p class="sub">{{ $product->name }}</p>

    <form method="POST" action="{{ route('products.description.update', $product) }}">
        @csrf
        @method('PUT')

        <div class="fields">
            <div class="field field-full">
                <label for="description">Description <span class="required">*</span></label>
                <textarea id="description" name="description" required minlength="5" maxlength="5000" rows="7"
                          placeholder="Materials, features, intended use, and anything else that describes the product.">{{ old('description', $product->description) }}</textarea>
                <p class="hint">Also used as the goods description in your export documents.</p>
            </div>
        </div>

        <div class="actions">
            <a class="btn btn-secondary" href="{{ $product->isCompleted() ? route('products.show', $product) : route('products.information', $product) }}">
                {{ $product->isCompleted() ? 'Cancel' : '← Back' }}
            </a>
            <button class="btn btn-primary" type="submit">{{ $product->isCompleted() ? 'Save Changes' : 'Continue →' }}</button>
        </div>
    </form>
</div>
@endsection

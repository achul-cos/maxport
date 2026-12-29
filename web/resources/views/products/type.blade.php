@extends('products.layout')

@section('step', '1')
@section('page_title', $product ? 'Change Product Type' : 'Add Product')
@section('subtitle', 'Choose the category and type that best match your product.')

@section('content')
@php
    $selectedType = (int) old('product_type_id', $product?->product_type_id);
    $selectedCategory = $categories->first(fn ($category) => $category->products->contains('id', $selectedType)) ?? $categories->first();
@endphp

<div class="card">
    <h2>Product category</h2>

    @if($categories->isEmpty())
        <div class="warning">
            No products are currently available.
            Please contact the MAXPORT administrator.
        </div>
    @else
        <form
            action="{{ $product ? route('products.type.update', $product) : route('products.store') }}"
            method="POST"
            id="product-form"
        >
            @csrf
            @if($product) @method('PUT') @endif

            @if($product?->technical_answers)
                <div class="warning">
                    Choosing a different type clears the technical specifications and HS Code of this product.
                </div>
            @endif

            <div class="choice-grid">
                @foreach($categories as $category)
                    <label
                        class="choice"
                        data-category="{{ $category->id }}"
                    >
                        <span class="choice-top">
                            <input
                                type="radio"
                                name="category_choice"
                                value="{{ $category->id }}"
                                @checked($category->is($selectedCategory))
                            >

                            <strong>
                                {{ $category->name }}
                            </strong>
                        </span>

                        <p>{{ $category->description }}</p>
                    </label>
                @endforeach
            </div>

            <h3 class="section-title">
                Product type
            </h3>

            @foreach($categories as $category)
                <div
                    class="product-list"
                    data-products="{{ $category->id }}"
                    @if(!$category->is($selectedCategory)) style="display:none" @endif
                >
                    @foreach($category->products as $type)
                        <label class="product-option">
                            <input
                                type="radio"
                                name="product_type_id"
                                value="{{ $type->id }}"
                                @checked($type->id === $selectedType)
                            >

                            <span style="flex:1">
                                <strong>
                                    {{ $type->name }}
                                </strong>

                                <span
                                    class="small-meta"
                                    style="display:block;margin-top:3px"
                                >
                                    {{ $type->description }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endforeach

            <div class="actions">
                <a class="btn btn-secondary" href="{{ $product ? route('products.show', $product) : route('products.index') }}">Cancel</a>

                <button
                    class="btn btn-primary"
                    type="submit"
                    id="start-btn"
                >
                    Continue →
                </button>
            </div>
        </form>
    @endif
</div>

@push('scripts')
<script>
(() => {
    const form = document.getElementById('product-form');

    if (!form) return;

    const groups = Array.from(
        form.querySelectorAll('[data-products]')
    );

    const cats = Array.from(
        form.querySelectorAll('[data-category]')
    );

    const btn = document.getElementById('start-btn');

    function update() {
        const cat = form.querySelector(
            'input[name="category_choice"]:checked'
        )?.value;

        cats.forEach(el => {
            el.classList.toggle(
                'selected',
                el.dataset.category === cat
            );
        });

        groups.forEach(group => {
            const active =
                group.dataset.products === cat;

            group.style.display =
                active ? 'grid' : 'none';

            group.querySelectorAll(
                'input[name="product_type_id"]'
            ).forEach(input => {
                input.disabled = !active;

                if (!active) {
                    input.checked = false;
                }
            });

            if (active) {
                const first = group.querySelector(
                    'input[name="product_type_id"]'
                );

                if (
                    first &&
                    !group.querySelector(
                        'input[name="product_type_id"]:checked'
                    )
                ) {
                    first.checked = true;
                }
            }
        });

        btn.disabled = !form.querySelector(
            'input[name="product_type_id"]:checked'
        );
    }

    form.addEventListener('change', update);

    update();
})();
</script>
@endpush
@endsection

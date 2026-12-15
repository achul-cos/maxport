@extends('products.layout')

@section('step', '1')
@section('page_title', 'Product Identification')
@section('subtitle', 'Select a product category and type.')

@section('content')
<div class="card">
    <h2>Select Product Category</h2>

    @if($categories->isEmpty())
        <div class="warning">
            No products are currently available.
            Please contact the MAXPORT administrator.
        </div>
    @else
        <form
            action="{{ route('products.store') }}"
            method="POST"
            id="product-form"
        >
            @csrf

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
                                @checked($loop->first)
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
                Select Product Type
            </h3>

            @foreach($categories as $category)
                <div
                    class="product-list"
                    data-products="{{ $category->id }}"
                    @if(!$loop->first) style="display:none" @endif
                >
                    @foreach($category->products as $product)
                        <label class="product-option">
                            <input
                                type="radio"
                                name="product_id"
                                value="{{ $product->id }}"
                            >

                            <span style="flex:1">
                                <strong>
                                    {{ $product->name }}
                                </strong>

                                <span
                                    class="small-meta"
                                    style="display:block;margin-top:3px"
                                >
                                    {{ $product->description }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            @endforeach

            <div class="actions">
                <span></span>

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
                'input[name="product_id"]'
            ).forEach(input => {
                input.disabled = !active;

                if (!active) {
                    input.checked = false;
                }
            });

            if (active) {
                const first = group.querySelector(
                    'input[name="product_id"]'
                );

                if (
                    first &&
                    !group.querySelector(
                        'input[name="product_id"]:checked'
                    )
                ) {
                    first.checked = true;
                }
            }
        });

        btn.disabled = !form.querySelector(
            'input[name="product_id"]:checked'
        );
    }

    form.addEventListener('change', update);

    update();
})();
</script>
@endpush
@endsection

@props(['product'])

@if ($product->coverImage)
    <img src="{{ route('products.images.show', [$product, $product->coverImage]) }}" alt="" loading="lazy" {{ $attributes->merge(['class' => 'h-11 w-11 shrink-0 rounded-lg border border-line object-cover']) }}>
@else
    <span {{ $attributes->merge(['class' => 'flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-surface-sunken text-ink-subtle']) }}><x-icon name="box" /></span>
@endif

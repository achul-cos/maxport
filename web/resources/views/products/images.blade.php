@extends('products.layout')

@php
    $max = \App\Models\Product::MAX_IMAGES;
    $room = $max - $images->count();
@endphp

@section('step', '4')
@section('page_title', $product->isCompleted() ? 'Edit Product Images' : 'Add Product')
@section('subtitle', 'Add photos of your product.')

@section('content')
<div class="card">
    <h2>Product images</h2>
    <p class="sub">{{ $product->name }} &middot; {{ $images->count() }} of {{ $max }} images. The first image is the cover.</p>

    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        @foreach ($images as $image)
            <div class="relative overflow-hidden rounded-xl border border-line bg-surface-sunken">
                <img src="{{ route('products.images.show', [$product, $image]) }}" alt="Image {{ $loop->iteration }}" class="aspect-square w-full object-cover">
                @if ($loop->first) <span class="pill absolute left-2 top-2">Cover</span> @endif
                <form method="POST" action="{{ route('products.images.destroy', [$product, $image]) }}" class="absolute right-2 top-2"
                      onsubmit="return confirm('Remove this image?')">
                    @csrf @method('DELETE')
                    <button title="Remove image" aria-label="Remove image {{ $loop->iteration }}"
                            class="rounded-lg bg-white p-1.5 text-danger-600 shadow transition hover:bg-danger-100"><x-icon name="trash" class="h-4 w-4" /></button>
                </form>
            </div>
        @endforeach

        @if ($room > 0)
            {{-- Berkas langsung diunggah begitu dipilih atau dijatuhkan. --}}
            <form method="POST" action="{{ route('products.images.store', $product) }}" enctype="multipart/form-data"
                  @class(['relative', 'col-span-full' => $images->isEmpty()])
                  x-data="{
                      busy: false, error: '',
                      send(input) {
                          const files = [...input.files];
                          if (! files.length) return;
                          this.error = files.length > {{ $room }} ? 'You can add up to {{ $room }} more.'
                              : files.some(f => ! ['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) ? 'Use JPG, PNG, or WebP files.'
                              : files.some(f => f.size > {{ \App\Models\Product::MAX_IMAGE_KB * 1024 }}) ? 'Each image can be up to 10 MB.' : '';
                          if (this.error) { input.value = ''; return; }
                          this.busy = true;
                          setTimeout(() => this.$root.submit(), 50); // biarkan status Processing tampil dulu
                      },
                  }"
                  @pageshow.window="busy = false">
                @csrf
                <div @class(['flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-line-strong bg-surface p-4 text-center', 'aspect-square' => $images->isNotEmpty(), 'py-14' => $images->isEmpty()])>
                    <x-icon name="image" class="h-7 w-7 text-brand-600" />
                    <strong class="text-sm" x-text="busy ? 'Processing images…' : 'Add images'">Add images</strong>
                    <span class="small-meta" x-show="! error">Click or drop files here</span>
                    <span class="text-xs font-semibold text-danger-600" role="alert" x-show="error" x-text="error" x-cloak></span>
                </div>
                <input type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp" aria-label="Add images"
                       class="absolute inset-0 h-full w-full cursor-pointer opacity-0" :class="busy && 'pointer-events-none'" @change="send($el)">
            </form>
        @endif
    </div>

    <p class="hint">JPG, PNG, or WebP, up to 10 MB each. Images are resized to 1920 px and marked with the MAXPORT logo.</p>

    <div class="actions">
        @if ($product->isCompleted())
            <a class="btn btn-primary ml-auto" href="{{ route('products.show', $product) }}">Done</a>
        @else
            <a class="btn btn-secondary" href="{{ route('products.description', $product) }}">← Back</a>
            <form method="POST" action="{{ route('products.images.finish', $product) }}">
                @csrf @method('PUT')
                <button class="btn btn-primary" type="submit">{{ $images->isEmpty() ? 'Skip & Add Product' : 'Add Product' }}</button>
            </form>
        @endif
    </div>
</div>
@endsection

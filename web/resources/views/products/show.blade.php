@php
    [$statusLabel, $statusTone] = $product->statusBadge();
    $result = $product->classification_result ?? [];
    $types = \App\Services\Documents\DocumentDefinitions::all();
    $weight = fn ($value) => $value === null ? null : rtrim(rtrim(number_format($value, 3), '0'), '.').' kg';
    $size = $product->length_cm ? "{$product->length_cm} × {$product->width_cm} × {$product->height_cm} cm" : null;
    $details = [
        'Category' => $product->type?->category?->name,
        'Product type' => $product->type?->name,
        'Export quantity' => $product->quantity === null ? null : number_format($product->quantity).' '.$product->unit,
        'Unit price' => $product->priceLabel(),
        'Minimum order' => $product->moq === null ? null : number_format($product->moq).' '.$product->unit,
        'Net weight' => $weight($product->net_weight_kg),
        'Gross weight' => $weight($product->gross_weight_kg),
        'Packaging' => \App\Models\Product::PACKAGING[$product->packaging_type] ?? $product->packaging_type,
        'Package size' => $size,
    ];
@endphp

<x-app-layout>
    <x-slot:title>{{ $product->name }}</x-slot:title>

    <nav class="text-xs text-ink-subtle" aria-label="Breadcrumb">
        <a href="{{ route('products.index') }}" class="hover:text-brand-600">My Products</a>
        <span class="mx-1">&gt;</span>
        <span>{{ $product->name }}</span>
    </nav>

    <x-flash />

    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex min-w-0 items-center gap-4">
            <x-product-thumb :product="$product" class="!h-16 !w-16" />
            <div class="min-w-0">
                <h1 class="break-words text-2xl font-extrabold text-ink">{{ $product->name }}</h1>
                <div class="mt-1.5 flex flex-wrap gap-2">
                    <x-badge :tone="$statusTone">{{ $statusLabel }}</x-badge>
                </div>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            @if ($product->isCompleted())
                <a href="{{ route('documents.types', $product) }}" class="btn-primary">Prepare Documents</a>
            @else
                <a href="{{ $product->resumeUrl() }}" class="btn-primary">Continue Editing</a>
            @endif
        </div>
    </div>

    <div class="grid items-start gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-card title="Product Information">
                <x-slot:actions><a href="{{ route('products.information', $product) }}" class="font-semibold text-brand-600">Edit</a></x-slot:actions>
                <dl class="grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                    @foreach ($details as $label => $value)
                        <div>
                            <dt class="text-xs text-ink-subtle">{{ $label }}</dt>
                            <dd class="mt-0.5 font-semibold text-ink">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if ($specifications)
                    <h3 class="mt-6 border-t border-line pt-5 text-sm font-bold text-ink">Technical specifications</h3>
                    <dl class="mt-3 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                        @foreach ($specifications as $label => $value)
                            <div>
                                <dt class="text-xs text-ink-subtle">{{ $label }}</dt>
                                <dd class="mt-0.5 font-semibold text-ink">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-card>

            <x-card title="Images">
                <x-slot:actions><a href="{{ $product->readyForImages() ? route('products.images', $product) : $product->resumeUrl() }}" class="font-semibold text-brand-600">Edit</a></x-slot:actions>
                @if ($product->images->isNotEmpty())
                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                        @foreach ($product->images as $image)
                            <a href="{{ route('products.images.show', [$product, $image]) }}" target="_blank" class="block overflow-hidden rounded-lg border border-line">
                                <img src="{{ route('products.images.show', [$product, $image]) }}" alt="{{ $product->name }}, image {{ $loop->iteration }}" loading="lazy" class="aspect-square w-full object-cover transition hover:scale-105">
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-ink-muted">No images yet.</p>
                @endif
            </x-card>

            <x-card title="Description">
                <x-slot:actions><a href="{{ route('products.description', $product) }}" class="font-semibold text-brand-600">Edit</a></x-slot:actions>
                <p class="whitespace-pre-line text-sm leading-relaxed text-ink-muted">{{ $product->description ?: 'No description yet.' }}</p>
            </x-card>
        </div>

        <div class="space-y-6">
            <x-card title="HS Code">
                @if ($product->hs_code)
                    <p class="text-3xl font-extrabold tracking-tight text-brand-600">{{ $product->hsLabel() }}</p>
                    @if (! empty($result['code_description']))
                        <p class="mt-2 text-sm font-semibold text-ink">{{ $result['code_description'] }}</p>
                    @endif

                    @if ($product->hsVerified())
                        <p class="mt-3 text-sm text-ink-muted">This HS Code has been reviewed.</p>
                    @elseif ($result)
                        <p class="mt-3 rounded-lg bg-warning-50 px-3 py-2 text-sm text-warning-700">HS Code candidate based on your specifications. Verify it with customs before official use.</p>
                    @else
                        <p class="mt-3 rounded-lg bg-warning-50 px-3 py-2 text-sm text-warning-700">Entered manually, not checked by MAXPORT. Choose a product type to get an HS Code candidate.</p>
                        <a href="{{ route('products.type', $product) }}" class="mt-3 inline-block text-sm font-semibold text-brand-600">Choose product type</a>
                    @endif

                    @if (! empty($result['reference']['url']))
                        <a href="{{ $result['reference']['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block text-sm font-semibold text-brand-600">View classification reference</a>
                    @endif
                @elseif ($feedback)
                    <p class="text-sm font-bold text-ink">{{ $feedback['title'] }}</p>
                    @if ($feedback['fields'])
                        <p class="mt-2 text-sm text-ink-muted">Please review: {{ implode(', ', $feedback['fields']) }}</p>
                    @endif
                    <a href="{{ route('products.information', $product) }}" class="btn-secondary mt-4 w-full">Review Specifications</a>
                @else
                    <p class="text-sm text-ink-muted">Complete the product information to get an HS Code candidate.</p>
                    <a href="{{ $product->type ? route('products.information', $product) : route('products.type', $product) }}" class="btn-secondary mt-4 w-full">
                        {{ $product->type ? 'Complete Information' : 'Choose Product Type' }}
                    </a>
                @endif
            </x-card>

            @if ($product->isCompleted())
                <x-card title="Export Documents">
                    @forelse ($documents as $document)
                        <a href="{{ route('documents.show', $document->id) }}" class="flex items-center justify-between gap-3 border-b border-line py-2.5 text-sm first:pt-0 last:border-0 last:pb-0">
                            <span class="min-w-0">
                                <span class="block truncate font-semibold text-ink">{{ $types[$document->document_type]['label'] ?? $document->document_type }}</span>
                                <span class="block truncate text-xs text-ink-subtle">{{ $document->document_number ?: 'No number yet' }}</span>
                            </span>
                            <x-badge :tone="$document->status === 'generated' ? 'success' : 'neutral'">{{ ucfirst($document->status) }}</x-badge>
                        </a>
                    @empty
                        <p class="text-sm text-ink-muted">No documents yet. Buyer details and transaction terms are entered in each document.</p>
                    @endforelse
                </x-card>
            @endif

            @if ($documents->isEmpty())
                <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product? This cannot be undone.')">
                    @csrf @method('DELETE')
                    <button class="text-sm font-semibold text-danger-600 hover:underline">Delete product</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>

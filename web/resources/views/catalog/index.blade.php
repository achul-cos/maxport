<x-app-layout>
    <x-slot:title>Product Catalog</x-slot:title>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold text-ink">Product Catalog</h1>
        <form method="GET" class="flex gap-2">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search products" class="rounded-lg border-line text-sm">
            <button class="btn-primary">Search</button>
        </form>
    </div>

    @if ($listings->isEmpty())
        <x-card>
            <x-empty-state title="No products yet" description="Products published by exporters will appear here." />
        </x-card>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($listings as $listing)
                <a href="{{ route('catalog.show', $listing) }}" class="card overflow-hidden transition hover:shadow-lift">
                    @if ($listing->image_path)
                        <img src="{{ route('catalog.image', $listing) }}" alt="{{ $listing->name }}" class="h-40 w-full object-cover">
                    @else
                        <div class="flex h-40 items-center justify-center bg-surface-sunken text-ink-subtle"><x-icon name="box" class="h-8 w-8" /></div>
                    @endif
                    <div class="p-4">
                        <p class="truncate font-bold text-ink">{{ $listing->name }}</p>
                        <p class="text-sm text-ink-muted">{{ $listing->exporter->name }}</p>
                        <p class="mt-2 text-sm font-semibold text-brand-600">{{ $listing->price !== null ? 'USD '.number_format($listing->price, 2).' / '.$listing->unit : 'Price on request' }}</p>
                    </div>
                </a>
            @endforeach
        </div>
        {{ $listings->links() }}
    @endif
</x-app-layout>

<x-app-layout>
    <x-slot:title>{{ $listing->name }}</x-slot:title>

    <nav class="text-xs text-ink-subtle" aria-label="Breadcrumb">
        <a href="{{ route('catalog.index') }}" class="hover:text-brand-600">Catalog</a>
        <span class="mx-1">&gt;</span>
        <span>Product Detail</span>
    </nav>

    @if (session('status'))
        <p class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</p>
    @endif

    <div class="grid gap-8 md:grid-cols-2">
        <div class="flex aspect-[4/3] items-center justify-center overflow-hidden rounded-xl border border-line bg-surface-sunken text-ink-subtle">
            @if ($listing->image_path)
                <img src="{{ route('catalog.image', $listing) }}" alt="{{ $listing->name }}" class="h-full w-full object-contain">
            @else
                <x-icon name="box" class="h-12 w-12" />
            @endif
        </div>

        <div>
            <h1 class="text-3xl font-extrabold text-ink">{{ $listing->name }}</h1>
            <p class="mt-2 text-lg font-semibold text-ink-muted">
                {{ $listing->price !== null ? 'USD '.number_format($listing->price, 2).' / '.$listing->unit : 'Price on request' }}
            </p>
            @if ($listing->hs_code)
                <p class="mt-1 text-sm text-ink-subtle">HS Code: {{ $listing->hs_code }}</p>
            @endif
            @if ($listing->moq)
                <p class="mt-1 text-sm text-ink-subtle">Minimum order: {{ number_format($listing->moq) }} {{ $listing->unit }}</p>
            @endif

            <h2 class="mt-6 text-sm font-bold text-ink">Description</h2>
            <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-ink-muted">{{ $listing->description }}</p>

            <div class="mt-6 flex items-center gap-3 rounded-lg border border-line-strong bg-surface-sunken p-4">
                <x-user-avatar :user="$listing->exporter" />
                <div class="min-w-0">
                    <p class="truncate text-sm font-bold text-ink">{{ $listing->exporter->name }}</p>
                    @if ($listing->location)
                        <p class="truncate text-xs text-ink-subtle">{{ $listing->location }}</p>
                    @endif
                </div>
            </div>

            <div class="mt-4">
                @if (auth()->user()->isBuyer())
                    <form method="POST" action="{{ route('messages.about', $listing) }}">
                        @csrf
                        <button class="w-full rounded-lg bg-ink px-5 py-3 text-sm font-semibold text-white hover:bg-ink-navy">Contact Exporter</button>
                    </form>
                @elseif ((int) $listing->user_id === auth()->id())
                    <a href="{{ route('listings.edit', $listing) }}" class="btn-secondary w-full">Edit product</a>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

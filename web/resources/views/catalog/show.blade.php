<x-app-layout>
    <x-slot:title>{{ $listing->name }}</x-slot:title>

    <a href="{{ route('catalog.index') }}" class="text-sm font-semibold text-brand-600">&larr; Back to catalog</a>

    @if (session('status'))
        <p class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</p>
    @endif

    <x-card>
        @if ($listing->image_path)
            <img src="{{ route('catalog.image', $listing) }}" alt="{{ $listing->name }}" class="mb-6 max-h-96 w-full rounded-lg object-contain">
        @endif

        <h1 class="text-2xl font-extrabold text-ink">{{ $listing->name }}</h1>
        <p class="text-sm text-ink-muted">by {{ $listing->exporter->name }}</p>
        <p class="mt-3 text-lg font-bold text-brand-600">{{ $listing->price !== null ? 'USD '.number_format($listing->price, 2).' / '.$listing->unit : 'Price on request' }}</p>
        @if ($listing->moq)
            <p class="text-sm text-ink-muted">Minimum order: {{ number_format($listing->moq) }} {{ $listing->unit }}</p>
        @endif
        <p class="mt-4 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $listing->description }}</p>

        <div class="mt-6">
            @if (auth()->user()->isBuyer())
                <form method="POST" action="{{ route('messages.about', $listing) }}">
                    @csrf
                    <button class="btn-primary"><x-icon name="mail" class="h-4 w-4" /> Message exporter</button>
                </form>
            @elseif ((int) $listing->user_id === auth()->id())
                <a href="{{ route('listings.edit', $listing) }}" class="btn-primary">Edit product</a>
            @endif
        </div>
    </x-card>
</x-app-layout>

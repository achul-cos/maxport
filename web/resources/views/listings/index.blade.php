<x-app-layout>
    <x-slot:title>My Products</x-slot:title>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold text-ink">My Products</h1>
        <a href="{{ route('listings.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> Upload product</a>
    </div>

    @if (session('status'))
        <p class="rounded-lg bg-success-50 px-4 py-3 text-sm text-success-700">{{ session('status') }}</p>
    @endif

    <x-card padding="p-0">
        @forelse ($listings as $listing)
            <div class="flex items-center justify-between gap-4 border-b border-line px-6 py-4 last:border-0">
                <a href="{{ route('catalog.show', $listing) }}" class="min-w-0 truncate font-semibold text-ink">{{ $listing->name }}</a>
                <div class="flex shrink-0 gap-4 text-sm font-semibold">
                    <a href="{{ route('listings.edit', $listing) }}" class="text-brand-600">Edit</a>
                    <form method="POST" action="{{ route('listings.destroy', $listing) }}" onsubmit="return confirm('Delete this product?')">
                        @csrf @method('DELETE')
                        <button class="text-danger-600">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <x-empty-state title="No products yet" description="Upload a product so buyers can find it and message you." />
        @endforelse
    </x-card>
    {{ $listings->links() }}
</x-app-layout>

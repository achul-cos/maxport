<x-app-layout>
    <x-slot:title>My Products</x-slot:title>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-ink">My Products</h1>
            <p class="mt-1 text-sm text-ink-muted">Every product you export, with its HS Code, quantity, and status.</p>
        </div>
        <a href="{{ route('products.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New Product</a>
    </div>

    <x-flash />

    <x-card padding="p-0">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-6 py-3">
            <nav class="flex flex-wrap gap-1" aria-label="Filter products">
                @foreach (['all' => 'All', 'draft' => 'Drafts', 'review' => 'HS review needed'] as $key => $label)
                    <a href="{{ route('products.index', array_filter(['status' => $key === 'all' ? null : $key, 'q' => $search])) }}"
                       @class(['rounded-lg px-3 py-1.5 text-sm font-semibold transition', 'bg-brand-50 text-brand-700' => $filter === $key, 'text-ink-muted hover:bg-surface-sunken' => $filter !== $key])
                       @if ($filter === $key) aria-current="page" @endif>
                        {{ $label }} <span class="font-normal">{{ $counts[$key] }}</span>
                    </a>
                @endforeach
            </nav>

            <form method="GET" class="flex gap-2" role="search">
                @if ($filter !== 'all') <input type="hidden" name="status" value="{{ $filter }}"> @endif
                <input type="search" name="q" value="{{ $search }}" placeholder="Name or HS Code" aria-label="Search my products" class="rounded-lg border-line text-sm">
                <button class="btn-secondary !py-2">Search</button>
            </form>
        </div>

        @if ($products->isNotEmpty())
            @include('products._table', ['products' => $products, 'actions' => true])
        @elseif ($counts['all'] === 0)
            <x-empty-state title="No products yet" description="Add your first product to get an HS Code candidate and prepare export documents.">
                <x-slot:action><a href="{{ route('products.create') }}" class="btn-primary">New Product</a></x-slot:action>
            </x-empty-state>
        @else
            <x-empty-state icon="search" title="No matching products" description="Try another filter or search term.">
                <x-slot:action><a href="{{ route('products.index') }}" class="btn-secondary">Show all products</a></x-slot:action>
            </x-empty-state>
        @endif
    </x-card>

    {{ $products->links() }}
</x-app-layout>

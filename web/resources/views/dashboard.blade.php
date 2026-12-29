<x-app-layout>
    <x-slot:title>Dashboard</x-slot:title>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold tracking-tight text-ink">Welcome back, {{ Str::before(Auth::user()->name, ' ') }}</h1>
            <p class="mt-1 text-sm text-ink-muted">An overview of your products and export documents.</p>
        </div>
        <a href="{{ route('products.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New Product</a>
    </div>

    <div class="card grid grid-cols-1 divide-y divide-line sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        <x-stat icon="box" label="Products" :value="$stats['total']" />
        <x-stat icon="shield-check" label="With HS Code" :value="$stats['classified']" />
        <x-stat icon="file-check" label="Documents" :value="$stats['documents']" />
    </div>

    @if (! $profileComplete || $drafts->isNotEmpty() || $reviews->isNotEmpty())
        <x-card title="Needs Your Attention" padding="p-0">
            <ul class="divide-y divide-line text-sm">
                @unless ($profileComplete)
                    <li class="flex items-center justify-between gap-4 px-6 py-3">
                        <span><strong class="text-ink">Business profile</strong> <span class="text-ink-muted">is incomplete. It fills in the exporter section of your documents.</span></span>
                        <a href="{{ route('business.edit') }}" class="shrink-0 font-semibold text-brand-600">Complete</a>
                    </li>
                @endunless
                @foreach ($reviews as $product)
                    <li class="flex items-center justify-between gap-4 px-6 py-3">
                        <span class="min-w-0 break-words"><strong class="text-ink">{{ $product->name }}</strong> <span class="text-ink-muted">has no HS Code candidate yet.</span></span>
                        <a href="{{ route('products.show', $product) }}" class="shrink-0 font-semibold text-brand-600">Review</a>
                    </li>
                @endforeach
                @foreach ($drafts as $product)
                    <li class="flex items-center justify-between gap-4 px-6 py-3">
                        <span class="min-w-0 break-words"><strong class="text-ink">{{ $product->name }}</strong> <span class="text-ink-muted">is still a draft.</span></span>
                        <a href="{{ $product->resumeUrl() }}" class="shrink-0 font-semibold text-brand-600">Continue</a>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    <x-card title="Recent Products" padding="p-0">
        <x-slot:actions><a href="{{ route('products.index') }}" class="font-semibold text-brand-600">View all</a></x-slot:actions>

        @if ($recentProducts->isEmpty())
            <x-empty-state title="No products yet" description="Add your first product to get an HS Code candidate and prepare export documents.">
                <x-slot:action><a href="{{ route('products.create') }}" class="btn-primary">New Product</a></x-slot:action>
            </x-empty-state>
        @else
            @include('products._table', ['products' => $recentProducts])
        @endif
    </x-card>

    @if ($stats['total'] > 0)
        <div class="grid items-start gap-6 lg:grid-cols-2">
            <x-card title="Products by Category">
                <ul class="space-y-4 text-sm">
                    @foreach ($categories as $name => $count)
                        <li>
                            <div class="flex justify-between gap-3"><span class="text-ink">{{ $name }}</span><span class="font-semibold text-ink">{{ $count }}</span></div>
                            <div class="mt-1.5 h-2 rounded-full bg-surface-sunken"><div class="h-2 rounded-full bg-brand-600" style="width: {{ round($count / $stats['total'] * 100) }}%"></div></div>
                        </li>
                    @endforeach
                </ul>
            </x-card>

            <x-card title="Recent Documents">
                <x-slot:actions><a href="{{ route('documents.index') }}" class="font-semibold text-brand-600">View all</a></x-slot:actions>
                @forelse ($documents as $document)
                    <a href="{{ route('documents.show', $document->id) }}" class="flex items-center justify-between gap-3 border-b border-line py-2.5 text-sm first:pt-0 last:border-0 last:pb-0">
                        <span class="min-w-0">
                            <span class="block truncate font-semibold text-ink">{{ $documentTypes[$document->document_type]['label'] ?? $document->document_type }}</span>
                            <span class="block truncate text-xs text-ink-subtle">{{ $document->product->name }}</span>
                        </span>
                        <x-badge :tone="$document->status === 'generated' ? 'success' : 'neutral'">{{ ucfirst($document->status) }}</x-badge>
                    </a>
                @empty
                    <p class="text-sm text-ink-muted">No documents yet. Open a product to prepare its export documents.</p>
                @endforelse
            </x-card>
        </div>
    @endif
</x-app-layout>

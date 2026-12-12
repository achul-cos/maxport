<x-app-layout>
    <x-slot:title>Document Screening</x-slot:title>

    <section class="space-y-6">
        <x-card padding="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h1 class="text-xl font-extrabold tracking-tight text-ink sm:text-2xl">
                        Document Screening Center
                    </h1>

                    <p class="mt-1 text-sm text-ink-muted">
                        Check your export documents before proceeding with your export preparation.
                    </p>
                </div>

                <div class="hidden items-center gap-2 text-ink-muted sm:flex" aria-hidden="true">
                    <span class="grid h-7 w-7 place-items-center rounded-full border border-line">
                        <x-icon name="clock-list" class="h-4 w-4" />
                    </span>

                    <span class="grid h-7 w-7 place-items-center rounded-full border border-line">
                        <x-icon name="settings" class="h-4 w-4" />
                    </span>
                </div>
            </div>
        </x-card>

        <x-card padding="p-5 sm:p-6">
            <div class="grid gap-6 md:grid-cols-2">
                <div>
                    <p class="text-xs font-bold uppercase tracking-label text-ink-muted">
                        Selected product
                    </p>

                    <h2 class="mt-1 text-lg font-extrabold text-ink">
                        {{ $selectedProduct['name'] }}
                    </h2>

                    <p class="mt-1 text-sm text-ink-muted">
                        {{ $selectedProduct['description'] }}
                    </p>

                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-brand-50 px-3 py-1 text-xs font-bold text-brand-700">
                            {{ $selectedProduct['hsCode'] }}
                        </span>

                        <span class="rounded-full bg-warning-50 px-3 py-1 text-xs font-bold text-warning-700">
                            {{ $selectedProduct['verification'] }}
                        </span>
                    </div>
                </div>

                <div class="grid gap-5 text-sm sm:grid-cols-2 md:border-l md:border-line md:ps-6">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-label text-ink-muted">
                            Exporter
                        </p>

                        <p class="mt-2 font-semibold text-ink">
                            {{ $selectedProduct['exporter'] }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-label text-ink-muted">
                            Buyer
                        </p>

                        <p class="mt-2 font-semibold text-ink">
                            {{ $selectedProduct['buyer'] }}
                        </p>
                    </div>
                </div>
            </div>
        </x-card>

        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <x-card padding="p-5">
                <p class="text-sm font-semibold text-ink-muted">Documents Submitted</p>
                <p class="mt-3 text-2xl font-extrabold text-ink">{{ $stats['submitted'] }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm font-semibold text-ink-muted">Successfully Read</p>
                <p class="mt-3 text-2xl font-extrabold text-ink">{{ $stats['successful'] }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm font-semibold text-ink-muted">Need Attention</p>
                <p class="mt-3 text-2xl font-extrabold text-ink">{{ $stats['attention'] }}</p>
            </x-card>

            <x-card padding="p-5">
                <p class="text-sm font-semibold text-ink-muted">Screening Status</p>
                <p class="mt-3 text-2xl font-extrabold text-ink">{{ $stats['status'] }}</p>
            </x-card>
        </div>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1.35fr)_minmax(280px,.65fr)]">
            <x-card title="Screening workflow" padding="p-5 sm:p-6">
                <ol class="space-y-4">
                    @foreach ($workflow as $item)
                        <li class="flex items-start gap-4">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-brand-50 text-xs font-extrabold text-brand-700">
                                Step {{ $item['step'] }}
                            </span>

                            <div class="min-w-0 pt-0.5">
                                <p class="font-bold text-ink">
                                    {{ $item['step'] }}. {{ $item['title'] }}
                                </p>

                                <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                    {{ $item['description'] }}
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </x-card>

            <x-card title="Before you start" padding="p-5 sm:p-6">
                <div class="flex h-full flex-col">
                    <div>
                        <p class="font-bold text-ink">Screening assistance only</p>

                        <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                            Results help identify completeness and consistency issues.
                            They are not official approval or a compliance guarantee.
                        </p>
                    </div>

                    <a
                        href="{{ route('products.create') }}"
                        class="btn-primary mt-8 w-full"
                    >
                        Start New Screening
                    </a>
                </div>
            </x-card>
        </div>
    </section>
</x-app-layout>
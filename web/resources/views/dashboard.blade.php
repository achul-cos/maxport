<x-app-layout>
    <x-slot:title>Dashboard</x-slot:title>

    <x-card padding="px-8 py-10">
        <p class="text-xs font-bold uppercase tracking-label text-brand-600">
            Maximize Your Export, Minimize The Risk
        </p>

        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-ink sm:text-4xl">
            Welcome back, {{ Str::before(Auth::user()->name, ' ') }}
        </h1>

        <p class="mt-3 max-w-xl text-base leading-relaxed text-ink-muted">
            Start identifying your export products, enter their technical specifications,
            and receive HS Code candidates before preparing your export documents.
        </p>

        <div class="mt-7 flex flex-wrap gap-3">
            <a
                href="{{ route('products.create') }}"
                class="btn-primary"
            >
                Start Product Identification
            </a>

            <span
                class="btn-secondary cursor-not-allowed opacity-60"
                aria-disabled="true"
            >
                Export Documents (Coming Soon)
            </span>
        </div>
    </x-card>

    <div class="card grid grid-cols-1 divide-y divide-line sm:grid-cols-3 sm:divide-x sm:divide-y-0">
        <x-stat
            icon="truck"
            label="Total Classifications"
            :value="$stats['total']"
        />

        <x-stat
            icon="clock-list"
            label="Drafts"
            :value="$stats['pending']"
        />

        <x-stat
            icon="file-check"
            label="HS Code Candidates"
            :value="$stats['approved']"
        />
    </div>

    <x-card title="Recent Classification Activity" padding="p-0">
        <x-slot:actions>
            <a
                href="{{ route('history.index') }}"
                class="text-brand-600 hover:text-brand-700"
            >
                View All
            </a>
        </x-slot:actions>

        @if($activities->isEmpty())
            <x-empty-state
                icon="box"
                title="No Product Classifications Yet"
                description="Start your first product classification. Your progress and results will be saved in Classification History."
            >
                <x-slot:action>
                    <a
                        href="{{ route('products.create') }}"
                        class="btn-primary"
                    >
                        Start Product Identification
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-line text-left text-xs font-bold uppercase tracking-label text-ink-muted">
                            <th scope="col" class="px-6 py-3">
                                Product
                            </th>

                            <th scope="col" class="px-6 py-3">
                                Category
                            </th>

                            <th scope="col" class="px-6 py-3">
                                Updated
                            </th>

                            <th scope="col" class="px-6 py-3">
                                Status
                            </th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-line">
                        @foreach($activities as $activity)
                            <tr
                                class="cursor-pointer transition hover:bg-surface"
                                onclick="window.location='{{ $activity['url'] }}'"
                            >
                                <td class="px-6 py-4 font-medium text-ink">
                                    {{ $activity['name'] }}
                                </td>

                                <td class="px-6 py-4 text-ink-muted">
                                    {{ $activity['category'] }}
                                </td>

                                <td class="px-6 py-4 text-ink-muted">
                                    {{ $activity['date'] }}
                                </td>

                                <td class="px-6 py-4">
                                    <x-badge :tone="$activity['tone']">
                                        {{ $activity['status'] }}
                                    </x-badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-card>
</x-app-layout>

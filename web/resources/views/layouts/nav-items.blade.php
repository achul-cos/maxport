{{-- Isi menu untuk sidebar desktop dan menu mobile. Sumber: config/maxport.php. --}}
@php $unread = Auth::user()->unreadMessagesCount(); @endphp

@foreach (config('maxport.nav') as $group)
    @php $items = array_filter($group['items'], fn ($item) => in_array(Auth::user()->role, $item['roles'] ?? ['exporter'], true)); @endphp

    @if ($items)
        <div class="mb-2 space-y-0.5">
            @if ($group['heading'])
                <p class="px-4 text-[11px] font-bold uppercase tracking-label text-ink-subtle">{{ $group['heading'] }}</p>
            @endif

            @foreach ($items as $item)
                <x-side-link
                    :href="$item['route'] ? route($item['route']) : '#'"
                    :active="request()->routeIs($item['pattern'])"
                    :disabled="! $item['route']"
                    :icon="$item['icon']">
                    {{ $item['label'] }}
                    @if ($item['route'] === 'messages.index')
                        <span data-unread-badge @class(['ms-1 rounded-full bg-brand-600 px-2 text-xs font-bold text-white', 'hidden' => ! $unread])>{{ $unread }}</span>
                    @endif
                </x-side-link>
            @endforeach
        </div>
    @endif
@endforeach

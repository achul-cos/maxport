<x-app-layout>
    <x-slot:title>Messages</x-slot:title>
    <x-slot:flush>true</x-slot:flush>

    {{-- Tinggi = layar dikurangi header (4rem + garis 1px). --}}
    <div class="flex h-[calc(100dvh-4rem-1px)] min-h-[28rem] overflow-hidden bg-surface-raised"
         x-data="conversationList({ items: {{ Js::from($items) }}, activeId: {{ $conversation?->id ?? 'null' }}, listUrl: '{{ route('messages.index') }}' })"
         @conversation-activity.window="onActivity($event.detail)">

        {{-- 1. Daftar percakapan, diurutkan dari pesan terbaru --}}
        <aside class="{{ $conversation ? 'hidden md:flex' : 'flex' }} w-full shrink-0 flex-col border-e border-line md:w-80">
            <div class="flex items-center justify-between gap-2 px-4 pt-4">
                <h1 class="text-lg font-extrabold text-ink">Messages</h1>
                @if (auth()->user()->isBuyer())
                    <a href="{{ route('messages.create') }}" class="rounded-lg border border-line-strong px-2.5 py-1 text-xs font-semibold hover:bg-surface-sunken">+ New</a>
                @endif
            </div>
            <div class="p-4">
                <input type="search" x-model="query" placeholder="Search conversation..." aria-label="Search conversation"
                       class="w-full rounded-lg border-line text-sm">
            </div>

            <div class="flex-1 overflow-y-auto">
                <template x-for="item in filtered" :key="item.id">
                    <a :href="item.url" class="flex items-start gap-3 px-4 py-3"
                       :class="item.id === activeId ? 'bg-gray-200' : 'hover:bg-surface-sunken'">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gray-300 text-sm font-bold text-ink-muted" x-text="item.initials"></span>
                        <span class="min-w-0 flex-1">
                            <span class="flex items-baseline justify-between gap-2">
                                <span class="truncate text-sm font-bold text-ink" x-text="item.name"></span>
                                <span class="shrink-0 text-[11px] text-ink-subtle" x-text="$shortTime(item.time)"></span>
                            </span>
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate text-xs text-ink-subtle" x-text="item.preview || item.product || 'No messages yet'"></span>
                                <span x-show="item.unread > 0" x-cloak class="shrink-0 rounded-full bg-brand-600 px-1.5 text-[10px] font-bold text-white" x-text="item.unread"></span>
                            </span>
                        </span>
                    </a>
                </template>

                <p x-show="! filtered.length" x-cloak class="px-4 py-8 text-center text-sm text-ink-subtle"
                   x-text="query ? 'No conversation found.' : '{{ auth()->user()->isBuyer() ? 'Tap + New to message an exporter.' : 'Messages from buyers will appear here.' }}'"></p>
            </div>
        </aside>

        {{-- Panel percakapan --}}
        <section class="{{ $conversation ? 'flex' : 'hidden md:flex' }} min-w-0 flex-1 flex-col">
            @if ($conversation)
                @include('messages._chat')
            @else
                <div class="m-auto text-center text-sm text-ink-subtle">
                    <x-icon name="mail" class="mx-auto h-8 w-8" />
                    <p class="mt-2">Select a conversation to start chatting.</p>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>

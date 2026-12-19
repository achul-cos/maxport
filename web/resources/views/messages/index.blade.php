<x-app-layout>
    <x-slot:title>Messages</x-slot:title>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-2xl font-extrabold text-ink">Messages</h1>
        @if (auth()->user()->isBuyer())
            <a href="{{ route('messages.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> New conversation</a>
        @endif
    </div>

    <div data-inbox>
        <x-card padding="p-0">
            @forelse ($conversations as $conversation)
                <a href="{{ route('messages.show', $conversation) }}" class="flex items-center gap-4 border-b border-line px-6 py-4 last:border-0 hover:bg-surface-sunken">
                    <x-user-avatar :user="$conversation->partnerOf(auth()->user())" />
                    <span class="min-w-0 flex-1">
                        <span class="block truncate font-bold text-ink">{{ $conversation->partnerOf(auth()->user())->name }}</span>
                        <span class="block truncate text-xs text-brand-600">{{ $conversation->listing?->name ?? 'General conversation' }}</span>
                        <span class="block truncate text-sm text-ink-muted">{{ $conversation->messages->first()?->body ?? 'No messages yet' }}</span>
                    </span>
                    @if ($conversation->unread_count)
                        <span class="rounded-full bg-brand-600 px-2 text-xs font-bold text-white">{{ $conversation->unread_count }}</span>
                    @endif
                </a>
            @empty
                <x-empty-state icon="mail" title="No conversations yet"
                    :description="auth()->user()->isBuyer() ? 'Open a product in the catalog or start a new conversation.' : 'Messages from buyers will appear here.'" />
            @endforelse
        </x-card>
    </div>
    {{ $conversations->links() }}
</x-app-layout>

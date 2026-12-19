<x-app-layout>
    <x-slot:title>Chat with {{ $partner->name }}</x-slot:title>

    <a href="{{ route('messages.index') }}" class="text-sm font-semibold text-brand-600">&larr; Back to messages</a>

    <section class="card flex h-[70vh] flex-col" data-conversation="{{ $conversation->id }}"
             x-data="chatRoom({{ Js::from([
                 'conversationId' => $conversation->id,
                 'messages' => $messages,
                 'sendUrl' => route('messages.send', $conversation),
                 'updatesUrl' => route('messages.updates', $conversation),
             ]) }})">
        <header class="flex items-center gap-3 border-b border-line px-5 py-3">
            <x-user-avatar :user="$partner" />
            <div class="min-w-0">
                <p class="truncate font-bold text-ink">{{ $partner->name }}</p>
                @if ($conversation->listing)
                    <a href="{{ route('catalog.show', $conversation->listing) }}" class="block truncate text-xs text-brand-600">{{ $conversation->listing->name }}</a>
                @endif
            </div>
            <span class="ms-auto text-xs text-ink-subtle" x-text="online ? 'Live' : 'Connecting…'"></span>
        </header>

        <div class="flex-1 space-y-3 overflow-y-auto p-5" x-ref="list" aria-live="polite">
            <p x-show="! messages.length" class="text-center text-sm text-ink-subtle">No messages yet. Say hello.</p>
            <template x-for="message in messages" :key="message.id">
                <div class="flex" :class="message.sender_id === userId ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[80%] rounded-2xl px-4 py-2 text-sm"
                         :class="message.sender_id === userId ? 'bg-brand-600 text-white' : 'bg-surface-sunken text-ink'">
                        <p class="whitespace-pre-wrap break-words" x-text="message.body"></p>
                        <p class="mt-1 text-[10px] opacity-70" x-text="time(message.created_at)"></p>
                    </div>
                </div>
            </template>
        </div>

        <p x-show="error" x-cloak x-text="error" class="px-5 text-sm text-danger-600"></p>
        <form class="flex gap-2 border-t border-line p-3" @submit.prevent="send">
            <textarea x-model="body" rows="1" maxlength="2000" required placeholder="Type a message" aria-label="Message"
                      class="flex-1 resize-none rounded-lg border-line text-sm"
                      @keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); send(); }"></textarea>
            <button class="btn-primary" :disabled="sending">Send</button>
        </form>
    </section>
</x-app-layout>

@php
    $product = $conversation->product;
    $ownsProduct = $product && (int) $product->user_id === auth()->id();
@endphp

<div class="flex min-h-0 flex-1 flex-col" data-conversation="{{ $conversation->id }}"
     x-data="chatRoom({{ Js::from([
         'conversationId' => $conversation->id,
         'messages' => $messages,
         'sendUrl' => route('messages.send', $conversation),
         'updatesUrl' => route('messages.updates', $conversation),
     ]) }})">

    <header class="flex items-center gap-3 border-b border-line px-5 py-3">
        <a href="{{ route('messages.index') }}" class="text-ink-muted md:hidden" aria-label="Back to conversations"><x-icon name="arrow-left" class="h-5 w-5" /></a>
        <x-user-avatar :user="$partner" />
        <p class="min-w-0 flex-1 truncate font-bold text-ink">{{ $partner->name }}</p>
        <span class="text-xs text-ink-subtle" x-text="online ? 'Live' : 'Connecting…'"></span>
    </header>

    {{-- 2. Informasi produk sebagai konteks percakapan --}}
    @if ($product)
        <div class="border-b border-line bg-surface-sunken px-5 py-3">
            <div class="flex items-center gap-3 rounded-lg border border-line bg-white p-3">
                @if ($ownsProduct && $product->coverImage)
                    <img src="{{ route('products.images.show', [$product, $product->coverImage]) }}" alt="" class="h-12 w-12 shrink-0 rounded object-cover">
                @else
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded bg-surface-sunken text-ink-subtle"><x-icon name="box" class="h-5 w-5" /></span>
                @endif
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-ink">{{ $product->name }}</p>
                    <p class="truncate text-xs text-ink-subtle">
                        {{ $product->priceLabel() }}
                        @if ($product->hs_code) &middot; HS {{ $product->hsLabel() }} @endif
                    </p>
                </div>
                @if ($ownsProduct)
                    <a href="{{ route('products.show', $product) }}" class="shrink-0 rounded-lg border border-line-strong px-3 py-1.5 text-xs font-semibold hover:bg-surface-sunken">View Product</a>
                @endif
            </div>
        </div>
    @endif

    {{-- 3. Riwayat pesan, diperbarui secara real-time --}}
    <div class="flex-1 space-y-3 overflow-y-auto p-5" x-ref="list" aria-live="polite">
        <p x-show="! messages.length" class="text-center text-sm text-ink-subtle">No messages yet. Say hello.</p>
        <template x-for="(message, index) in messages" :key="message.id">
            <div>
                <p x-show="dayLabel(index)" x-text="dayLabel(index)" class="mb-3 text-center text-xs text-ink-subtle"></p>
                <div class="flex" :class="message.sender_id === userId ? 'justify-end' : 'justify-start'">
                    <div class="max-w-[80%] rounded-xl px-4 py-2 text-sm text-ink"
                         :class="message.sender_id === userId ? 'bg-gray-300' : 'border border-line-strong bg-white'">
                        <p class="whitespace-pre-wrap break-words" x-text="message.body"></p>
                        <p class="mt-1 text-end text-[10px] text-ink-subtle" x-text="time(message.created_at)"></p>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <p x-show="error" x-cloak x-text="error" class="px-5 pb-2 text-sm text-danger-600"></p>

    {{-- 4. Kolom penulisan dan pengiriman pesan --}}
    <form class="flex gap-2 border-t border-line p-3" @submit.prevent="send">
        <textarea x-model="body" rows="1" maxlength="2000" required placeholder="Type a message..." aria-label="Message"
                  class="flex-1 resize-none rounded-lg border-line text-sm"
                  @keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); send(); }"></textarea>
        <button class="rounded-lg bg-ink px-6 text-sm font-semibold text-white hover:bg-ink-navy disabled:opacity-60" :disabled="sending">Send</button>
    </form>
</div>

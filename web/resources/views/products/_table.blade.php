{{-- Tabel produk untuk dashboard dan daftar produk; `actions` menampilkan kolom aksi. --}}
<div class="overflow-x-auto">
    <table class="w-full min-w-[640px] text-sm">
        <thead>
            <tr class="border-b border-line text-left text-xs font-bold uppercase tracking-label text-ink-muted">
                <th scope="col" class="px-6 py-3">Product</th>
                <th scope="col" class="px-4 py-3">HS Code</th>
                <th scope="col" class="px-4 py-3 text-right">Quantity</th>
                <th scope="col" class="px-6 py-3">Status</th>
                @if ($actions ?? false) <th scope="col" class="px-6 py-3 text-right">Actions</th> @endif
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($products as $product)
                @php [$label, $tone] = $product->statusBadge(); @endphp
                <tr class="transition hover:bg-surface">
                    <td class="px-6 py-3">
                        <a href="{{ $product->isCompleted() ? route('products.show', $product) : $product->resumeUrl() }}" class="flex items-center gap-3">
                            <x-product-thumb :product="$product" />
                            <span class="min-w-0">
                                <span class="block max-w-xs truncate font-semibold text-ink">{{ $product->name }}</span>
                                <span class="block text-xs text-ink-subtle">{{ $product->type?->category?->name ?? 'Uncategorized' }} &middot; Updated {{ $product->updated_at->format('d M Y') }}</span>
                            </span>
                        </a>
                    </td>
                    <td class="whitespace-nowrap px-4 py-3 text-ink-muted">{{ $product->hsLabel() ?? '—' }}</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right text-ink">
                        {{ $product->quantity === null ? '—' : number_format($product->quantity).' '.$product->unit }}
                    </td>
                    <td class="whitespace-nowrap px-6 py-3"><x-badge :tone="$tone">{{ $label }}</x-badge></td>
                    @if ($actions ?? false)
                        <td class="px-6 py-3">
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('products.show', $product) }}" title="View details" aria-label="View details of {{ $product->name }}"
                                   class="rounded-lg p-2 text-ink-muted transition hover:bg-brand-50 hover:text-brand-600"><x-icon name="eye" /></a>
                                @if ($product->documents_exists)
                                    <span title="This product has export documents and cannot be deleted" class="cursor-not-allowed p-2 text-ink-subtle opacity-40"><x-icon name="trash" /></span>
                                @else
                                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product? This cannot be undone.')">
                                        @csrf @method('DELETE')
                                        <button title="Delete product" aria-label="Delete {{ $product->name }}"
                                                class="block rounded-lg p-2 text-ink-muted transition hover:bg-danger-100 hover:text-danger-600"><x-icon name="trash" /></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    @endif
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

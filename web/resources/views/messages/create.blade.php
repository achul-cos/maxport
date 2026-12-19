<x-app-layout>
    <x-slot:title>New conversation</x-slot:title>

    <a href="{{ route('messages.index') }}" class="text-sm font-semibold text-brand-600">&larr; Back to messages</a>

    <x-card title="Choose an exporter" padding="p-0">
        @forelse ($exporters as $exporter)
            <form method="POST" action="{{ route('messages.with', $exporter) }}" class="flex items-center gap-4 border-b border-line px-6 py-4 last:border-0">
                @csrf
                <x-user-avatar :user="$exporter" />
                <span class="flex-1 font-semibold text-ink">{{ $exporter->name }}</span>
                <button class="btn-primary">Message</button>
            </form>
        @empty
            <x-empty-state icon="user" title="No exporters yet" />
        @endforelse
    </x-card>
    {{ $exporters->links() }}
</x-app-layout>

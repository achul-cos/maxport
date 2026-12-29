{{-- Document status chip. $doc : ExportDocument --}}
<span class="chip {{ $doc->status === 'generated' ? 'chip-ok' : ($doc->status === 'failed' ? 'chip-warn' : 'chip-info') }}">{{ \App\Services\Documents\DocumentDefinitions::STATUSES[$doc->status] ?? ucfirst((string) $doc->status) }}</span>

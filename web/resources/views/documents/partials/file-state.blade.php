{{-- File state chip. $doc : ExportDocument, $state : row state (see document-actions) --}}
@switch($state['file'])
    @case('available')
        <span class="chip chip-ok">DOCX available</span>
        @break
    @case('missing')
        <span class="chip chip-warn" title="The record is kept. Open the preview and generate the DOCX again.">File missing</span>
        @break
    @case('unreadable')
        <span class="chip chip-warn" title="The storage could not be checked right now.">File cannot be checked</span>
        @break
    @case('outdated')
        <span class="chip chip-muted" title="An older DOCX exists, but the data changed or generation failed.">Needs new DOCX</span>
        @break
    @default
        <span class="chip chip-muted">No DOCX yet</span>
@endswitch

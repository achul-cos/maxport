{{--
    Row actions shared by the Document Center (recent documents) and Document History.
    $doc   : App\Models\ExportDocument
    $state : ['file' => available|missing|unreadable|outdated|none, 'readable' => bool, 'preview' => bool, 'editable' => bool, 'download' => bool]
    Only actions that really work are shown.
--}}
<div class="doc-actions" style="display:flex;flex-wrap:wrap;gap:6px 12px;align-items:center">
    @if($state['preview'])
        <a href="{{ route('documents.show', $doc->id) }}">Preview</a>
    @endif

    @if($state['download'])
        <a href="{{ route('documents.download', $doc->id) }}">Download DOCX</a>
    @endif

    @if($state['editable'])
        <a href="{{ route('documents.edit', $doc->id) }}">{{ $doc->status === 'generated' ? 'Edit' : 'Continue editing' }}</a>
    @endif

    @unless($state['readable'])
        <span class="small-meta">Document data cannot be read. The record is kept.</span>
    @endunless
</div>

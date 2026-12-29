@extends('documents.layout')

@section('page_title', $title)
@section('subtitle', 'Review the auto-filled data, complete the remaining fields, then preview or generate the DOCX.')
@section('step', '2')

@section('content')
<form method="post" action="{{ $action }}" id="doc-form" data-type="{{ $type }}" novalidate>
    @csrf
    @if($method !== 'POST') @method($method) @endif

    <div class="doc-grid">
        <div class="card" style="margin:0">
            <h2>{{ $definition['label'] }} - {{ $productName }}</h2>

            @if(! empty($definition['notice']))
                <div class="warning" role="note">{{ $definition['notice'] }}</div>
            @endif

            @if($hsUnverified)
                <div class="warning">
                    The HS Code is a <strong>candidate that has not been verified</strong>.
                    Please confirm it with an official source before using this document.
                </div>
            @endif

            @foreach($sections as $section)
                <h3 class="section-title">{{ $section['title'] }}</h3>

                <div class="fields">
                    @foreach($section['fields'] as $key => $field)
                        @php
                            $value = old($key, $values[$key] ?? '');
                            $isAuto = in_array($key, $autofilled, true);
                        @endphp

                        <div class="field {{ ($field['full'] ?? false) ? 'field-full' : '' }}">
                            <label for="{{ $key }}">
                                {{ $field['label'] }}
                                @if($field['required']) <span class="required">*</span> @endif
                                @if($isAuto)
                                    <span class="src-badge src-auto">Auto-filled</span>
                                @else
                                    <span class="src-badge src-manual">Manual entry</span>
                                @endif
                                @if($key === 'hs_code' && $hsUnverified)
                                    <span class="src-badge src-verify">Needs verification</span>
                                @endif
                            </label>

                            @if($field['input'] === 'textarea')
                                <textarea id="{{ $key }}" name="{{ $key }}" rows="3" data-required="{{ $field['required'] ? 1 : 0 }}">{{ $value }}</textarea>
                            @elseif($field['input'] === 'select')
                                <select id="{{ $key }}" name="{{ $key }}" data-required="{{ $field['required'] ? 1 : 0 }}">
                                    <option value="">Select...</option>
                                    @foreach($field['options'] as $optionValue => $optionLabel)
                                        <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @else
                                {{-- Number fields are text so "12,5" or "1.000.000" can be typed; the server reads them safely --}}
                                <input
                                    id="{{ $key }}"
                                    name="{{ $key }}"
                                    type="{{ $field['input'] === 'number' ? 'text' : $field['input'] }}"
                                    value="{{ $value }}"
                                    data-required="{{ $field['required'] ? 1 : 0 }}"
                                    @if($field['input'] === 'number') inputmode="decimal" autocomplete="off" @endif
                                >
                                @if($field['input'] === 'number')
                                    <small class="small-meta">Digits only, e.g. 1000 or 12.5 (no thousand separators).</small>
                                @endif
                            @endif

                            @if(! empty($field['hint']))
                                <small class="hint">{{ $field['hint'] }}</small>
                            @endif

                            @error($key)
                                <small class="field-error">{{ $message }}</small>
                            @enderror
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="actions">
                <a class="btn btn-secondary" href="{{ route('documents.index') }}">Cancel</a>
                <span></span>
            </div>
        </div>

        <aside class="card doc-aside" style="margin:0">
            <h2>Completion &amp; data status</h2>

            <div class="progress-row">
                <span id="completion-text">{{ $completion['done'] }} / {{ $completion['total'] }} required</span>
                <div class="progress"><span id="completion-bar" style="width: {{ $completion['percent'] }}%"></span></div>
            </div>

            <div class="legend">
                <span class="src-badge src-auto">Auto-filled</span>
                <span class="src-badge src-manual">Manual entry</span>
            </div>

            <strong id="missing-title" @if($completion['complete']) hidden @endif>Missing information</strong>
            <ul class="missing-list" id="missing-list">
                @foreach($completion['missing'] as $label)
                    <li>{{ $label }}</li>
                @endforeach
            </ul>
            <p class="small-meta" id="complete-note" @unless($completion['complete']) hidden @endunless>
                All required information is available.
            </p>

            <p class="small-meta">Review every auto-filled value before generating the document. Auto-filled values can be corrected.</p>

            <div class="aside-actions">
                <button class="btn btn-secondary" type="submit" name="action" value="draft">Save Draft</button>
                <button class="btn btn-secondary" type="submit" name="action" value="preview">Preview Document</button>
                <button class="btn btn-primary" type="submit" name="action" value="generate">Generate DOCX</button>
            </div>
            <p class="small-meta">Save Draft and Preview accept missing fields. Generate DOCX needs every required field.</p>
        </aside>
    </div>
</form>

<script>
(() => {
    const form = document.getElementById('doc-form');
    const rules = @json($completionRules);
    const bar = document.getElementById('completion-bar');
    const text = document.getElementById('completion-text');
    const list = document.getElementById('missing-list');
    const title = document.getElementById('missing-title');
    const note = document.getElementById('complete-note');
    const val = id => (document.getElementById(id)?.value || '').trim();

    function refresh() {
        const required = Array.from(form.querySelectorAll('[data-required="1"]'));
        const missing = [];
        let total = required.length, done = 0;

        required.forEach(el => {
            if (el.value.trim() !== '') done++;
            else missing.push(form.querySelector('label[for="' + el.id + '"]').childNodes[0].textContent.trim());
        });

        // at least one of two fields (e.g. NIB or NPWP)
        rules.either.forEach(([a, b, label]) => {
            total++;
            if (val(a) !== '' || val(b) !== '') done++; else missing.push(label);
        });

        // when the first field is filled, the second is needed (e.g. consignee name -> address)
        rules.pairs.forEach(([trigger, dependent, label]) => {
            if (val(trigger) !== '') {
                total++;
                if (val(dependent) !== '') done++; else missing.push(label);
            }
        });

        bar.style.width = (total > 0 ? Math.round(done / total * 100) : 0) + '%';
        text.textContent = done + ' / ' + total + ' required';
        list.innerHTML = '';
        missing.forEach(m => { const li = document.createElement('li'); li.textContent = m; list.appendChild(li); });
        title.hidden = missing.length === 0;
        note.hidden = missing.length !== 0;
    }

    form.addEventListener('input', refresh);
    form.addEventListener('change', refresh);
    refresh();
})();
</script>
@endsection

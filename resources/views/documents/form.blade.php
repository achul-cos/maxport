@extends('documents.layout')

@section('page_title', $title)
@section('subtitle', 'Review the pre-filled data, complete the missing fields, and save to generate the DOCX.')

@section('content')
<div class="card">
    @if($hsUnverified)
        <div class="warning">
            The HS Code below is a <strong>candidate that has not been verified</strong>.
            Please confirm it with an official source before using this document.
        </div>
    @endif

    <form method="post" action="{{ $action }}">
        @csrf
        @if($method !== 'POST') @method($method) @endif

        @foreach($sections as $section)
            <h3 class="section-title">{{ $section['title'] }}</h3>

            <div class="fields">
                @foreach($section['fields'] as $key => $field)
                    @php $value = old($key, $values[$key] ?? ''); @endphp

                    <div class="field {{ ($field['full'] ?? false) ? 'field-full' : '' }}">
                        <label for="{{ $key }}">
                            {{ $field['label'] }}
                            @if($field['required']) <span class="required">*</span> @endif
                        </label>

                        @if($field['input'] === 'textarea')
                            <textarea id="{{ $key }}" name="{{ $key }}" rows="3">{{ $value }}</textarea>
                        @elseif($field['input'] === 'select')
                            <select id="{{ $key }}" name="{{ $key }}">
                                <option value="">Select...</option>
                                @foreach($field['options'] as $optionValue => $optionLabel)
                                    <option value="{{ $optionValue }}" @selected((string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                                @endforeach
                            </select>
                        @else
                            <input
                                id="{{ $key }}"
                                name="{{ $key }}"
                                type="{{ $field['input'] }}"
                                value="{{ $value }}"
                                @if($field['input'] === 'number') step="any" min="0" @endif
                            >
                        @endif

                        @error($key)
                            <small class="small-meta" style="color:#b42318">{{ $message }}</small>
                        @enderror
                    </div>
                @endforeach
            </div>
        @endforeach

        <div class="actions">
            <a class="btn btn-secondary" href="{{ route('documents.index') }}">Cancel</a>
            <button class="btn btn-primary" type="submit">Save &amp; Generate DOCX</button>
        </div>
    </form>
</div>
@endsection

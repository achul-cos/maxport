<x-app-layout>
    <x-slot:title>Document Validation</x-slot:title>

    @php
        $statusLabels = ['failed' => 'Needs Correction', 'review' => 'Needs Review', 'passed' => 'Passed'];
        $uploadUrl = route('screenings.upload', $document ? ['document' => $document->id] : []);
    @endphp

    <div class="ocr-validation">
        <section class="ocr-card">
            <div class="ocr-heading">
                <div>
                    <h1>Document Validation</h1>
                    @if($document)
                        <p>Compared with invoice {{ $document->document_number ?: 'without a number' }}{{ $document->exportCase?->product_name ? ' for '.$document->exportCase->product_name : '' }} in MAXPORT.</p>
                    @else
                        <p>No invoice with the same number was found in MAXPORT, so the contents were not compared. Only completeness, plausible values and calculations were checked.</p>
                    @endif
                </div>
            </div>

            <nav class="ocr-stepper" aria-label="Document validation steps">
                @foreach(['Dashboard', 'Upload', 'OCR', 'Result', 'Improve', 'Summary'] as $index => $label)
                    @php
                        $step = $index + 1;
                        $state = $step < 4 ? 'done' : ($step === 4 ? 'current' : 'waiting');
                    @endphp
                    <div @class(['ocr-step', 'done' => $state === 'done', 'current' => $state === 'current'])>
                        <span class="ocr-step-circle">{{ $state === 'done' ? '✓' : $step }}</span>
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </nav>
        </section>

        @foreach($reviews as $review)
            @if($review['checks'] === null)
                <section class="ocr-card validation-overview">
                    <h2>{{ $review['filename'] }}</h2>
                    <p class="validation-note">
                        This file was read as {{ str_replace('_', ' ', $review['type']) }}. Only Commercial Invoices can be checked for now, so this file has not been validated.
                    </p>
                </section>
            @else
                @php
                    $groups = collect($review['checks'])->groupBy('status');
                    $failed = $groups->get('failed', collect());
                    $needsReview = $groups->get('review', collect());
                    $passed = $groups->get('passed', collect());
                @endphp

                <section class="ocr-card validation-overview">
                    <h2>{{ $review['filename'] }}</h2>
                    <div class="validation-summary">
                        <div>
                            <strong>{{ $failed->count() }} to correct</strong>
                            <span>Empty, invalid or miscalculated</span>
                        </div>
                        <div>
                            <strong>{{ $needsReview->count() }} to review</strong>
                            <span>Need your decision</span>
                        </div>
                        <div>
                            <strong>{{ $passed->count() }} passed</strong>
                            <span>No action needed</span>
                        </div>
                    </div>
                    @if($document && $needsReview->contains('key', 'invoice_number'))
                        <p class="validation-note"><strong>The invoice number is different.</strong> This may be a different document from the invoice in MAXPORT. Check the file before correcting the findings below.</p>
                    @endif
                    @if($failed->isEmpty() && $needsReview->isEmpty())
                        <p class="validation-note">All checks passed. No problems were found in this invoice.</p>
                    @endif
                </section>

                @if($failed->isNotEmpty() || $needsReview->isNotEmpty())
                    <section class="ocr-card validation-list" aria-label="Findings in {{ $review['filename'] }}">
                        @foreach($failed->concat($needsReview) as $check)
                            <article class="validation-row" data-check="{{ $check['key'] }}" data-status="{{ $check['status'] }}">
                                <div>
                                    <h3>{{ $check['label'] }}</h3>
                                </div>
                                <div class="validation-value">
                                    <span>In the document</span>
                                    <strong>{{ $check['found'] }}</strong>
                                </div>
                                <div class="validation-value">
                                    <span>Expected</span>
                                    <strong>{{ $check['expected'] ?? '-' }}</strong>
                                </div>
                                <span @class(['validation-status', $check['status']])>{{ $statusLabels[$check['status']] }}</span>
                                <p class="validation-advice"><strong>{{ $check['reason'] }}</strong> {{ $check['action'] }}</p>
                            </article>
                        @endforeach
                    </section>
                @endif

                @if($passed->isNotEmpty())
                    <details class="ocr-card validation-passed">
                        <summary>{{ $passed->count() }} checks passed</summary>
                        @foreach($passed as $check)
                            <article class="validation-row" data-check="{{ $check['key'] }}" data-status="passed">
                                <div><h3>{{ $check['label'] }}</h3></div>
                                <div class="validation-value"><span>In the document</span><strong>{{ $check['found'] }}</strong></div>
                                <div class="validation-value"><span>Result</span><strong>{{ $check['reason'] }}</strong></div>
                                <span class="validation-status passed">Passed</span>
                            </article>
                        @endforeach
                    </details>
                @endif
            @endif
        @endforeach

        <div class="validation-actions">
            @if($document)
                <a class="validation-button" href="{{ route('documents.edit', $document->id) }}">Edit Invoice in MAXPORT</a>
            @endif
            <a class="validation-button primary" href="{{ $uploadUrl }}">Upload Corrected Document</a>
        </div>
    </div>
</x-app-layout>

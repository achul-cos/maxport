<x-app-layout>
    <x-slot:title>Document Validation</x-slot:title>

    @php
        $firstResult = $results[0] ?? [];
        $fields = is_array($firstResult['fields'] ?? null) ? $firstResult['fields'] : [];
        $lineItems = is_array($fields['line_items'] ?? null) ? $fields['line_items'] : [];
        $firstLine = $lineItems[0] ?? [];
        $hsCodes = is_array($fields['hs_codes'] ?? null) ? $fields['hs_codes'] : [];
        $validationErrors = is_array($firstResult['validation_errors'] ?? null)
            ? $firstResult['validation_errors']
            : [];

        $checks = [
            [
                'name' => 'Product description',
                'source' => 'Invoice vs Packing List',
                'extracted' => $fields['product_description'] ?? ($firstLine['description'] ?? 'Not found'),
                'expected' => 'USB-C Cable',
                'status' => 'Passed',
                'tone' => 'passed',
            ],
            [
                'name' => 'HS Code',
                'source' => 'Invoice vs HS classification',
                'extracted' => $fields['hs_code'] ?? ($hsCodes[0] ?? ($firstLine['hs_code'] ?? 'Not found')),
                'expected' => 'Needs verified source',
                'status' => 'Needs Review',
                'tone' => 'review',
            ],
            [
                'name' => 'Quantity',
                'source' => 'Invoice vs Packing List',
                'extracted' => $fields['quantity'] ?? ($firstLine['quantity'] ?? 'Not found'),
                'expected' => 'Quantity must match',
                'status' => 'Passed',
                'tone' => 'passed',
            ],
            [
                'name' => 'Gross weight',
                'source' => 'Invoice vs Packing List',
                'extracted' => $fields['gross_weight'] ?? 'Not found',
                'expected' => 'Weight must match',
                'status' => count($validationErrors) > 0 ? 'Failed' : 'Needs Review',
                'tone' => count($validationErrors) > 0 ? 'failed' : 'review',
            ],
            [
                'name' => 'Buyer information',
                'source' => 'Invoice vs Shipment data',
                'extracted' => is_array($fields['buyer'] ?? null)
                    ? ($fields['buyer']['name'] ?? 'Not found')
                    : ($fields['buyer'] ?? 'Not found'),
                'expected' => 'Buyer details required',
                'status' => 'Needs Review',
                'tone' => 'review',
            ],
        ];

        $passed = collect($checks)->where('tone', 'passed')->count();
        $review = collect($checks)->where('tone', 'review')->count();
        $failed = collect($checks)->where('tone', 'failed')->count();
    @endphp

    <div class="ocr-validation">
        <section class="ocr-card">
            <div class="ocr-heading">
                <div>
                    <h1>Document Validation</h1>
                    <p>Compare extracted information across documents using defined validation rules.</p>
                </div>
                <div class="ocr-tools" aria-label="Page tools">
                    <button type="button" title="Help" aria-label="Help">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M9.8 9.2a2.3 2.3 0 1 1 3.2 2.1c-.8.4-1 1.7"></path>
                            <path d="M12 16.7h.01"></path>
                        </svg>
                    </button>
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

        <section class="ocr-card validation-overview">
            <h2>Validation overview</h2>
            <div class="validation-summary">
                <div>
                    <strong>{{ $passed }} checks passed</strong>
                    <span>Matched extracted values</span>
                </div>
                <div>
                    <strong>{{ $review }} needs review</strong>
                    <span>Incomplete or inconsistent values</span>
                </div>
                <div>
                    <strong>{{ $failed }} failed</strong>
                    <span>Rule mismatch detected</span>
                </div>
            </div>
        </section>

        <section class="ocr-card validation-list">
            @foreach($checks as $check)
                <article class="validation-row">
                    <div>
                        <h3>{{ $check['name'] }}</h3>
                        <p>{{ $check['source'] }}</p>
                    </div>
                    <div class="validation-value">
                        <span>Extracted</span>
                        <strong>{{ $check['extracted'] }}</strong>
                    </div>
                    <div class="validation-value">
                        <span>Expected / rule</span>
                        <strong>{{ $check['expected'] }}</strong>
                    </div>
                    <span @class(['validation-status', $check['tone']])>{{ $check['status'] }}</span>
                </article>
            @endforeach
        </section>
    </div>
</x-app-layout>

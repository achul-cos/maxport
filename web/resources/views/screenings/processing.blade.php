<x-app-layout>
    <x-slot:title>OCR Document Processing</x-slot:title>

    @php
        $firstResult = $results[0] ?? [];
        $fields = is_array($firstResult['fields'] ?? null) ? $firstResult['fields'] : [];
        $lineItems = is_array($fields['line_items'] ?? null) ? $fields['line_items'] : [];
        $firstLine = $lineItems[0] ?? [];
        $hsCodes = is_array($fields['hs_codes'] ?? null) ? $fields['hs_codes'] : [];
        $invoiceNumber = $fields['invoice_number'] ?? ($fields['document_number'] ?? null);
        $productDescription = $fields['product_description']
            ?? ($firstLine['description'] ?? null);
        $hsCode = $fields['hs_code'] ?? ($hsCodes[0] ?? ($firstLine['hs_code'] ?? null));
        $quantity = $fields['quantity'] ?? ($firstLine['quantity'] ?? null);
        $unit = $fields['unit'] ?? ($firstLine['unit'] ?? 'PCS');
        $unitPrice = $fields['unit_price'] ?? ($firstLine['unit_price'] ?? null);
        $currency = $fields['currency'] ?? 'IDR';
        $seller = is_array($fields['seller'] ?? null)
            ? ($fields['seller']['name'] ?? null)
            : ($fields['seller'] ?? null);
        $buyer = is_array($fields['buyer'] ?? null)
            ? ($fields['buyer']['name'] ?? null)
            : ($fields['buyer'] ?? null);
        $documentType = $firstResult['document_type'] ?? 'unknown';
        $validationErrors = is_array($firstResult['validation_errors'] ?? null)
            ? $firstResult['validation_errors']
            : [];
        $currentFile = $filenames[0] ?? ($firstResult['source_file'] ?? 'No source file');
    @endphp

    <div class="ocr-processing">
        <section class="ocr-card">
            <div class="ocr-heading">
                <div>
                    <h1>Extracting Document Information</h1>
                    <p>Track OCR and AI-assisted extraction for each uploaded file.</p>
                </div>
                <div class="ocr-tools" aria-label="Page tools">
                    <button type="button" title="Help" aria-label="Help">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M9.8 9.2a2.3 2.3 0 1 1 3.2 2.1c-.8.4-1 1.7"></path>
                            <path d="M12 16.7h.01"></path>
                        </svg>
                    </button>
                    <button type="button" title="Settings" aria-label="Settings">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="2.5"></circle>
                            <path d="M19 12a7.5 7.5 0 0 0-.1-1l2-1.5-2-3.4-2.4 1a7 7 0 0 0-1.7-1L14.5 3h-5l-.3 3.1a7 7 0 0 0-1.7 1l-2.4-1-2 3.4 2 1.5a7.5 7.5 0 0 0 0 2l-2 1.5 2 3.4 2.4-1a7 7 0 0 0 1.7 1l.3 3.1h5l.3-3.1a7 7 0 0 0 1.7-1l2.4 1 2-3.4-2-1.5c.1-.3.1-.7.1-1Z"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <nav class="ocr-stepper" aria-label="Document processing steps">
                @foreach(['Dashboard', 'Upload', 'OCR', 'Validation', 'Results', 'Improve', 'Summary'] as $index => $label)
                    @php
                        $step = $index + 1;
                        $state = $step <= 3 ? 'done' : ($step === 3 ? 'done' : 'waiting');
                    @endphp
                    <div @class(['ocr-step', 'done' => $state === 'done', 'current' => $step === 3])>
                        <span class="ocr-step-circle">{{ $state === 'done' && $step < 3 ? '✓' : $step }}</span>
                        <span>{{ $label }}</span>
                    </div>
                @endforeach
            </nav>
        </section>

        <section class="ocr-card ocr-workflow-card">
            <h2>Processing workflow</h2>
            <div class="ocr-workflow-grid">
                <article>
                    <h3>Document uploaded</h3>
                    <p>{{ count($filenames) > 0 ? implode(', ', $filenames) : 'Documents received successfully.' }}</p>
                    <span class="ocr-status ocr-status-success">Completed</span>
                </article>
                <article>
                    <h3>OCR processing</h3>
                    <p>{{ count($fields) > 0 ? 'Text and fields extracted.' : 'Text extraction completed.' }}</p>
                    <span class="ocr-status ocr-status-success">Completed</span>
                </article>
                <article>
                    <h3>Information extraction</h3>
                    <p>{{ count($fields) > 0 ? 'Key fields extracted.' : 'No fields could be identified.' }}</p>
                    <span @class(['ocr-status', 'ocr-status-success' => count($fields) > 0, 'ocr-status-neutral' => count($fields) === 0])>
                        {{ count($fields) > 0 ? 'Completed' : 'Waiting' }}
                    </span>
                </article>
                <article>
                    <h3>AI analysis</h3>
                    <p>Preparing checks.</p>
                    <span class="ocr-status ocr-status-neutral">Waiting</span>
                </article>
            </div>
        </section>

        <div class="ocr-main-grid">
            <section class="ocr-card ocr-preview-card">
                <h2>Extracted information preview</h2>
                <p class="ocr-preview-subtitle">Values appear here only after OCR extraction and require review.</p>

                <dl class="ocr-preview-list">
                    <div>
                        <dt>Document number</dt>
                        <dd>{{ $invoiceNumber ?: 'Awaiting extraction' }}</dd>
                    </div>
                    <div>
                        <dt>Product description</dt>
                        <dd>{{ $productDescription ?: 'Awaiting extraction' }}</dd>
                    </div>
                    <div>
                        <dt>HS Code</dt>
                        <dd>{{ $hsCode ?: 'Awaiting extraction' }}</dd>
                    </div>
                    <div>
                        <dt>Quantity</dt>
                        <dd>{{ $quantity !== null ? number_format((float) $quantity, 0).' '.$unit : 'Awaiting extraction' }}</dd>
                    </div>
                    <div>
                        <dt>Unit price / currency</dt>
                        <dd>{{ $unitPrice !== null ? number_format((float) $unitPrice, 0, ',', '.').' '.$currency : 'Awaiting extraction' }}</dd>
                    </div>
                    <div>
                        <dt>Exporter / Buyer</dt>
                        <dd>
                            @if($seller || $buyer)
                                {{ collect([$seller ? 'Exporter detected' : null, $buyer ? 'Buyer needs review' : null])->filter()->implode(' + ') }}
                            @else
                                Awaiting extraction
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt>Shipment details</dt>
                        <dd>{{ str_replace('_', ' ', $documentType) === 'unknown' ? 'Awaiting extraction' : ucwords(str_replace('_', ' ', $documentType)) }}</dd>
                    </div>
                </dl>
            </section>

            <aside class="ocr-card ocr-status-card">
                <h2>Processing status</h2>
                <div class="ocr-progress-label">
                    <span>OCR reading progress</span>
                </div>
                <div class="ocr-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="100">
                    <div class="ocr-progress-value" style="width: 100%"></div>
                </div>

                <div class="ocr-current-file">
                    <span>Current file</span>
                    <strong title="{{ $currentFile }}">{{ basename((string) $currentFile) }}</strong>
                </div>

                <p class="ocr-next-step">Next: extract fields and prepare rule checks.</p>

                @if(count($validationErrors) > 0)
                    <div class="ocr-warning">
                        <strong>Extraction may contain errors.</strong>
                        <span>{{ implode(' ', $validationErrors) }}</span>
                        <span>Review recognized values before using them.</span>
                    </div>
                @else
                    <div class="ocr-warning">
                        <strong>Extraction may contain errors.</strong>
                        <span>Review recognized values before using them.</span>
                    </div>
                @endif

                <div x-data="{ open: false }">
                    <button type="button" class="ocr-details-button" x-on:click="open = ! open">
                        <span x-text="open ? 'Hide Processing Details' : 'View Processing Details'"></span>
                    </button>
                    <div x-show="open" x-cloak class="ocr-details">
                        <pre>{{ json_encode($firstResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</x-app-layout>

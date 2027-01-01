<x-app-layout>
    <x-slot:title>OCR Document Processing</x-slot:title>

    @php
        // Only shows what OCR read. Missing values stay null and are never filled with a guess.
        $text = function ($value): ?string {
            if (is_array($value)) {
                $value = array_key_exists('name', $value) ? $value['name'] : implode(', ', array_filter($value, 'is_scalar'));
            }

            return is_scalar($value) && trim((string) $value) !== '' ? trim((string) $value) : null;
        };
        $number = fn ($value): ?string => is_numeric($value)
            ? rtrim(rtrim(number_format((float) $value, 4, '.', ','), '0'), '.')
            : $text($value);
        $join = fn (?string $value, ?string $suffix): ?string => $value === null ? null : trim($value.' '.$suffix);

        $fieldLabels = [
            'packing_list' => ['date' => 'Date', 'package_count' => 'Packages', 'gross_weight' => 'Gross weight', 'net_weight' => 'Net weight', 'dimensions' => 'Dimensions'],
            'bill_of_lading' => ['bl_number' => 'Document number', 'date' => 'Date', 'shipper' => 'Shipper', 'consignee' => 'Consignee', 'vessel' => 'Vessel', 'port_of_loading' => 'Port of loading', 'port_of_discharge' => 'Port of discharge', 'container_numbers' => 'Containers'],
            'certificate_of_origin' => ['certificate_number' => 'Document number', 'date' => 'Date', 'manufacturer' => 'Manufacturer', 'country_of_origin' => 'Country of origin', 'certifying_authority' => 'Certifying authority'],
        ];

        $documents = [];
        foreach (array_values($results) as $index => $result) {
            $fields = is_array($result['fields'] ?? null) ? $result['fields'] : [];
            $type = $result['document_type'] ?? 'unknown';
            $rows = [];

            if ($type === 'commercial_invoice') {
                $currency = $text($fields['currency'] ?? null);
                $items = array_values(array_filter($fields['line_items'] ?? [], 'is_array'));
                // Scanned invoices may only have the product in the top-level fields.
                $items = $items ?: [[]];
                $single = count($items) === 1;

                $rows[] = ['Document number', $text($fields['invoice_number'] ?? null)];
                $rows[] = ['Date', $text($fields['invoice_date'] ?? $fields['date'] ?? null)];
                $rows[] = ['Exporter', $text($fields['seller'] ?? null)];
                $rows[] = ['Buyer', $text($fields['buyer'] ?? null)];
                foreach ($items as $itemIndex => $item) {
                    $get = fn (string $key) => $item[$key] ?? ($single ? ($fields[$key] ?? null) : null);
                    $suffix = $single ? '' : ' (item '.($itemIndex + 1).')';
                    $rows[] = ['Product description'.$suffix, $text($item['description'] ?? null) ?? ($single ? $text($fields['product_description'] ?? null) : null) ?? $text($get('name'))];
                    $rows[] = ['HS Code'.$suffix, $text($get('hs_code')) ?? ($single ? $text($fields['hs_codes'] ?? null) : null)];
                    $rows[] = ['Quantity'.$suffix, $join($number($get('quantity')), $text($get('unit')))];
                    $rows[] = ['Unit price'.$suffix, $join($number($get('unit_price')), $currency)];
                }
                $rows[] = ['Grand total', $join($number($fields['grand_total'] ?? $fields['total_amount'] ?? null), $currency)];
            } else {
                foreach ($fieldLabels[$type] ?? [] as $key => $label) {
                    $rows[] = [$label, $text($fields[$key] ?? null)];
                }
            }

            $documents[] = [
                'filename' => $filenames[$index] ?? basename((string) ($result['source_file'] ?? 'Document '.($index + 1))),
                'type' => $type === 'unknown' ? 'Unknown document' : ucwords(str_replace('_', ' ', $type)),
                'checked' => $type === 'commercial_invoice',
                'rows' => $rows,
                'found' => collect($rows)->contains(fn ($row) => $row[1] !== null),
                'text' => trim((string) ($result['raw_text'] ?? '')),
                'errors' => array_filter((array) ($result['validation_errors'] ?? []), 'is_string'),
            ];
        }

        $readCount = collect($documents)->where('text', '!==', '')->count();
        $foundCount = collect($documents)->where('found', true)->count();
        $total = count($documents);
    @endphp

    <div class="ocr-processing" x-data="{ active: 0 }">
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
                    <p>{{ $total }} {{ Str::plural('document', $total) }} received.</p>
                    <span class="ocr-status ocr-status-success">Completed</span>
                </article>
                <article>
                    <h3>OCR processing</h3>
                    <p>Text found in {{ $readCount }} of {{ $total }} {{ Str::plural('document', $total) }}.</p>
                    <span class="ocr-status ocr-status-success">Completed</span>
                </article>
                <article>
                    <h3>Information extraction</h3>
                    <p>Key fields found in {{ $foundCount }} of {{ $total }} {{ Str::plural('document', $total) }}.</p>
                    <span @class(['ocr-status', 'ocr-status-success' => $foundCount > 0, 'ocr-status-neutral' => $foundCount === 0])>
                        {{ $foundCount > 0 ? 'Completed' : 'No fields found' }}
                    </span>
                </article>
                <article>
                    <h3>AI analysis</h3>
                    <p>Preparing checks.</p>
                    <span class="ocr-status ocr-status-neutral">Waiting</span>
                </article>
            </div>
        </section>

        @if($total > 1)
            <section class="ocr-card ocr-documents" aria-label="Choose a document">
                @foreach($documents as $index => $item)
                    <button
                        type="button"
                        @click="active = {{ $index }}"
                        :aria-pressed="(active === {{ $index }}).toString()"
                        aria-pressed="{{ $index === 0 ? 'true' : 'false' }}"
                        title="{{ $item['filename'] }}"
                    >
                        <strong>{{ $item['filename'] }}</strong>
                        <span>{{ $item['type'] }}</span>
                    </button>
                @endforeach
            </section>
        @endif

        <div class="ocr-main-grid">
            <section class="ocr-card ocr-preview-card">
                <h2>Extracted information preview</h2>
                <p class="ocr-preview-subtitle">These values were read by OCR. Compare them with your document.</p>

                @foreach($documents as $index => $item)
                    <div data-document="{{ $index }}" x-show="active === {{ $index }}" @if($index > 0) x-cloak @endif>
                        <dl class="ocr-preview-list">
                            <div>
                                <dt>Document type</dt>
                                <dd>{{ $item['type'] }}</dd>
                            </div>
                            @foreach($item['rows'] as [$label, $value])
                                <div>
                                    <dt>{{ $label }}</dt>
                                    <dd @class(['ocr-not-found' => $value === null])>{{ $value ?? 'Not found' }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if($item['text'] !== '')
                            <details class="ocr-raw-text">
                                <summary>Show all text read from this document</summary>
                                <div class="ocr-details"><pre>{{ $item['text'] }}</pre></div>
                            </details>
                        @else
                            <p class="ocr-preview-subtitle">No text could be read from this document.</p>
                        @endif
                    </div>
                @endforeach
            </section>

            <aside class="ocr-card ocr-status-card">
                <h2>Selected document</h2>
                @foreach($documents as $index => $item)
                    <div x-show="active === {{ $index }}" @if($index > 0) x-cloak @endif>
                        <div class="ocr-current-file">
                            <span>File</span>
                            <strong title="{{ $item['filename'] }}">{{ $item['filename'] }}</strong>
                        </div>
                        <div class="ocr-warning">
                            <strong>Extraction may contain errors.</strong>
                            @foreach($item['errors'] as $error)
                                <span>{{ $error }}</span>
                            @endforeach
                            @if($item['checked'])
                                <span>Review recognized values before using them.</span>
                            @else
                                <span>Only Commercial Invoices can be checked for now. Values and document type for this file may be wrong, so compare them with the original.</span>
                            @endif
                        </div>
                    </div>
                @endforeach

                <a
                    href="{{ route('screenings.validation') }}"
                    class="ocr-details-button"
                    aria-label="Continue to document validation"
                >
                    Continue
                </a>
            </aside>
        </div>
    </div>
</x-app-layout>

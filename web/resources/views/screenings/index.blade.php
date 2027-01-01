<x-app-layout>
    <x-slot:title>Document Screening Center</x-slot:title>

    <div class="screening-dashboard min-h-screen">
        <section class="screening-card px-5 py-4 sm:px-6 sm:py-5">
            <div class="dashboard-heading">
                <div>
                    <h1>Document Screening Center</h1>
                    <p>Check your export documents before proceeding with your export preparation.</p>
                </div>

                <div class="dashboard-tools" aria-label="Page tools">
                    <button type="button" title="Help" aria-label="Help">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"></circle>
                            <path d="M9.8 9.2a2.3 2.3 0 1 1 3.2 2.1c-.8.4-1 1.7"></path>
                            <path d="M12 16.7h.01"></path>
                        </svg>
                    </button>
                    <button type="button" title="Settings" aria-label="Settings">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                            <circle cx="12" cy="12" r="2.5"></circle>
                            <path d="M19 12a7.5 7.5 0 0 0-.1-1l2-1.5-2-3.4-2.4 1a7 7 0 0 0-1.7-1L14.5 3h-5l-.3 3.1a7 7 0 0 0-1.7 1l-2.4-1-2 3.4 2 1.5a7.5 7.5 0 0 0 0 2l-2 1.5 2 3.4 2.4-1a7 7 0 0 0 1.7 1l.3 3.1h5l.3-3.1a7 7 0 0 0 1.7-1l2.4 1 2-3.4-2-1.5c.1-.3.1-.7.1-1Z"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </section>

        @if($selectedProduct)
            <section class="screening-card selected-product px-5 py-4 sm:px-6 sm:py-5">
                <div>
                    <h2>Selected product</h2>
                    <p class="product-name">{{ $selectedProduct['name'] ?: 'Not available' }}</p>
                    <p class="product-description">{{ $selectedProduct['description'] }}</p>
                    <div class="product-meta">
                        <span class="hs-pill">{{ $selectedProduct['hsCode'] ? 'HS '.$selectedProduct['hsCode'] : 'No HS Code' }}</span>
                        @if($selectedProduct['hsUnverified'])
                            <span class="verification-pill">Needs Verification</span>
                        @endif
                    </div>
                </div>

                <div>
                    <span class="exporter-label">Exporter</span>
                    <strong class="exporter-name">{{ $selectedProduct['exporter'] ?: 'Not available' }}</strong>
                    <span class="exporter-label">Buyer</span>
                    <span class="buyer-name">{{ $selectedProduct['buyer'] ?: 'Not available' }}</span>
                </div>
            </section>
        @else
            <section class="screening-card selected-product px-5 py-4 sm:px-6 sm:py-5">
                <div>
                    <h2>Selected product</h2>
                    <p class="product-name">No product selected</p>
                    <p class="product-description">Upload an invoice created in MAXPORT. Its product will appear here.</p>
                </div>
            </section>
        @endif

        <div class="stats-grid">
            <section class="screening-card stat-card">
                <span>Documents Submitted</span>
                <strong>{{ $stats['submitted'] }}</strong>
            </section>
            <section class="screening-card stat-card">
                <span>Successfully Read</span>
                <strong>{{ $stats['successful'] }}</strong>
            </section>
            <section class="screening-card stat-card">
                <span>Need Attention</span>
                <strong>{{ $stats['attention'] }}</strong>
            </section>
            <section class="screening-card stat-card">
                <span>Screening Status</span>
                <strong>{{ $stats['status'] }}</strong>
            </section>
        </div>

        <div class="dashboard-grid">
            <section class="screening-card workflow-card">
                <h2>Screening workflow</h2>
                <div class="workflow-list">
                    @foreach($workflow as $item)
                        <div class="workflow-row">
                            <span class="workflow-step">Step {{ $item['step'] }}</span>
                            <div class="workflow-content">
                                <strong>{{ $item['step'] }}. {{ $item['title'] }}</strong>
                                <p>{{ $item['description'] }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>

            <aside class="screening-card start-card">
                <h2>Before you start</h2>
                <h3>Screening assistance only</h3>
                <p>Results help identify completeness and consistency issues. They are not official approval or a compliance guarantee.</p>

                @if($stats['submitted'] > 0)
                    <p><a class="underline" href="{{ route('screenings.validation') }}">View the latest result</a></p>
                @endif

                <a class="start-button" href="{{ route('screenings.upload') }}">
                    Start New Screening
                </a>
            </aside>
        </div>
    </div>
</x-app-layout>

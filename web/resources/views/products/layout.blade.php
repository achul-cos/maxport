<x-app-layout>
    <x-slot:title>
        {{ trim($__env->yieldContent('page_title', 'Add Product')) }}
    </x-slot:title>

    <x-slot:header>
        <div class="mx-auto max-w-5xl">
            <h1 class="text-xl font-extrabold tracking-tight text-ink">
                @yield('page_title', 'Add Product')
            </h1>

            <p class="mt-1 text-sm text-ink-muted">
                @yield('subtitle', '')
            </p>
        </div>
    </x-slot:header>

    @php
        $step = (int) trim($__env->yieldContent('step', '1'));
    @endphp

    <div class="product-flow">
        <nav class="stepper" aria-label="Steps to add a product">
                @foreach([
                    'Category & Type',
                    'Product Information',
                    'Product Description',
                    'Product Images',
                ] as $i => $label)
                    @php
                        $n = $i + 1;
                    @endphp

                    <div
                        class="step {{ $n < $step ? 'done' : ($n === $step ? 'current' : '') }}"
                        aria-current="{{ $n === $step ? 'step' : 'false' }}"
                    >
                        <div class="step-circle">
                            {{ $n < $step ? '✓' : $n }}
                        </div>

                        <div>{{ $label }}</div>
                    </div>
                @endforeach
        </nav>

        @if($errors->any())
            <div class="error-msg" role="alert">
                <strong>Please review the following information:</strong>

                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

        <p class="footer-note">
            MAXPORT provides preliminary HS classification.
            HS Code candidates must be verified before use in official export documents.
        </p>
    </div>
</x-app-layout>

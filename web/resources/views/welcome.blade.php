<!DOCTYPE html>
<html lang="en">
    <head>
        @include('partials.head', [
            'title' => 'Maximize Your Export, Minimize The Risk',
            'description' => 'MAXPORT helps first-time Indonesian exporters identify their products, review HS Code candidates, and prepare information for exports to Singapore.',
        ])
    </head>

    <body class="bg-surface font-sans text-ink antialiased">
        <header class="sticky top-0 z-40 border-b border-line bg-surface/95 backdrop-blur-sm">
            <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-6 px-6">
                <a
                    href="{{ route('home') }}"
                    aria-label="{{ config('app.name') }}"
                >
                    <x-application-logo size="sm" />
                </a>

                <nav
                    class="hidden items-center gap-8 text-sm font-medium md:flex"
                    aria-label="Main navigation"
                >
                    <a href="#home" class="text-ink transition hover:text-brand-600">
                        Home
                    </a>

                    <a href="#how-it-works" class="text-ink-muted transition hover:text-brand-600">
                        How It Works
                    </a>

                    <a href="#services" class="text-ink-muted transition hover:text-brand-600">
                        Services
                    </a>

                    <a href="#about" class="text-ink-muted transition hover:text-brand-600">
                        About
                    </a>
                </nav>

                <div class="flex items-center gap-2">
                    @auth
                        <a
                            href="{{ route('dashboard') }}"
                            class="btn-primary !py-2"
                        >
                            Dashboard
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="btn-ghost !py-2"
                        >
                            Log In
                        </a>

                        <a
                            href="{{ route('register') }}"
                            class="btn-primary !py-2"
                        >
                            Sign Up
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <main>
            <section id="home" class="mx-auto max-w-6xl px-6 py-20 lg:py-28">
                <div class="grid items-center gap-14 lg:grid-cols-2">
                    <div>
                        <h1 class="text-4xl font-extrabold leading-[1.1] tracking-tight text-ink-navy sm:text-5xl">
                            Maximize Your Export,<br>Minimize The Risk
                        </h1>

                        <p class="mt-6 max-w-lg text-lg leading-relaxed text-ink-muted">
                            Identify your product and review HS Code candidates,
                            then prepare the information needed for export documents,
                            all in one streamlined process.
                        </p>

                        <div class="mt-9 flex flex-wrap gap-3">
                            <a
                                href="{{ route('products.create') }}"
                                class="btn-primary !px-7 py-3!"
                            >
                                Start Product Identification

                                <x-icon
                                    name="arrow-right"
                                    class="h-4 w-4"
                                />
                            </a>

                            <a
                                href="#how-it-works"
                                class="btn-outline !px-7 py-3!"
                            >
                                See How It Works
                            </a>
                        </div>

                        <div class="mt-10 flex items-center gap-4">
                            <div class="flex -space-x-2">
                                @foreach([
                                    'bg-brand-600',
                                    'bg-brand-400',
                                    'bg-ink-subtle'
                                ] as $tone)
                                    <span
                                        class="h-9 w-9 rounded-full border-2 border-surface {{ $tone }}"
                                    ></span>
                                @endforeach

                                <span class="flex h-9 items-center rounded-full border-2 border-surface bg-surface-field px-2.5 text-xs font-bold text-ink-muted">
                                    500+
                                </span>
                            </div>

                            <p class="text-sm text-ink-muted">
                                Log in to save your product classifications,
                                track your progress, and view your results.
                            </p>
                        </div>
                    </div>

                    <div class="card overflow-hidden">
                        <div class="border-b border-line bg-surface px-6 py-4">
                            <p class="text-xs font-bold uppercase tracking-label text-ink-muted">
                                Export Readiness Check
                            </p>

                            <p class="mt-1 text-sm text-ink">
                                Insulated Wires / Cables → Singapore
                            </p>
                        </div>

                        <div class="space-y-3 px-6 py-6">
                            <div class="alert-success rounded-xl! px-4! py-3!">
                                <x-icon
                                    name="shield-check"
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                />

                                <div>
                                    <p class="text-sm font-bold">
                                        Specifications Match
                                    </p>

                                    <p class="mt-0.5 text-sm">
                                        Material, ratings, and voltage meet
                                        the applicable requirements.
                                    </p>
                                </div>
                            </div>

                            <div class="alert-danger rounded-xl! px-4! py-3!">
                                <x-icon
                                    name="alert-triangle"
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                />

                                <div>
                                    <p class="text-sm font-bold">
                                        HS Code Requires Review
                                    </p>

                                    <p class="mt-0.5 text-sm">
                                        The product description may not match
                                        the selected classification.
                                    </p>
                                </div>
                            </div>

                            <div class="alert-info rounded-xl! px-4! py-3!">
                                <x-icon
                                    name="file-check"
                                    class="mt-0.5 h-5 w-5 shrink-0"
                                />

                                <div>
                                    <p class="text-sm font-bold">
                                        Document Requirements May Vary
                                    </p>

                                    <p class="mt-0.5 text-sm">
                                        Required documents depend on the
                                        product and applicable regulations.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section
                id="how-it-works"
                class="border-y border-line bg-canvas"
            >
                <div class="mx-auto max-w-6xl px-6 py-20">
                    <h2 class="text-center text-3xl font-extrabold tracking-tight text-ink-navy">
                        How It Works
                    </h2>

                    <p class="mx-auto mt-3 max-w-xl text-center text-ink-muted">
                        A simple process to help you understand your product
                        before preparing for export.
                    </p>

                    <ol class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                        @foreach([
                            [
                                'Product Identification',
                                'Select the category and type of product you want to export.'
                            ],
                            [
                                'Technical Specifications',
                                'Provide the technical details needed for HS classification.'
                            ],
                            [
                                'HS Classification',
                                'The system checks your specifications against available classification rules.'
                            ],
                            [
                                'Results & Export Information',
                                'Review the HS Code candidate and save your export information.'
                            ],
                        ] as $index => [$stepTitle, $stepText])
                            <li class="card p-6 text-center">
                                <span class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-brand-600 text-sm font-bold text-white">
                                    {{ $index + 1 }}
                                </span>

                                <h3 class="mt-4 text-base font-bold text-ink">
                                    {{ $stepTitle }}
                                </h3>

                                <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                                    {{ $stepText }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </section>

            <section class="mx-auto max-w-6xl px-6 py-20">
                <h2 class="text-center text-3xl font-extrabold tracking-tight text-ink-navy">
                    Why MAXPORT?
                </h2>

                <p class="mx-auto mt-3 max-w-xl text-center text-ink-muted">
                    Helping exporters access product classification
                    information through one convenient platform.
                </p>

                <div class="mt-12 grid gap-5 md:grid-cols-3">
                    @foreach([
                        [
                            'history',
                            'Centralized Information',
                            'Access product classification information in a single workflow.'
                        ],
                        [
                            'shield-check',
                            'Early Identification',
                            'Identify potential specification issues before proceeding with export preparation.'
                        ],
                        [
                            'file-check',
                            'Export Document Preparation',
                            'Organize the product and transaction details needed to prepare export documents.'
                        ],
                    ] as [$featureIcon, $featureTitle, $featureText])
                        <div class="card p-7">
                            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 text-brand-600">
                                <x-icon :name="$featureIcon" />
                            </span>

                            <h3 class="mt-5 text-lg font-bold text-ink">
                                {{ $featureTitle }}
                            </h3>

                            <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                                {{ $featureText }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section
                id="services"
                class="border-y border-line bg-canvas"
            >
                <div class="mx-auto max-w-6xl px-6 py-20">
                    <h2 class="text-3xl font-extrabold tracking-tight text-ink-navy">
                        Available Product Groups
                    </h2>

                    <p class="mt-3 max-w-2xl text-ink-muted">
                        MAXPORT currently supports selected product classifications
                        in the electrical and electronics sector.
                    </p>

                    <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach([
                            [
                                'Cables & Wires',
                                'USB-C cables, LAN cables, and insulated power cables.'
                            ],
                            [
                                'Batteries',
                                'Lithium-ion, alkaline, and lead-acid batteries.'
                            ],
                            [
                                'Household Appliances',
                                'Electric kettles, blenders, and electric irons.'
                            ],
                            [
                                'Motors & Generators',
                                'Single-phase AC, three-phase AC, and DC motors.'
                            ],
                        ] as [$groupName, $groupDesc])
                            <div class="card flex items-start gap-4 p-5">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-600">
                                    <x-icon
                                        name="box"
                                        class="h-5 w-5"
                                    />
                                </span>

                                <div>
                                    <p class="text-sm font-bold text-ink">
                                        {{ $groupName }}
                                    </p>

                                    <p class="mt-0.5 text-sm text-ink-muted">
                                        {{ $groupDesc }}
                                    </p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            <section
                id="about"
                class="mx-auto max-w-3xl px-6 py-20 text-center"
            >
                <h2 class="text-3xl font-extrabold tracking-tight text-ink-navy">
                    About MAXPORT
                </h2>

                <p class="mt-5 text-base leading-relaxed text-ink-muted">
                    MAXPORT is a
                    <strong class="font-semibold text-ink">
                        preliminary export readiness assistant
                    </strong>
                    designed to help Indonesian entrepreneurs and first-time
                    exporters identify products, review HS Code candidates,
                    and organize information for export preparation.
                    It does not replace official customs authorities
                    or professional classification advice.
                </p>

                <a
                    href="{{ route('products.create') }}"
                    class="btn-primary mt-9 !px-7 py-3!"
                >
                    Start Product Identification
                </a>
            </section>
        </main>

        <footer class="border-t border-line bg-canvas">
            <div class="mx-auto max-w-6xl px-6 py-14">
                <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="lg:col-span-2">
                        <x-application-logo size="sm" />

                        <p class="mt-4 max-w-sm text-sm leading-relaxed text-ink-muted">
                            Helping exporters identify products,
                            review HS Code candidates, and prepare
                            information for international trade.
                        </p>
                    </div>

                    <div>
                        <p class="text-sm font-bold text-ink">
                            Product
                        </p>

                        <ul class="mt-4 space-y-2 text-sm text-ink-muted">
                            <li>
                                <a
                                    href="#how-it-works"
                                    class="transition hover:text-brand-600"
                                >
                                    How It Works
                                </a>
                            </li>

                            <li>
                                <a
                                    href="#services"
                                    class="transition hover:text-brand-600"
                                >
                                    Product Groups
                                </a>
                            </li>

                            <li>
                                <a
                                    href="#about"
                                    class="transition hover:text-brand-600"
                                >
                                    About
                                </a>
                            </li>
                        </ul>
                    </div>

                    <div>
                        <p class="text-sm font-bold text-ink">
                            Account
                        </p>

                        <ul class="mt-4 space-y-2 text-sm text-ink-muted">
                            <li>
                                <a
                                    href="{{ route('login') }}"
                                    class="transition hover:text-brand-600"
                                >
                                    Log In
                                </a>
                            </li>

                            <li>
                                <a
                                    href="{{ route('register') }}"
                                    class="transition hover:text-brand-600"
                                >
                                    Sign Up
                                </a>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-12 flex flex-col gap-3 border-t border-line pt-8 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-ink-subtle">
                        &copy; {{ date('Y') }} MAXPORT. Hackathon prototype.
                    </p>

                    <p class="text-xs text-ink-subtle">
                        Classification results are not official customs rulings.
                    </p>
                </div>
            </div>
        </footer>
    </body>
</html>

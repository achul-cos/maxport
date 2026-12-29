@props(['showText' => true, 'tagline' => null, 'size' => 'md'])

@php
    // Aset SVG di public/logo: maxport-icon, maxport-wordmark, maxport-horizontal, maxport-square.
    [$height, $px, $wordHeight, $wordPx] = match ($size) {
        'sm' => ['h-8', 32, 'h-3.5', 14],
        'lg' => ['h-11', 44, 'h-5', 20],
        default => ['h-10', 40, 'h-4', 16],
    };

    $name = config('app.name', 'MAXPORT');
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 align-top']) }}>
    @if ($showText && ! $tagline)
        <img src="{{ asset('logo/maxport-horizontal.svg') }}" alt="{{ $name }}"
             width="{{ round($px * 1925 / 512) }}" height="{{ $px }}"
             class="{{ $height }} w-auto shrink-0">
    @else
        <img src="{{ asset('logo/maxport-icon.svg') }}" alt="{{ $showText ? '' : $name }}"
             width="{{ $px }}" height="{{ $px }}"
             class="{{ $height }} w-auto shrink-0">

        @if ($showText)
            <span>
                <img src="{{ asset('logo/maxport-wordmark.svg') }}" alt="{{ $name }}"
                     width="{{ round($wordPx * 1251.8 / 205.9) }}" height="{{ $wordPx }}"
                     class="{{ $wordHeight }} w-auto">
                <span class="mt-1 block text-xs font-medium leading-tight text-ink-muted">{{ $tagline }}</span>
            </span>
        @endif
    @endif
</span>

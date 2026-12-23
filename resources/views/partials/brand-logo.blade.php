@php
    // variant: 'full' (dark text, light backgrounds) | 'light' (white text, dark backgrounds) | 'mark' (emblem only)
    $variant = $variant ?? 'full';
    $height = (int) ($height ?? 32);
    $brandFile = match ($variant) {
        'mark' => 'yourturf-mark.svg',
        'light' => 'yourturf-logo-light.svg',
        default => 'yourturf-logo.svg',
    };
    // Lockup artwork is 227.44 x 64 units; the emblem is square.
    $brandWidth = $variant === 'mark' ? $height : (int) round($height * 227.44 / 64);
@endphp

<span class="yt-brand d-inline-flex align-items-center {{ $class ?? '' }}">
    <img src="{{ asset('images/' . $brandFile) }}?v=2" alt="YourTurf" width="{{ $brandWidth }}" height="{{ $height }}" class="yt-brand-img d-block flex-shrink-0" decoding="async">
</span>

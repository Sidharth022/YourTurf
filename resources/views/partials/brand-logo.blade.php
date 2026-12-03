@php
    $variant = $variant ?? 'full'; // 'full' | 'mark' | 'light'
    $height = $height ?? 32;
    $textClass = $variant === 'light' ? 'text-white' : 'text-dark';
    $accentColor = $variant === 'light' ? '#6EE7B7' : '#0F7B56';
@endphp

<span class="yt-brand d-inline-flex align-items-center gap-2 {{ $class ?? '' }}">
    <img src="{{ asset('images/yourturf-mark.svg') }}" alt="YourTurf Logo" height="{{ $height }}" width="{{ $height }}" class="d-block flex-shrink-0">
    @if ($variant !== 'mark')
        <span class="yt-wordmark fw-semibold {{ $textClass }}" style="letter-spacing: -0.025em; font-size: {{ $fontSize ?? '1.125rem' }}; line-height: 1;">
            Your<span style="color: {{ $accentColor }}; font-weight: 700;">Turf</span>
        </span>
    @endif
</span>

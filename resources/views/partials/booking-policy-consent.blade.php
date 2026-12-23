{{-- Consent line under booking CTAs. Expects $turf; optional $action ("continuing", "paying"). --}}
@php
    $consentOwner = $turf->owner;
    $consentArgs = fn (string $policy) => ['owner' => $consentOwner?->slug, 'policy' => $policy, 'venue' => $turf->slug];
@endphp
<p class="yt-booking-consent mb-0">
    <i class="bi bi-file-earmark-check me-1" aria-hidden="true"></i>
    By {{ $action ?? 'continuing' }}, you agree to
    @if ($consentOwner?->slug)
        {{ $consentOwner->business_name ?: $turf->name }}'s
        <a href="{{ route('venue.policy', $consentArgs('terms')) }}" target="_blank" rel="noopener">Terms</a>,
        <a href="{{ route('venue.policy', $consentArgs('privacy-policy')) }}" target="_blank" rel="noopener">Privacy Policy</a> and
        <a href="{{ route('venue.policy', $consentArgs('refund-policy')) }}" target="_blank" rel="noopener">Refund &amp; Return Policy</a>, and
    @endif
    the {{ setting('site_name', 'YourTurf') }} <a href="{{ route('legal.terms') }}" target="_blank" rel="noopener">Terms</a>.
</p>

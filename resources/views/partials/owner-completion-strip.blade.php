{{-- Small phones hide the sidebar, so owners see their setup progress here instead (not on the dashboard, which has the full checklist). --}}
@php
    $stripUser = auth()->user();
    $stripOwner = $stripUser?->isOwner() ? current_owner() : null;
    $stripCompletion = $stripOwner ? app(\App\Services\OwnerProfileCompletionService::class)->for($stripOwner) : null;
@endphp
@if ($stripCompletion && ! $stripCompletion['complete'] && ! request()->routeIs('owner.dashboard'))
    <a href="{{ route('owner.dashboard') }}#profile-completion" class="yt-completion-strip d-lg-none">
        <span>Profile <strong>{{ $stripCompletion['percent'] }}%</strong> complete — finish setup</span>
        <span class="yt-completion-bar" aria-hidden="true"><span style="width: {{ $stripCompletion['percent'] }}%"></span></span>
    </a>
@endif

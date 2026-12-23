{{-- Links to the owner-level policies of a venue. Expects $turf. --}}
@php $policyOwner = $turf->owner; @endphp
@if ($policyOwner && $policyOwner->slug)
    <nav class="yt-policy-links {{ $class ?? '' }}" aria-label="{{ $turf->name }} policies">
        @foreach (\App\Models\Owner::POLICIES as $policyKey => $policyMeta)
            <a href="{{ route('venue.policy', ['owner' => $policyOwner->slug, 'policy' => $policyKey, 'venue' => $turf->slug]) }}">{{ $policyMeta['title'] }}</a>
        @endforeach
    </nav>
@endif

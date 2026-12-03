@extends('layouts.dashboard')

@section('title', 'Saved Turfs')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Player Panel</a></li><li class="breadcrumb-item active">Saved Turfs</li></ol></nav>
            <h1 class="h3 mb-0">Saved Favourite Turfs</h1>
        </div>
        <a href="{{ route('turfs.index') }}" class="btn btn-primary btn-sm"><i class="bi bi-compass me-1"></i>Explore Venues</a>
    </div>

    @if ($turfs->isEmpty())
        <div class="card p-5 text-center">
            <h6 class="mb-1">No saved turfs yet</h6>
            <p class="small text-muted mb-3">Tap the heart icon on any approved turf to bookmark it here for quick access.</p>
            <div><a href="{{ route('turfs.index') }}" class="btn btn-primary btn-sm">Discover Sports Turfs</a></div>
        </div>
    @else
        <div class="row g-4">
            @foreach ($turfs as $turf)
                <div class="col-md-6 col-xl-4">
                    <div class="turf-card h-100 d-flex flex-column">
                        <div class="turf-photo-wrap">
                            <img src="{{ turf_photo_url($turf) }}" alt="{{ $turf->name }}">
                            <form method="POST" action="{{ route('customer.favourites.toggle', $turf) }}" class="position-absolute top-0 end-0 m-2">
                                @csrf
                                <button type="submit" class="btn btn-sm bg-white border shadow-sm" title="Remove from favourites">
                                    <i class="bi bi-heart-fill text-danger"></i>
                                </button>
                            </form>
                        </div>
                        <div class="card-body p-3 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                <h6 class="fw-semibold mb-0">
                                    <a href="{{ route('turfs.show', $turf) }}" class="text-dark">{{ $turf->name }}</a>
                                </h6>
                                <span class="small fw-semibold text-nowrap">
                                    <i class="bi bi-star-fill star-rating me-1"></i>
                                    {{ $turf->published_reviews_avg_rating ? number_format((float) $turf->published_reviews_avg_rating, 1) : 'New' }}
                                </span>
                            </div>
                            <p class="small text-muted mb-2">{{ $turf->address ?: $turf->city }} &bull; {{ $turf->city }}</p>
                            <div class="d-flex flex-wrap gap-1 mb-3">
                                @foreach (array_slice($turf->sports ?? [], 0, 3) as $sp)
                                    <span class="sport-badge">{{ $sp }}</span>
                                @endforeach
                            </div>
                            <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                <div class="turf-price">₹{{ number_format((float) $turf->base_rate_30min, 0) }} <small>/ 30m</small></div>
                                <a href="{{ route('turfs.show', $turf) }}" class="btn btn-outline-primary btn-sm">View Venue</a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($turfs->hasPages())
            <div class="mt-4">{{ $turfs->links() }}</div>
        @endif
    @endif
@endsection

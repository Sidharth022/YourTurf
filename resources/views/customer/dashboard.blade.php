@extends('layouts.dashboard')

@section('title', 'Player Dashboard')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item active">Player Panel</li></ol></nav>
            <h1 class="h3 mb-0">Welcome back, {{ $user->name }}</h1>
            <p class="small text-muted mb-0">
                Free Player Account &bull;
                {{ $user->preferred_city ? 'Preferred City: ' . $user->preferred_city : 'Explore approved cricket and football venues' }}
                {{ $user->preferred_sport ? ' • ' . $user->preferred_sport : '' }}
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('turfs.index') }}" class="btn btn-primary btn-sm">
                <i class="bi bi-compass me-1"></i>Explore Turfs
            </a>
            <a href="{{ route('customer.support.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-headset me-1"></i>Need Help
            </a>
        </div>
    </div>

    <!-- Clean KPI Strip -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Saved Turfs</div>
                        <div class="kpi-value">{{ $stats['favourites_count'] }}</div>
                        <small class="text-muted"><a href="{{ route('customer.favourites.index') }}">View saved &rarr;</a></small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-heart"></i></span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Reviews Written</div>
                        <div class="kpi-value">{{ $stats['reviews_count'] }}</div>
                        <small class="text-muted"><a href="{{ route('customer.reviews.index') }}">Manage reviews &rarr;</a></small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-star"></i></span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Open Support Tickets</div>
                        <div class="kpi-value">{{ $stats['open_tickets'] }}</div>
                        <small class="text-muted"><a href="{{ route('customer.support.index') }}">View tickets &rarr;</a></small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-chat-square-text"></i></span>
                </div>
            </div>
        </div>
        <div class="col-xl-3 col-6">
            <div class="card kpi-card h-100">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="kpi-label">Upcoming Matches</div>
                        <div class="kpi-value text-success">{{ $stats['upcoming_bookings'] ?? 0 }}</div>
                        <small class="text-muted"><a href="{{ route('customer.bookings.index') }}">My bookings ({{ $stats['total_bookings'] ?? 0 }}) &rarr;</a></small>
                    </div>
                    <span class="kpi-icon"><i class="bi bi-calendar2-check"></i></span>
                </div>
            </div>
        </div>
    </div>

    <!-- Saved Turfs & Recent Reviews / Support -->
    <div class="row g-4 mb-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Saved Favourite Turfs</span>
                    <a href="{{ route('customer.favourites.index') }}" class="small fw-medium">View all &rarr;</a>
                </div>
                <div class="card-body">
                    @if ($favouriteTurfs->isEmpty())
                        <div class="text-center py-4">
                            <p class="small text-muted mb-3">You haven't bookmarked any venues yet. Explore turfs to save your favourites.</p>
                            <a href="{{ route('turfs.index') }}" class="btn btn-outline-primary btn-sm">Explore Venues</a>
                        </div>
                    @else
                        <div class="row g-3">
                            @foreach ($favouriteTurfs as $turf)
                                <div class="col-md-6">
                                    <div class="border rounded-3 overflow-hidden h-100 d-flex flex-column">
                                        <div style="aspect-ratio: 16 / 9; background: #E5E7EB;">
                                            <img src="{{ turf_photo_url($turf) }}" alt="{{ $turf->name }}" class="w-100 h-100 object-fit-cover">
                                        </div>
                                        <div class="p-3 d-flex flex-column flex-grow-1">
                                            <div class="fw-semibold small mb-1">{{ $turf->name }}</div>
                                            <div class="text-muted mb-2" style="font-size: 0.78rem;">{{ $turf->city }} &bull; ₹{{ number_format((float) $turf->base_rate_30min, 0) }}/30m</div>
                                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                                <a href="{{ route('turfs.show', $turf) }}" class="btn btn-outline-primary btn-sm">Open Venue</a>
                                                <form method="POST" action="{{ route('customer.favourites.toggle', $turf) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-link text-danger p-0" title="Remove">
                                                        <i class="bi bi-heart-fill"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Support &amp; Recent Activity</span>
                    <a href="{{ route('customer.support.index') }}" class="small fw-medium">Support Center &rarr;</a>
                </div>
                <div class="card-body small">
                    <div class="p-3 rounded-2 bg-light border mb-3">
                        <div class="fw-semibold mb-1"><i class="bi bi-calendar2-check me-1 text-success"></i>30-Minute Slot Bookings</div>
                        <div class="text-muted">Online match reservations, live 24h slot grid, and match receipts will connect here in the upcoming Booking Module.</div>
                    </div>

                    <h6 class="text-muted text-uppercase fw-semibold mb-2" style="font-size: 0.72rem; letter-spacing: 0.04em;">Recent Support Tickets</h6>
                    @forelse ($recentTickets as $ticket)
                        <a href="{{ route('customer.support.show', $ticket) }}" class="d-flex justify-content-between align-items-center py-2 border-bottom text-dark">
                            <div>
                                <div class="fw-medium">{{ $ticket->subject }}</div>
                                <small class="text-muted">{{ $ticket->ticket_number }} &bull; {{ $ticket->category }}</small>
                            </div>
                            <span class="badge badge-{{ $ticket->status === 'open' ? 'pending' : ($ticket->status === 'in_progress' ? 'confirmed' : ($ticket->status === 'resolved' ? 'completed' : 'draft')) }}">
                                {{ ucfirst(str_replace('_', ' ', $ticket->status)) }}
                            </span>
                        </a>
                    @empty
                        <p class="text-muted mb-0">No support tickets submitted yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Recommended Venues -->
    @if ($recommendedTurfs->isNotEmpty())
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>Recommended Venues {{ $user->preferred_city ? 'near ' . $user->preferred_city : '' }}</span>
                <a href="{{ route('turfs.index') }}" class="small fw-medium">Browse all &rarr;</a>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($recommendedTurfs as $turf)
                        <div class="col-md-4">
                            <div class="turf-card h-100 d-flex flex-column">
                                <div class="turf-photo-wrap">
                                    <img src="{{ turf_photo_url($turf) }}" alt="{{ $turf->name }}">
                                </div>
                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-start mb-1">
                                        <h6 class="fw-semibold mb-0 small">{{ $turf->name }}</h6>
                                        <span class="small fw-semibold"><i class="bi bi-star-fill star-rating me-1"></i>{{ $turf->published_reviews_avg_rating ? number_format((float) $turf->published_reviews_avg_rating, 1) : 'New' }}</span>
                                    </div>
                                    <p class="text-muted small mb-3">{{ $turf->city }} &bull; ₹{{ number_format((float) $turf->base_rate_30min, 0) }}/30m</p>
                                    <div class="mt-auto d-flex justify-content-between align-items-center">
                                        <a href="{{ route('turfs.show', $turf) }}" class="btn btn-outline-primary btn-sm">View Venue</a>
                                        <form method="POST" action="{{ route('customer.favourites.toggle', $turf) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                <i class="bi {{ in_array($turf->id, $favouriteIds, true) ? 'bi-heart-fill text-danger' : 'bi-heart' }}"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif
@endsection

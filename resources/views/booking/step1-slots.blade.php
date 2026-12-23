@extends('layouts.frontend')

@section('title', 'Book ' . $turf->name)

@section('content')
    @php
        $minSlots = max(1, (int) ($turf->min_slots ?: 1));
        $defaultCategory = $turf->categories->first();
        $defaultSport = $defaultCategory?->name ?? ($turf->sports[0] ?? 'Cricket');
        $defaultMaxPlayers = $turf->maxPlayersForSport($defaultSport, $defaultCategory);
    @endphp

    <section class="py-4">
        <div class="container">
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb small mb-0">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('turfs.index') }}">Explore Turfs</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('turfs.show', $turf) }}">{{ $turf->name }}</a></li>
                    <li class="breadcrumb-item active">Book Slots</li>
                </ol>
            </nav>

            @include('booking.partials.stepper', ['activeStep' => 1])

            <form method="POST" action="{{ route('turfs.book.hold', $turf) }}" id="bookingFlowForm">
                @csrf
                <div id="bookingFlowApp"
                     data-availability-url="{{ route('turfs.availability', $turf) }}"
                     data-min-slots="{{ $minSlots }}"
                     data-initial-slots='@json($slotPayload["slots"] ?? [])'>

                    <input type="hidden" name="booking_date" id="bookingDateHidden" value="{{ $selectedDate->toDateString() }}">
                    <input type="hidden" name="sport_name" id="bookingSportHidden" value="{{ $defaultSport }}">
                    <div id="selectedSlotHiddenInputs"></div>

                    <div class="row g-4">
                        <div class="col-lg-8">
                            <!-- STEP 1: Venue Header, Facilities & Interactive Date Calendar -->
                            <div class="card p-4 mb-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-3">
                                    <div>
                                        <span class="badge bg-success bg-opacity-10 text-success mb-2">{{ $turf->ground_type }} &bull; {{ $turf->city }}</span>
                                        <h1 class="h3 fw-bold mb-1">{{ $turf->name }}</h1>
                                        <p class="small text-muted mb-0">{{ $turf->address ?: $turf->city }}</p>
                                    </div>
                                    <div class="text-md-end">
                                        <div class="small text-muted">Base Rate</div>
                                        <div class="h5 fw-bold text-success mb-0">₹{{ number_format((float) $turf->base_rate_30min, 0) }} <small class="text-muted fw-normal">/ 30m unit</small></div>
                                    </div>
                                </div>

                                @if ($turf->amenities)
                                    <div class="d-flex flex-wrap gap-1 mb-3 pb-3 border-bottom">
                                        @foreach ($turf->amenities as $am)
                                            <span class="amenity-badge">{{ $am }}</span>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="row g-3 small mb-3">
                                    @if ($turf->categories->isNotEmpty())
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold">Sport / Category</label>
                                            <select name="turf_category_id" id="bookingCategorySelect" class="form-select form-select-sm">
                                                @foreach ($turf->categories as $cat)
                                                    <option value="{{ $cat->id }}"
                                                            data-name="{{ $cat->name }}"
                                                            data-max-players="{{ $turf->maxPlayersForSport($cat->name, $cat) }}">
                                                        {{ $cat->name }} (Max {{ $turf->maxPlayersForSport($cat->name, $cat) }} players)
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    @if ($turf->grounds->isNotEmpty())
                                        <div class="col-md-4">
                                            <label class="form-label fw-semibold">Ground / Pitch</label>
                                            <select name="ground_id" id="bookingGroundSelect" class="form-select form-select-sm">
                                                @foreach ($turf->grounds as $ground)
                                                    <option value="{{ $ground->id }}" @selected($groundId == $ground->id)>{{ $ground->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    @endif

                                    <div class="col-md-4">
                                        <label class="form-label fw-semibold">Players (Max <span id="sportMaxPlayerLabel">{{ $defaultMaxPlayers }}</span>)</label>
                                        <input type="number" name="player_count" id="bookingPlayerCount" class="form-control form-control-sm" min="1" max="{{ $defaultMaxPlayers }}" value="{{ min(12, $defaultMaxPlayers) }}">
                                    </div>
                                </div>

                                <!-- Interactive Calendar Strip & Picker -->
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <label class="form-label fw-semibold small mb-0">Step 1: Choose Preferred Date</label>
                                    <input type="date" id="bookingDateInput" class="form-control form-control-sm" style="width:165px;"
                                           min="{{ now()->toDateString() }}"
                                           max="{{ now()->addDays(max(7, (int) ($turf->max_advance_days ?: 30)))->toDateString() }}"
                                           value="{{ $selectedDate->toDateString() }}">
                                </div>

                                <div class="date-strip pb-2">
                                    @foreach ($calendar as $day)
                                        @php
                                            $isCurrent = $day['date'] === $selectedDate->toDateString();
                                            $isClosed = $day['status'] !== 'open';
                                        @endphp
                                        <button type="button"
                                                class="date-pill {{ $isCurrent ? 'active' : '' }} {{ $isClosed ? 'closed' : '' }}"
                                                data-date="{{ $day['date'] }}"
                                                @disabled($isClosed)
                                                title="{{ $isClosed ? ($day['reason'] ?? 'Closed') : 'Available' }}">
                                            <span class="day-name">{{ $day['day_label'] }}</span>
                                            <span class="day-num">{{ $day['num'] }}</span>
                                            <span class="day-month">{{ $isClosed ? 'Closed' : $day['month'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>

                            <!-- STEP 2: Visual Movie-Seat Interactive Slot Picker -->
                            <div class="card p-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                    <div>
                                        <h2 class="h5 fw-bold mb-0">Step 2: Select Time Slots</h2>
                                        <div class="small text-muted">Click slots to select or uncheck. Multi-slot range must be continuous.</div>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <button type="button" id="clearSlotsBtn" class="btn btn-outline-secondary btn-sm d-none">
                                            <i class="bi bi-x-circle me-1"></i>Clear
                                        </button>
                                        <span class="badge bg-success bg-opacity-10 text-success px-3 py-2" id="slotDurationInfo">
                                            {{ $turf->slotDurationLabel() }} slots
                                        </span>
                                    </div>
                                </div>

                                <!-- Status Legend -->
                                <div class="d-flex flex-wrap gap-3 small mb-3 p-2 px-3 rounded-3 bg-light border">
                                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-white text-dark border">&nbsp;&nbsp;</span> Available</span>
                                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-success">&nbsp;&nbsp;</span> Selected</span>
                                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-danger bg-opacity-25 text-danger">&nbsp;&nbsp;</span> Booked</span>
                                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-warning bg-opacity-25 text-dark">&nbsp;&nbsp;</span> Held</span>
                                    <span class="d-inline-flex align-items-center gap-1"><span class="badge bg-secondary bg-opacity-25 text-secondary">&nbsp;&nbsp;</span> Blocked</span>
                                </div>

                                <div id="venueClosedAlert" class="alert alert-warning small {{ ($slotPayload['is_open'] ?? true) ? 'd-none' : '' }}">
                                    Venue closed on this date: {{ $slotPayload['closed_reason'] ?? 'Unavailable' }}
                                </div>

                                <div id="customerSlotGrid" class="slot-grid"></div>
                            </div>
                        </div>

                        <!-- Right Summary Rail -->
                        <div class="col-lg-4">
                            <div class="card p-4 sticky-top" style="top:84px;">
                                <div class="small fw-semibold text-uppercase text-muted mb-2">Live Booking Summary</div>
                                <h5 class="fw-bold mb-3">{{ $turf->name }}</h5>

                                <div class="small d-grid gap-2 mb-3 pb-3 border-bottom">
                                    <div class="d-flex justify-content-between"><span class="text-muted">Date:</span><strong id="summaryDateText">{{ $selectedDate->toDateString() }}</strong></div>
                                    <div class="d-flex justify-content-between"><span class="text-muted">Selected Timing:</span><strong id="summaryTimingText" class="text-end">Select slot(s)</strong></div>
                                    <div class="d-flex justify-content-between"><span class="text-muted">Slots Chosen:</span><strong id="summarySlotCount">0 slot(s)</strong></div>
                                    <div class="d-flex justify-content-between"><span class="text-muted">Total Duration:</span><strong id="summaryDurationText">0 mins</strong></div>
                                    <div class="d-flex justify-content-between"><span class="text-muted">Minimum Required:</span><strong>{{ $minSlots }} slot(s)</strong></div>
                                </div>

                                <div class="d-flex justify-content-between align-items-baseline mb-3">
                                    <span class="fw-semibold">Slots Subtotal</span>
                                    <span class="h4 fw-bold text-success mb-0">₹<span id="summaryTotalPrice">0</span></span>
                                </div>

                                <button type="submit" id="holdSlotsBtn" class="btn btn-primary w-100 py-2" disabled>
                                    Hold Slots &amp; Continue <i class="bi bi-arrow-right ms-1"></i>
                                </button>
                                @include('partials.booking-policy-consent', ['turf' => $turf, 'action' => 'holding slots'])

                                @guest
                                    <div class="alert alert-light border small mt-3 mb-0">
                                        <i class="bi bi-shield-lock me-1 text-success"></i>You'll be asked to <a href="{{ route('login') }}" class="fw-semibold">sign in as a customer</a> to lock slots for {{ $turf->hold_minutes ?: 10 }} minutes.
                                    </div>
                                @elseif (! auth()->user()->isCustomer())
                                    <div class="alert alert-warning small mt-3 mb-0">
                                        <div class="fw-semibold mb-1">
                                            <i class="bi bi-exclamation-triangle me-1"></i>Signed in as {{ ucfirst(auth()->user()->role) }}
                                        </div>
                                        <p class="mb-2">Online customer slot checkout requires a <strong>Customer</strong> account.</p>
                                        <div class="d-grid gap-2">
                                            @if (auth()->user()->isOwner() && (int) current_owner()?->id === (int) $turf->owner_id)
                                                <a href="{{ route('owner.bookings.create', ['turf_id' => $turf->id]) }}" class="btn btn-sm btn-dark">
                                                    <i class="bi bi-calendar-plus me-1"></i>Create Walk-in Booking Instead
                                                </a>
                                            @endif
                                            <button type="submit" form="switchCustomerLogoutForm" class="btn btn-sm btn-outline-dark">
                                                <i class="bi bi-box-arrow-right me-1"></i>Sign Out to Book as Customer
                                            </button>
                                        </div>
                                    </div>
                                @else
                                    <p class="small text-muted mt-3 mb-0">
                                        <i class="bi bi-clock-history me-1 text-success"></i>Selected slots are temporarily locked for <strong>{{ $turf->hold_minutes ?: 10 }} minutes</strong> during checkout.
                                    </p>
                                @endguest

                                @if ($addons->isNotEmpty())
                                    <div class="mt-3 pt-3 border-top small">
                                        <div class="fw-semibold mb-1">Optional Extras Available Next Step:</div>
                                        <div class="text-muted">{{ $addons->pluck('name')->take(3)->implode(', ') }}{{ $addons->count() > 3 ? '...' : '' }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            @if (auth()->check() && ! auth()->user()->isCustomer())
                <form id="switchCustomerLogoutForm" method="POST" action="{{ route('logout') }}" class="d-none">
                    @csrf
                </form>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/booking-flow.js') }}"></script>
@endpush

@extends('layouts.dashboard')

@section('title', 'Page Customization — ' . $turf->name)

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('owner.turfs.index') }}">My Turfs</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('owner.turfs.show', $turf) }}">{{ $turf->name }}</a></li>
                    <li class="breadcrumb-item active">Page Customization</li>
                </ol>
            </nav>
            <h1 class="h3 mb-0">Microsite Page Customization</h1>
            <p class="small text-muted mb-0">Customize banner hero, logo, theme colors, portfolio gallery, contact location, and social links for <strong>{{ $turf->name }}</strong>.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('turfs.show', $turf) }}" target="_blank" class="btn btn-outline-success btn-sm">
                <i class="bi bi-box-arrow-up-right me-1"></i>Preview Live Microsite
            </a>
            <a href="{{ route('owner.turfs.show', $turf) }}" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left me-1"></i>Back to Turf
            </a>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-palette text-success me-2"></i>Microsite Design, Media &amp; Contact Settings</span>
                    <span class="badge bg-light text-dark border">Slug: {{ $turf->slug }}</span>
                </div>
                <form method="POST" action="{{ route('owner.turfs.customize.update', $turf) }}" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <div class="card-body">
                        @include('owner.turfs._customization_fields', ['turf' => $turf, 'owner' => $owner])
                    </div>
                    <div class="card-footer d-flex justify-content-between align-items-center">
                        <span class="small text-muted">Changes apply immediately on your public venue landing page.</span>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check2-circle me-1"></i>Save Page Customization
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-3">
            <div class="card mb-4">
                <div class="card-header"><i class="bi bi-layout-text-window-reverse text-success me-2"></i>Microsite Section Flow</div>
                <div class="card-body small d-grid gap-2">
                    <div class="border rounded p-2 bg-light"><strong>1. Fixed Header:</strong> Logo + Smooth Section Nav + Book CTA</div>
                    <div class="border rounded p-2 bg-light"><strong>2. Banner:</strong> Custom Title, Subtitle &amp; Hero Image</div>
                    <div class="border rounded p-2 bg-light"><strong>3. Booking &amp; Venue:</strong> Venue Info + Sticky Pricing Sidebar</div>
                    <div class="border rounded p-2 bg-light"><strong>4. Services:</strong> Published Turf Packages</div>
                    <div class="border rounded p-2 bg-light"><strong>5. Portfolio:</strong> LightGallery Fullscreen Showcase</div>
                    <div class="border rounded p-2 bg-light"><strong>6. Contact:</strong> Enquiry Form + Map + Social Links</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><i class="bi bi-envelope-paper text-success me-2"></i>Recent Enquiries ({{ $turf->inquiries->count() }})</div>
                <div class="card-body small">
                    @forelse ($turf->inquiries->take(4) as $inq)
                        <div class="{{ !$loop->last ? 'pb-2 mb-2 border-bottom' : '' }}">
                            <div class="fw-semibold">{{ $inq->name }}</div>
                            <div class="text-muted text-truncate">{{ $inq->message }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">{{ $inq->email }} &bull; {{ $inq->created_at?->diffForHumans() }}</div>
                        </div>
                    @empty
                        <p class="text-muted mb-0">Visitor messages submitted on the Contact form appear here.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

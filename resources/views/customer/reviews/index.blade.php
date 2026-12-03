@extends('layouts.dashboard')

@section('title', 'Reviews & Ratings')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('customer.dashboard') }}">Player Panel</a></li><li class="breadcrumb-item active">Reviews</li></ol></nav>
            <h1 class="h3 mb-0">Turf Reviews &amp; Ratings</h1>
        </div>
        @if ($approvedTurfs->isNotEmpty())
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#writeReviewModal">
                <i class="bi bi-plus-lg me-1"></i>Write Review
            </button>
        @endif
    </div>

    <!-- Venues Awaiting Your Review -->
    @if ($unreviewedTurfs->isNotEmpty())
        <div class="card mb-4">
            <div class="card-header">Share Experience for Venues You Haven't Reviewed</div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ($unreviewedTurfs->take(2) as $turf)
                        <div class="col-md-6">
                            <div class="border rounded-3 p-3 h-100 bg-light">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="mb-0 fw-semibold">{{ $turf->name }}</h6>
                                        <small class="text-muted">{{ $turf->city }} &bull; {{ $turf->ground_type }}</small>
                                    </div>
                                    <span class="badge badge-pending">Unreviewed</span>
                                </div>
                                <form method="POST" action="{{ route('customer.reviews.store') }}">
                                    @csrf
                                    <input type="hidden" name="turf_id" value="{{ $turf->id }}">
                                    <input type="hidden" name="rating" value="5" class="rating-hidden-input">
                                    <div class="star-selector mb-2" data-rating="5">
                                        @for ($s = 1; $s <= 5; $s++)
                                            <button type="button" class="star-btn active" data-val="{{ $s }}"><i class="bi bi-star-fill"></i></button>
                                        @endfor
                                    </div>
                                    <input type="text" name="title" class="form-control form-control-sm mb-2" placeholder="Headline (optional, e.g. Great floodlights!)">
                                    <textarea name="comment" class="form-control form-control-sm mb-2" rows="2" placeholder="Describe pitch quality, lighting, and facilities (min 10 chars)..." required></textarea>
                                    <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endif

    <!-- Submitted Reviews -->
    <div class="card">
        <div class="card-header">My Published Reviews ({{ $reviews->total() }})</div>
        <div class="table-responsive">
            <table class="table table-turfsaas mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Turf Venue</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td class="fw-semibold">
                                @if ($review->turf)
                                    <a href="{{ route('turfs.show', $review->turf) }}" class="text-dark">{{ $review->turf->name }}</a>
                                @else
                                    Venue Removed
                                @endif
                            </td>
                            <td class="text-nowrap star-rating">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i class="bi {{ $i <= $review->rating ? 'bi-star-fill' : 'bi-star text-muted' }}"></i>
                                @endfor
                            </td>
                            <td class="small">
                                @if ($review->title)
                                    <div class="fw-semibold">{{ $review->title }}</div>
                                @endif
                                <div class="text-secondary">{{ $review->comment }}</div>
                            </td>
                            <td class="small text-muted">{{ $review->match_date?->format('d M Y') ?? $review->created_at?->format('d M Y') }}</td>
                            <td><span class="badge badge-active">{{ ucfirst($review->status) }}</span></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editReviewModal{{ $review->id }}">Edit</button>
                                <form method="POST" action="{{ route('customer.reviews.destroy', $review) }}" class="d-inline" onsubmit="return confirm('Delete this review?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">You haven't submitted any turf reviews yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($reviews->hasPages())
            <div class="card-footer">{{ $reviews->links() }}</div>
        @endif
    </div>

    <!-- Write New Review Modal -->
    <div class="modal fade" id="writeReviewModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header"><h6 class="modal-title fw-semibold mb-0">Write a Venue Review</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" action="{{ route('customer.reviews.store') }}">
                    @csrf
                    <div class="modal-body small">
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Select Turf *</label>
                            <select name="turf_id" class="form-select form-select-sm" required>
                                @foreach ($approvedTurfs as $t)
                                    <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->city }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label fw-semibold">Rating *</label>
                                <select name="rating" class="form-select form-select-sm" required>
                                    @foreach ([5 => '5 Stars — Excellent', 4 => '4 Stars — Very Good', 3 => '3 Stars — Average', 2 => '2 Stars — Fair', 1 => '1 Star — Poor'] as $val => $lbl)
                                        <option value="{{ $val }}">{{ $lbl }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Date Played</label>
                                <input type="date" name="match_date" class="form-control form-control-sm" max="{{ now()->toDateString() }}">
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label fw-semibold">Headline</label>
                            <input type="text" name="title" class="form-control form-control-sm" placeholder="Clean artificial pitch">
                        </div>
                        <div>
                            <label class="form-label fw-semibold">Your Review *</label>
                            <textarea name="comment" class="form-control form-control-sm" rows="3" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Publish Review</button></div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Review Modals -->
    @foreach ($reviews as $review)
        <div class="modal fade" id="editReviewModal{{ $review->id }}" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header"><h6 class="modal-title fw-semibold mb-0">Edit Review</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                    <form method="POST" action="{{ route('customer.reviews.update', $review) }}">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="turf_id" value="{{ $review->turf_id }}">
                        <div class="modal-body small">
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Rating</label>
                                <select name="rating" class="form-select form-select-sm">
                                    @for ($r = 5; $r >= 1; $r--)
                                        <option value="{{ $r }}" @selected((int) $review->rating === $r)>{{ $r }} Star{{ $r > 1 ? 's' : '' }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold">Headline</label>
                                <input type="text" name="title" class="form-control form-control-sm" value="{{ $review->title }}">
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Comment *</label>
                                <textarea name="comment" class="form-control form-control-sm" rows="3" required>{{ $review->comment }}</textarea>
                            </div>
                        </div>
                        <div class="modal-footer"><button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary btn-sm">Update Review</button></div>
                    </form>
                </div>
            </div>
        </div>
    @endforeach
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.star-selector').forEach(function (group) {
        const form = group.closest('form');
        const hiddenInput = form ? form.querySelector('.rating-hidden-input') : null;
        const buttons = group.querySelectorAll('.star-btn');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const val = parseInt(this.getAttribute('data-val'), 10);
                if (hiddenInput) hiddenInput.value = String(val);
                buttons.forEach(function (b) {
                    b.classList.toggle('active', parseInt(b.getAttribute('data-val'), 10) <= val);
                });
            });
        });
    });
});
</script>
@endpush

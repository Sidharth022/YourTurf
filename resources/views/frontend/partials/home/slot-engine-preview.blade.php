<div class="yt-mock-window">
    <div class="yt-mock-chrome">
        <div class="yt-mock-dots"><span></span><span></span><span></span></div>
        <div class="yt-mock-url">Live Slot Availability &bull; 24h Calendar</div>
        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Interactive Preview</span>
    </div>
    <div class="yt-mock-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 pb-2 border-bottom">
            <div>
                <div class="fw-semibold text-dark small">24-Hour Slot Matrix &bull; Sample Pitch</div>
                <div class="text-muted" style="font-size: 0.78rem;">Click consecutive evening slots to preview live calculation</div>
            </div>
            <span class="badge bg-light text-dark border">30-Min Interval</span>
        </div>

        <div class="yt-demo-slots mb-3" id="homeDemoSlots">
            <button type="button" class="yt-demo-slot" data-rate="400">
                <div class="fw-semibold small text-dark">17:30 – 18:00</div>
                <div class="text-muted" style="font-size: 0.75rem;">₹400 &bull; Base</div>
            </button>
            <button type="button" class="yt-demo-slot is-selected" data-rate="600">
                <div class="fw-semibold small text-dark">18:00 – 18:30</div>
                <div class="text-muted" style="font-size: 0.75rem;">₹600 &bull; Peak</div>
            </button>
            <button type="button" class="yt-demo-slot is-selected" data-rate="600">
                <div class="fw-semibold small text-dark">18:30 – 19:00</div>
                <div class="text-muted" style="font-size: 0.75rem;">₹600 &bull; Peak</div>
            </button>
            <button type="button" class="yt-demo-slot" data-rate="600">
                <div class="fw-semibold small text-dark">19:00 – 19:30</div>
                <div class="text-muted" style="font-size: 0.75rem;">₹600 &bull; Peak</div>
            </button>
            <button type="button" class="yt-demo-slot is-booked" disabled>
                <div class="fw-semibold small text-dark">19:30 – 20:00</div>
                <div class="text-muted" style="font-size: 0.75rem;">Booked</div>
            </button>
            <button type="button" class="yt-demo-slot" data-rate="600">
                <div class="fw-semibold small text-dark">20:00 – 20:30</div>
                <div class="text-muted" style="font-size: 0.75rem;">₹600 &bull; Peak</div>
            </button>
        </div>

        <div class="bg-light border rounded-3 p-3 d-flex flex-wrap justify-content-between align-items-center gap-3 small">
            <div>
                <div class="text-muted">Selected Window</div>
                <div class="fw-semibold text-dark" id="homeDemoSummary">2 slots (60 mins)</div>
            </div>
            <div>
                <div class="text-muted">10% On-Arrival Deposit</div>
                <div class="fw-bold text-primary" id="homeDemoDeposit">₹120 online token</div>
            </div>
            <div class="text-end">
                <div class="text-muted">Sample Subtotal</div>
                <div class="h5 fw-bold text-success mb-0" id="homeDemoTotal">₹1,200</div>
            </div>
        </div>
    </div>
</div>

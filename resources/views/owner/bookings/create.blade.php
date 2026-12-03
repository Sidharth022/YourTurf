@extends('layouts.dashboard')

@section('title', 'Manual / Walk-in Booking')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb mb-1 small"><li class="breadcrumb-item"><a href="{{ route('owner.dashboard') }}">Dashboard</a></li><li class="breadcrumb-item"><a href="{{ route('owner.bookings.index') }}">Bookings</a></li><li class="breadcrumb-item active">Walk-in / Manual Booking</li></ol></nav>
            <h1 class="h3 mb-0">Create Manual / Walk-in Booking</h1>
            <p class="small text-muted mb-0">Select venue, date, and contiguous time slots. Customer-facing slot availability locks immediately.</p>
        </div>
        <a href="{{ route('owner.bookings.index') }}" class="btn btn-outline-secondary btn-sm">Back to Bookings</a>
    </div>

    @if ($turfs->isEmpty())
        <div class="alert alert-warning">Please create at least one turf in <a href="{{ route('owner.turfs.wizard.create') }}">Turf Setup Wizard</a> before creating bookings.</div>
    @else
        <form method="POST" action="{{ route('owner.bookings.store') }}" id="manualBookingForm">
            @csrf
            <div class="row g-4">
                <div class="col-lg-8">
                    <!-- Venue & Date Picker -->
                    <div class="card mb-4">
                        <div class="card-header"><i class="bi bi-calendar-event text-success me-2"></i>1. Venue, Ground &amp; Date</div>
                        <div class="card-body small row g-3">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold">Turf Venue *</label>
                                <select name="turf_id" id="manualTurfSelect" class="form-select" required>
                                    @foreach ($turfs as $turf)
                                        <option value="{{ $turf->id }}"
                                                data-interval="{{ $turf->slotDurationLabel() }}"
                                                data-grounds='@json($turf->grounds->map(fn($g) => ["id" => $g->id, "name" => $g->name]))'
                                                @selected(old('turf_id', $selectedTurf?->id) == $turf->id)>
                                            {{ $turf->name }} ({{ $turf->slotDurationLabel() }} slots)
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">Ground / Court</label>
                                <select name="ground_id" id="manualGroundSelect" class="form-select">
                                    <option value="">Entire Venue / Main Court</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold">Booking Date *</label>
                                <input type="date" name="booking_date" id="manualDateInput" class="form-control" value="{{ old('booking_date', $selectedDate) }}" required>
                            </div>
                        </div>
                    </div>

                    <!-- Live Movie-Seat Slot Picker -->
                    <div class="card mb-4">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-grid-3x3-gap text-success me-2"></i>2. Select Consecutive Time Slots</span>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" id="manualClearSlotsBtn" class="btn btn-outline-secondary btn-sm d-none">Clear</button>
                                <span class="badge bg-success bg-opacity-10 text-success" id="manualSlotDurationBadge">Loading schedule...</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-wrap gap-3 small mb-3 text-muted">
                                <span><span class="badge bg-light text-dark border">&nbsp;&nbsp;</span> Available</span>
                                <span><span class="badge bg-success">&nbsp;&nbsp;</span> Selected</span>
                                <span><span class="badge bg-danger bg-opacity-25 text-danger">&nbsp;&nbsp;</span> Booked / Held</span>
                                <span><span class="badge bg-warning bg-opacity-25 text-dark">&nbsp;&nbsp;</span> Blocked</span>
                            </div>
                            <div id="manualSlotGrid" class="slot-grid"></div>
                            <div id="manualSlotStatusMsg" class="small text-muted mt-2"></div>
                            <div id="manualSelectedInputs"></div>
                        </div>
                    </div>

                    <!-- Add-ons -->
                    @if ($addons->isNotEmpty())
                        <div class="card mb-4">
                            <div class="card-header"><i class="bi bi-bag-plus text-success me-2"></i>3. Optional Paid Add-ons</div>
                            <div class="card-body small row g-2">
                                @foreach ($addons as $addon)
                                    <div class="col-md-6">
                                        <div class="border rounded-3 p-2 d-flex justify-content-between align-items-center h-100">
                                            <div>
                                                <div class="fw-semibold">{{ $addon->name }}</div>
                                                <div class="text-muted">₹{{ number_format((float) $addon->price, 0) }} ({{ str_replace('_', ' ', $addon->pricing_type) }})</div>
                                            </div>
                                            <input type="number" name="addons[{{ $addon->id }}]" value="0" min="0" max="{{ $addon->max_quantity }}"
                                                   data-addon-price="{{ (float) $addon->price }}"
                                                   data-addon-type="{{ $addon->pricing_type }}"
                                                   class="form-control form-control-sm manual-addon-qty" style="width:70px;">
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Right Column: Customer Details & Offline Payment -->
                <div class="col-lg-4">
                    <div class="card sticky-top" style="top:1rem;">
                        <div class="card-header"><i class="bi bi-person-check text-success me-2"></i>Customer &amp; Payment</div>
                        <div class="card-body small d-grid gap-2">
                            <div>
                                <label class="form-label fw-semibold">Customer Name *</label>
                                <input type="text" name="customer_name" class="form-control" value="{{ old('customer_name') }}" placeholder="Player or Team Captain" required>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Phone Number *</label>
                                <input type="text" name="customer_phone" class="form-control" value="{{ old('customer_phone') }}" placeholder="+91 9876543210" required>
                            </div>
                            <div class="row g-2">
                                <div class="col-7">
                                    <label class="form-label fw-semibold">Email (Optional)</label>
                                    <input type="email" name="customer_email" class="form-control" value="{{ old('customer_email') }}">
                                </div>
                                <div class="col-5">
                                    <label class="form-label fw-semibold">Players</label>
                                    <input type="number" name="player_count" id="manualPlayerCount" class="form-control" min="1" max="200" value="{{ old('player_count', 12) }}">
                                </div>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Payment Status *</label>
                                <select name="manual_payment_status" class="form-select">
                                    <option value="paid_offline">Full Paid Offline (Confirmed)</option>
                                    <option value="partial_offline">50% Advance Paid (Confirmed)</option>
                                    <option value="unpaid">Pay Later at Turf (Pending)</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Collection Method</label>
                                <select name="manual_payment_method" class="form-select">
                                    <option value="offline_cash">Cash</option>
                                    <option value="offline_upi">Desk UPI QR</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                </select>
                            </div>
                            <div>
                                <label class="form-label fw-semibold">Notes</label>
                                <textarea name="notes" rows="2" class="form-control" placeholder="Walk-in desk booking remarks"></textarea>
                            </div>

                            <hr class="my-2">
                            <div class="d-flex justify-content-between"><span class="text-muted">Selected Slots:</span><strong id="manualSummaryCount">0</strong></div>
                            <div class="d-flex justify-content-between"><span class="text-muted">Duration:</span><strong id="manualSummaryDuration">—</strong></div>
                            <div class="d-flex justify-content-between"><span class="text-muted">Slot Charges:</span><strong>₹<span id="manualSummarySlotTotal">0</span></strong></div>
                            <div class="d-flex justify-content-between"><span class="text-muted">Add-ons:</span><strong>₹<span id="manualSummaryAddonTotal">0</span></strong></div>
                            <div class="d-flex justify-content-between fs-6 pt-2 border-top"><span class="fw-bold">Total:</span><strong class="text-success">₹<span id="manualSummaryGrandTotal">0</span></strong></div>

                            <button type="submit" id="manualSubmitBtn" class="btn btn-primary w-100 mt-2" disabled>Confirm &amp; Lock Slots</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const turfSelect = document.getElementById('manualTurfSelect');
            const groundSelect = document.getElementById('manualGroundSelect');
            const dateInput = document.getElementById('manualDateInput');
            const gridEl = document.getElementById('manualSlotGrid');
            const statusMsgEl = document.getElementById('manualSlotStatusMsg');
            const durationBadge = document.getElementById('manualSlotDurationBadge');
            const inputsWrap = document.getElementById('manualSelectedInputs');
            const submitBtn = document.getElementById('manualSubmitBtn');
            const addonInputs = document.querySelectorAll('.manual-addon-qty');
            const playerInput = document.getElementById('manualPlayerCount');

            if (!turfSelect || !gridEl) return;

            let slotsData = [];
            let selectedKeys = [];

            function syncGrounds() {
                const opt = turfSelect.options[turfSelect.selectedIndex];
                const grounds = JSON.parse(opt?.dataset.grounds || '[]');
                groundSelect.innerHTML = '<option value="">Entire Venue / Main Court</option>';
                grounds.forEach(g => {
                    const o = document.createElement('option');
                    o.value = g.id;
                    o.textContent = g.name;
                    groundSelect.appendChild(o);
                });
            }

            async function loadSlots() {
                gridEl.innerHTML = '<div class="text-muted small py-3">Loading available slots...</div>';
                selectedKeys = [];
                renderSummary();

                const url = new URL(@json(route('owner.bookings.slots')));
                url.searchParams.set('turf_id', turfSelect.value);
                url.searchParams.set('date', dateInput.value);
                if (groundSelect.value) url.searchParams.set('ground_id', groundSelect.value);

                const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
                const payload = await res.json();

                durationBadge.textContent = (payload.slot_duration_label || '30 minutes') + ' slots';
                slotsData = payload.slots || [];

                if (!payload.is_open) {
                    gridEl.innerHTML = '';
                    statusMsgEl.textContent = 'Venue closed on this date: ' + (payload.closed_reason || 'Closed');
                    return;
                }

                statusMsgEl.textContent = slotsData.length ? 'Click one or multiple consecutive slots.' : 'No slots configured.';
                renderGrid();
            }

            function renderGrid() {
                gridEl.innerHTML = '';
                slotsData.forEach((slot, idx) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    const isSelected = selectedKeys.includes(slot.slot_key);
                    let cls = 'slot-btn ';
                    if (isSelected) cls += 'slot-selected';
                    else if (slot.status === 'booked') cls += 'slot-booked';
                    else if (slot.status === 'held') cls += 'slot-held';
                    else if (slot.status === 'blocked') cls += 'slot-blocked';
                    else if (slot.status === 'past') cls += 'slot-past';
                    else cls += 'slot-available';

                    btn.className = cls;
                    btn.disabled = !slot.is_selectable;
                    btn.title = slot.label + ' • ₹' + Number(slot.rate).toFixed(0) + ' (' + slot.rate_tier + ')';
                    btn.innerHTML = '<div class="slot-time">' + slot.label + '</div>'
                        + '<div class="slot-meta">' + (isSelected ? '✓ ₹' + Number(slot.rate).toLocaleString('en-IN') : (slot.is_selectable ? '₹' + Number(slot.rate).toLocaleString('en-IN') : (slot.status === 'booked' ? 'Booked' : 'Blocked'))) + '</div>';

                    if (slot.is_selectable) {
                        btn.addEventListener('click', () => handleSlotClick(idx));
                    }
                    gridEl.appendChild(btn);
                });
            }

            function handleSlotClick(clickedIdx) {
                const clicked = slotsData[clickedIdx];
                if (!clicked || !clicked.is_selectable) return;

                if (selectedKeys.includes(clicked.slot_key)) {
                    if (selectedKeys.length === 1) {
                        selectedKeys = [];
                    } else {
                        const indices = selectedKeys.map(k => slotsData.findIndex(s => s.slot_key === k)).filter(i => i >= 0).sort((a, b) => a - b);
                        const minIdx = indices[0];
                        const maxIdx = indices[indices.length - 1];
                        if (clickedIdx === minIdx) {
                            selectedKeys = indices.slice(1).map(i => slotsData[i].slot_key);
                        } else if (clickedIdx === maxIdx) {
                            selectedKeys = indices.slice(0, -1).map(i => slotsData[i].slot_key);
                        } else {
                            selectedKeys = indices.filter(i => i < clickedIdx).map(i => slotsData[i].slot_key);
                        }
                    }
                    renderGrid();
                    renderSummary();
                    return;
                }

                if (selectedKeys.length === 0) {
                    selectedKeys = [clicked.slot_key];
                } else {
                    const currentIndices = selectedKeys.map(k => slotsData.findIndex(s => s.slot_key === k)).filter(i => i >= 0);
                    const minIdx = Math.min(...currentIndices, clickedIdx);
                    const maxIdx = Math.max(...currentIndices, clickedIdx);

                    const nextRange = [];
                    for (let i = minIdx; i <= maxIdx; i++) {
                        if (!slotsData[i] || !slotsData[i].is_selectable) {
                            selectedKeys = [clicked.slot_key];
                            renderGrid();
                            renderSummary();
                            return;
                        }
                        nextRange.push(slotsData[i].slot_key);
                    }
                    selectedKeys = nextRange;
                }

                renderGrid();
                renderSummary();
            }

            const manualClearBtn = document.getElementById('manualClearSlotsBtn');
            manualClearBtn?.addEventListener('click', () => {
                selectedKeys = [];
                renderGrid();
                renderSummary();
            });

            function renderSummary() {
                inputsWrap.innerHTML = '';
                let slotTotal = 0;
                let totalMins = 0;

                selectedKeys.forEach(k => {
                    const slot = slotsData.find(s => s.slot_key === k);
                    if (slot) {
                        slotTotal += Number(slot.rate || 0);
                        totalMins += Number(slot.duration_minutes || 30);
                    }
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'slot_keys[]';
                    hidden.value = k;
                    inputsWrap.appendChild(hidden);
                });

                let addonTotal = 0;
                const players = Math.max(1, Number(playerInput?.value || 1));
                addonInputs.forEach(inp => {
                    const qty = Number(inp.value || 0);
                    if (qty <= 0) return;
                    const price = Number(inp.dataset.addonPrice || 0);
                    const ptype = inp.dataset.addonType;
                    if (ptype === 'per_slot') addonTotal += price * Math.max(1, selectedKeys.length) * qty;
                    else if (ptype === 'per_player') addonTotal += price * players * qty;
                    else addonTotal += price * qty;
                });

                document.getElementById('manualSummaryCount').textContent = selectedKeys.length;
                document.getElementById('manualSummaryDuration').textContent = totalMins > 0 ? (totalMins >= 60 ? (totalMins / 60).toFixed(totalMins % 60 ? 1 : 0) + ' hr(s)' : totalMins + ' mins') : '—';
                document.getElementById('manualSummarySlotTotal').textContent = slotTotal.toFixed(0);
                document.getElementById('manualSummaryAddonTotal').textContent = addonTotal.toFixed(0);
                document.getElementById('manualSummaryGrandTotal').textContent = (slotTotal + addonTotal).toFixed(0);
                submitBtn.disabled = selectedKeys.length === 0;
                manualClearBtn?.classList.toggle('d-none', selectedKeys.length === 0);
            }

            turfSelect.addEventListener('change', () => { syncGrounds(); loadSlots(); });
            groundSelect.addEventListener('change', loadSlots);
            dateInput.addEventListener('change', loadSlots);
            addonInputs.forEach(inp => inp.addEventListener('input', renderSummary));
            playerInput?.addEventListener('input', renderSummary);

            syncGrounds();
            loadSlots();
        });
    </script>
@endpush

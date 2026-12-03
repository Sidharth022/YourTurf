/**
 * YourTurf – Customer Booking Flow Engine (Vanilla JS ES6)
 * Handles interactive date strip, live slot matrix (movie-seat consecutive picker),
 * owner-configured slot durations, add-ons pricing, and checkout hold countdown.
 */
document.addEventListener('DOMContentLoaded', function () {
    /* ============================================================
       HOLD COUNTDOWN TIMER (Steps 3 & 4)
       ============================================================ */
    const countdownEl = document.getElementById('holdCountdown');
    if (countdownEl && countdownEl.dataset.expiresAt) {
        const expiresMs = new Date(countdownEl.dataset.expiresAt).getTime();
        const expiredRedirectUrl = countdownEl.dataset.expiredUrl || '/turfs';
        let expiredNotified = false;

        const tickHold = () => {
            const diffSec = Math.max(0, Math.floor((expiresMs - Date.now()) / 1000));
            const mins = String(Math.floor(diffSec / 60)).padStart(2, '0');
            const secs = String(diffSec % 60).padStart(2, '0');
            countdownEl.textContent = `${mins}:${secs}`;

            if (diffSec <= 90) {
                countdownEl.classList.add('text-danger');
            }

            if (diffSec === 0 && !expiredNotified) {
                expiredNotified = true;
                if (typeof window.showToast === 'function') {
                    window.showToast('Your slot hold timer expired. Refreshing availability.', 'warning');
                }
                setTimeout(() => {
                    window.location.href = expiredRedirectUrl;
                }, 1400);
            }
        };

        tickHold();
        setInterval(tickHold, 1000);
    }

    /* ============================================================
       STEP 3: ADD-ONS & LIVE CHECKOUT SUMMARY
       ============================================================ */
    const detailsForm = document.getElementById('bookingDetailsForm');
    if (detailsForm) {
        const slotsSubtotal = Number(detailsForm.dataset.slotsSubtotal || 0);
        const slotCount = Number(detailsForm.dataset.slotCount || 1);
        const maxPlayers = Number(detailsForm.dataset.maxPlayers || 25);
        const playerInput = document.getElementById('detailPlayerCount');
        const playerError = document.getElementById('playerCapWarning');
        const addonsTotalEl = document.getElementById('detailAddonsTotal');
        const grandTotalEl = document.getElementById('detailGrandTotal');
        const qtyInputs = detailsForm.querySelectorAll('.addon-qty-input');

        const recalcDetails = () => {
            const players = Math.max(1, Number(playerInput?.value || 1));
            if (playerError) {
                if (players > maxPlayers) {
                    playerError.classList.remove('d-none');
                } else {
                    playerError.classList.add('d-none');
                }
            }

            let addonsTotal = 0;
            qtyInputs.forEach((inp) => {
                const qty = Math.max(0, Math.min(Number(inp.max || 50), Number(inp.value || 0)));
                inp.value = qty;
                if (qty <= 0) return;

                const unit = Number(inp.dataset.price || 0);
                const ptype = inp.dataset.pricingType || 'per_booking';

                if (ptype === 'per_slot') {
                    addonsTotal += unit * slotCount * qty;
                } else if (ptype === 'per_player') {
                    addonsTotal += unit * players * qty;
                } else {
                    addonsTotal += unit * qty;
                }
            });

            if (addonsTotalEl) addonsTotalEl.textContent = addonsTotal.toFixed(0);
            if (grandTotalEl) grandTotalEl.textContent = (slotsSubtotal + addonsTotal).toFixed(0);
        };

        detailsForm.querySelectorAll('.addon-step-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.target;
                const delta = Number(btn.dataset.delta || 0);
                const input = document.getElementById(targetId);
                if (!input) return;
                const next = Math.max(0, Math.min(Number(input.max || 50), Number(input.value || 0) + delta));
                input.value = next;
                recalcDetails();
            });
        });

        qtyInputs.forEach((inp) => inp.addEventListener('input', recalcDetails));
        playerInput?.addEventListener('input', recalcDetails);
        recalcDetails();
    }

    /* ============================================================
       STEP 1 & 2: INTERACTIVE MOVIE-SEAT SLOT SELECTOR
       ============================================================ */
    const bookingApp = document.getElementById('bookingFlowApp');
    if (!bookingApp) return;

    const availabilityUrl = bookingApp.dataset.availabilityUrl;
    const minSlots = Math.max(1, Number(bookingApp.dataset.minSlots || 1));
    let slotsData = [];
    try {
        slotsData = JSON.parse(bookingApp.dataset.initialSlots || '[]');
    } catch (e) {
        slotsData = [];
    }

    const slotGridEl = document.getElementById('customerSlotGrid');
    const hiddenInputsWrap = document.getElementById('selectedSlotHiddenInputs');
    const bookingDateInput = document.getElementById('bookingDateHidden');
    const dateInputPicker = document.getElementById('bookingDateInput');
    const groundSelect = document.getElementById('bookingGroundSelect');
    const categorySelect = document.getElementById('bookingCategorySelect');
    const sportHiddenInput = document.getElementById('bookingSportHidden');
    const playerInput = document.getElementById('bookingPlayerCount');
    const maxPlayerBadge = document.getElementById('sportMaxPlayerLabel');
    const slotDurationInfo = document.getElementById('slotDurationInfo');
    const closedAlert = document.getElementById('venueClosedAlert');
    const holdBtn = document.getElementById('holdSlotsBtn');

    const summaryDateEl = document.getElementById('summaryDateText');
    const summaryTimingEl = document.getElementById('summaryTimingText');
    const summaryDurationEl = document.getElementById('summaryDurationText');
    const summaryCountEl = document.getElementById('summarySlotCount');
    const summaryPriceEl = document.getElementById('summaryTotalPrice');
    const clearSlotsBtn = document.getElementById('clearSlotsBtn');
    const step1Badge = document.getElementById('stepperItem1');
    const step2Badge = document.getElementById('stepperItem2');

    let selectedKeys = [];

    const syncSportCategory = () => {
        if (!categorySelect) return;
        const opt = categorySelect.options[categorySelect.selectedIndex];
        if (!opt) return;
        const cap = Number(opt.dataset.maxPlayers || 22);
        if (sportHiddenInput) sportHiddenInput.value = opt.dataset.name || '';
        if (maxPlayerBadge) maxPlayerBadge.textContent = cap;
        if (playerInput) {
            playerInput.max = String(cap);
            if (Number(playerInput.value) > cap) {
                playerInput.value = String(cap);
            }
        }
    };

    const updateStepperProgress = () => {
        if (step1Badge && step2Badge) {
            if (selectedKeys.length > 0) {
                step1Badge.classList.add('done');
                step1Badge.classList.remove('active');
                step2Badge.classList.add('active');
            } else {
                step1Badge.classList.add('active');
                step1Badge.classList.remove('done');
                step2Badge.classList.remove('active');
            }
        }
    };

    const renderSummary = () => {
        if (hiddenInputsWrap) hiddenInputsWrap.innerHTML = '';
        let total = 0;
        let totalMinutes = 0;
        const picked = [];

        selectedKeys.forEach((key) => {
            const slot = slotsData.find((s) => s.slot_key === key);
            if (slot) {
                picked.push(slot);
                total += Number(slot.rate || 0);
                totalMinutes += Number(slot.duration_minutes || 30);
            }
            if (hiddenInputsWrap) {
                const inp = document.createElement('input');
                inp.type = 'hidden';
                inp.name = 'slot_keys[]';
                inp.value = key;
                hiddenInputsWrap.appendChild(inp);
            }
        });

        if (summaryDateEl) summaryDateEl.textContent = bookingDateInput?.value || '—';
        if (summaryCountEl) summaryCountEl.textContent = `${picked.length} slot(s)`;

        if (picked.length > 0) {
            const firstParts = picked[0].label.split(' – ');
            const lastParts = picked[picked.length - 1].label.split(' – ');
            if (summaryTimingEl) summaryTimingEl.textContent = `${firstParts[0]} – ${lastParts[1] || lastParts[0]}`;
            const hrs = totalMinutes / 60;
            const durText = totalMinutes >= 60
                ? `${Number.isInteger(hrs) ? hrs : hrs.toFixed(1)} hr${hrs > 1 ? 's' : ''}`
                : `${totalMinutes} mins`;
            if (summaryDurationEl) summaryDurationEl.textContent = durText;
        } else {
            if (summaryTimingEl) summaryTimingEl.textContent = 'Select slot(s)';
            if (summaryDurationEl) summaryDurationEl.textContent = '0 mins';
        }

        if (summaryPriceEl) summaryPriceEl.textContent = total.toFixed(0);
        if (clearSlotsBtn) clearSlotsBtn.classList.toggle('d-none', picked.length === 0);
        if (holdBtn) {
            holdBtn.disabled = picked.length < minSlots;
        }

        updateStepperProgress();
    };

    const handleSlotSelect = (clickedIdx) => {
        const clicked = slotsData[clickedIdx];
        if (!clicked || !clicked.is_selectable) return;

        // Toggle / Uncheck behavior when clicking an already selected slot
        if (selectedKeys.includes(clicked.slot_key)) {
            if (selectedKeys.length === 1) {
                selectedKeys = [];
            } else {
                const indices = selectedKeys
                    .map((k) => slotsData.findIndex((s) => s.slot_key === k))
                    .filter((i) => i >= 0)
                    .sort((a, b) => a - b);
                const minIdx = indices[0];
                const maxIdx = indices[indices.length - 1];

                if (clickedIdx === minIdx) {
                    selectedKeys = indices.slice(1).map((i) => slotsData[i].slot_key);
                } else if (clickedIdx === maxIdx) {
                    selectedKeys = indices.slice(0, -1).map((i) => slotsData[i].slot_key);
                } else {
                    // Clicking an interior slot trims trailing selection cleanly to keep contiguous slots
                    selectedKeys = indices
                        .filter((i) => i < clickedIdx)
                        .map((i) => slotsData[i].slot_key);
                }
            }
            renderSlots();
            renderSummary();
            return;
        }

        if (selectedKeys.length === 0) {
            selectedKeys = [clicked.slot_key];
        } else {
            const indices = selectedKeys
                .map((k) => slotsData.findIndex((s) => s.slot_key === k))
                .filter((i) => i >= 0);

            const minIdx = Math.min(...indices, clickedIdx);
            const maxIdx = Math.max(...indices, clickedIdx);

            const rangeKeys = [];
            for (let i = minIdx; i <= maxIdx; i++) {
                if (!slotsData[i] || !slotsData[i].is_selectable) {
                    selectedKeys = [clicked.slot_key];
                    if (typeof window.showToast === 'function') {
                        window.showToast('Slots must be consecutive and available.', 'warning');
                    }
                    renderSlots();
                    renderSummary();
                    return;
                }
                rangeKeys.push(slotsData[i].slot_key);
            }
            selectedKeys = rangeKeys;
        }

        renderSlots();
        renderSummary();
    };

    const renderSlots = () => {
        if (!slotGridEl) return;
        slotGridEl.innerHTML = '';

        slotsData.forEach((slot, idx) => {
            const btn = document.createElement('button');
            btn.type = 'button';

            const isSelected = selectedKeys.includes(slot.slot_key);
            let stateClass = 'slot-available';
            if (isSelected) stateClass = 'slot-selected';
            else if (slot.status === 'booked') stateClass = 'slot-booked';
            else if (slot.status === 'held') stateClass = 'slot-held';
            else if (slot.status === 'blocked') stateClass = 'slot-blocked';
            else if (slot.status === 'past') stateClass = 'slot-past';

            btn.className = `slot-btn ${stateClass}`;
            btn.disabled = !slot.is_selectable;
            btn.dataset.slotKey = slot.slot_key;
            btn.title = slot.is_selectable
                ? `${slot.label} • ₹${Number(slot.rate).toFixed(0)} (${slot.rate_tier})${isSelected ? ' — Click to uncheck' : ''}`
                : `${slot.label} (${slot.reason || slot.status})`;

            const timeDiv = document.createElement('div');
            timeDiv.className = 'slot-time';
            timeDiv.textContent = slot.label;

            const metaDiv = document.createElement('div');
            metaDiv.className = 'slot-meta';
            if (isSelected) {
                metaDiv.textContent = `✓ ₹${Number(slot.rate).toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;
            } else if (slot.is_selectable) {
                metaDiv.textContent = `₹${Number(slot.rate).toLocaleString('en-IN', { maximumFractionDigits: 0 })}`;
            } else {
                const statusWord = slot.status === 'booked' ? 'Booked'
                    : (slot.status === 'held' ? 'On Hold'
                    : (slot.status === 'blocked' ? 'Blocked' : 'Unavailable'));
                metaDiv.textContent = statusWord;
            }

            btn.appendChild(timeDiv);
            btn.appendChild(metaDiv);

            if (slot.is_selectable) {
                btn.addEventListener('click', () => handleSlotSelect(idx));
            }
            slotGridEl.appendChild(btn);
        });
    };

    const fetchAvailabilityForDate = async (dateStr) => {
        if (!availabilityUrl || !dateStr) return;
        if (bookingDateInput) bookingDateInput.value = dateStr;
        if (dateInputPicker) dateInputPicker.value = dateStr;

        document.querySelectorAll('.date-pill').forEach((pill) => {
            pill.classList.toggle('active', pill.dataset.date === dateStr);
        });

        selectedKeys = [];
        if (slotGridEl) {
            slotGridEl.innerHTML = '<div class="small text-muted py-3">Checking live turf slots...</div>';
        }
        if (closedAlert) closedAlert.classList.add('d-none');

        const url = new URL(availabilityUrl, window.location.origin);
        url.searchParams.set('date', dateStr);
        if (groundSelect && groundSelect.value) {
            url.searchParams.set('ground_id', groundSelect.value);
        }

        try {
            const response = await fetch(url.toString(), { headers: { Accept: 'application/json' } });
            const payload = await response.json();
            slotsData = payload.slots || [];

            if (slotDurationInfo && payload.slot_duration_label) {
                slotDurationInfo.textContent = `${payload.slot_duration_label} slots`;
            }

            if (!payload.is_open) {
                slotsData = [];
                if (slotGridEl) slotGridEl.innerHTML = '';
                if (closedAlert) {
                    closedAlert.textContent = `Venue closed on ${dateStr}: ${payload.closed_reason || 'Unavailable'}`;
                    closedAlert.classList.remove('d-none');
                }
                renderSummary();
                return;
            }

            renderSlots();
            renderSummary();
        } catch (err) {
            if (typeof window.showToast === 'function') {
                window.showToast('Unable to refresh live availability right now.', 'danger');
            }
        }
    };

    document.querySelectorAll('.date-pill').forEach((pill) => {
        pill.addEventListener('click', () => {
            if (pill.disabled || pill.classList.contains('closed')) return;
            fetchAvailabilityForDate(pill.dataset.date);
        });
    });

    dateInputPicker?.addEventListener('change', (e) => {
        if (e.target.value) fetchAvailabilityForDate(e.target.value);
    });

    groundSelect?.addEventListener('change', () => {
        if (bookingDateInput?.value) fetchAvailabilityForDate(bookingDateInput.value);
    });

    categorySelect?.addEventListener('change', syncSportCategory);
    clearSlotsBtn?.addEventListener('click', () => {
        selectedKeys = [];
        renderSlots();
        renderSummary();
    });

    syncSportCategory();
    renderSlots();
    renderSummary();
});

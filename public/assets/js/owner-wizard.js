/**
 * TurfSaaS – Laravel 6-Step Owner Turf Setup Wizard
 * Manages client-side step switching, 24h hours toggle, closed-date JSON serialization, and Step 6 review summary.
 */
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('turfWizardForm');
    const wizardSteps = document.querySelectorAll('.wizard-steps li');
    const wizardPanels = document.querySelectorAll('.wizard-panel');
    const prevBtn = document.getElementById('wizardPrev');
    const nextBtn = document.getElementById('wizardNext');
    const draftBtn = document.getElementById('wizardSaveDraft');
    const submitBtn = document.getElementById('wizardSubmit');
    const stepInput = document.getElementById('wizardStepInput');
    const saveActionInput = document.getElementById('saveActionInput');

    if (!form || !wizardSteps.length || !wizardPanels.length) return;

    let currentStep = Math.max(0, Math.min(wizardPanels.length - 1, (parseInt(form.dataset.initialStep || '1', 10) || 1) - 1));

    function updateWizard() {
        wizardSteps.forEach(function (step, index) {
            step.classList.remove('active', 'completed');
            if (index < currentStep) {
                step.classList.add('completed');
            } else if (index === currentStep) {
                step.classList.add('active');
            }
        });

        wizardPanels.forEach(function (panel, index) {
            panel.classList.toggle('active', index === currentStep);
        });

        if (stepInput) stepInput.value = String(currentStep + 1);
        if (prevBtn) prevBtn.classList.toggle('d-none', currentStep === 0);
        if (nextBtn) nextBtn.classList.toggle('d-none', currentStep >= wizardPanels.length - 1);
        if (submitBtn) submitBtn.classList.toggle('d-none', currentStep !== wizardPanels.length - 1);

        if (currentStep === wizardPanels.length - 1) {
            populateReviewSummary();
        }
    }

    function validateStep(stepIndex) {
        const panel = wizardPanels[stepIndex];
        if (!panel) return true;

        let valid = true;
        panel.querySelectorAll('[data-step-required]').forEach(function (field) {
            if (!String(field.value || '').trim()) {
                field.classList.add('is-invalid');
                valid = false;
            } else {
                field.classList.remove('is-invalid');
            }
        });

        if (!valid && typeof window.showToast === 'function') {
            window.showToast('Please complete required fields in this step before continuing.', 'warning');
        }
        return valid;
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            if (validateStep(currentStep) && currentStep < wizardPanels.length - 1) {
                currentStep++;
                updateWizard();
            }
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            if (currentStep > 0) {
                currentStep--;
                updateWizard();
            }
        });
    }

    wizardSteps.forEach(function (step, index) {
        step.style.cursor = 'pointer';
        step.addEventListener('click', function () {
            if (index > currentStep && !validateStep(currentStep)) return;
            currentStep = index;
            updateWizard();
        });
    });

    // 24x7 Schedule Toggle, Row Closed Dimming & Copy Monday Helper
    const toggle247 = document.getElementById('toggle247');
    const copyMondayBtn = document.getElementById('copyMondayHoursBtn');
    const closedToggles = document.querySelectorAll('.weekly-closed-toggle');

    function setSelectLocked(el, locked) {
        if (!el) return;
        if (el.tagName === 'SELECT') {
            el.classList.toggle('pe-none', locked);
            el.classList.toggle('bg-light', locked);
            el.classList.toggle('text-muted', locked);
            el.tabIndex = locked ? -1 : 0;
        } else {
            el.readOnly = locked;
        }
    }

    function syncHoursRowStates() {
        const is247 = Boolean(toggle247 && toggle247.checked);

        document.querySelectorAll('[data-hours-row]').forEach(function (row) {
            const openEl = row.querySelector('.open-time');
            const closeEl = row.querySelector('.close-time');
            const closedEl = row.querySelector('.weekly-closed-toggle');

            if (is247) {
                if (openEl) openEl.value = '00:00';
                if (closeEl) closeEl.value = '24:00';
                if (closedEl) closedEl.checked = false;
            }

            const isClosed = !is247 && Boolean(closedEl && closedEl.checked);
            row.classList.toggle('opacity-50', isClosed);
            setSelectLocked(openEl, is247 || isClosed);
            setSelectLocked(closeEl, is247 || isClosed);
        });
    }

    if (toggle247) {
        toggle247.addEventListener('change', syncHoursRowStates);
    }

    closedToggles.forEach(function (cb) {
        cb.addEventListener('change', syncHoursRowStates);
    });

    if (copyMondayBtn) {
        copyMondayBtn.addEventListener('click', function () {
            const monRow = document.querySelector('[data-hours-row="monday"]');
            if (!monRow) return;

            if (toggle247 && toggle247.checked) {
                toggle247.checked = false;
            }

            const monOpen = monRow.querySelector('.open-time')?.value || '06:00';
            const monClose = monRow.querySelector('.close-time')?.value || '24:00';
            const monClosed = Boolean(monRow.querySelector('.weekly-closed-toggle')?.checked);

            document.querySelectorAll('[data-hours-row]').forEach(function (row) {
                const openEl = row.querySelector('.open-time');
                const closeEl = row.querySelector('.close-time');
                const closedEl = row.querySelector('.weekly-closed-toggle');
                if (openEl) openEl.value = monOpen;
                if (closeEl) closeEl.value = monClose;
                if (closedEl) closedEl.checked = monClosed;
            });

            syncHoursRowStates();
            if (typeof window.showToast === 'function') {
                window.showToast('Monday operating hours copied to all 7 days.', 'success');
            }
        });
    }

    syncHoursRowStates();

    // Closed Dates Management + JSON Sync
    const addClosedDateBtn = document.getElementById('addClosedDateBtn');
    const closedDateInput = document.getElementById('closedDateInput');
    const closedReasonInput = document.getElementById('closedReasonInput');
    const closedDatesBody = document.getElementById('closedDatesBody');
    const closedDateTemplate = document.getElementById('closedDateRowTemplate');
    const closedDatesJsonInput = document.getElementById('closedDatesJson');

    function syncClosedDatesJson() {
        if (!closedDatesBody || !closedDatesJsonInput) return;
        const rows = [];
        closedDatesBody.querySelectorAll('tr').forEach(function (tr) {
            const d = tr.querySelector('[data-closed-date]')?.textContent.trim();
            const r = tr.querySelector('[data-closed-reason]')?.textContent.trim();
            if (d) rows.push({ date: d, reason: r || 'Maintenance / Holiday' });
        });
        closedDatesJsonInput.value = JSON.stringify(rows);
    }

    if (closedDatesBody) {
        closedDatesBody.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.remove-closed-date');
            if (removeBtn) {
                removeBtn.closest('tr')?.remove();
                syncClosedDatesJson();
            }
        });
    }

    if (addClosedDateBtn && closedDateInput && closedDatesBody && closedDateTemplate) {
        addClosedDateBtn.addEventListener('click', function () {
            const dateVal = closedDateInput.value;
            const reasonVal = (closedReasonInput ? closedReasonInput.value.trim() : '') || 'Maintenance / Holiday';
            if (!dateVal) {
                if (typeof window.showToast === 'function') window.showToast('Select a date first.', 'warning');
                return;
            }
            const clone = closedDateTemplate.content.cloneNode(true);
            const dateCell = clone.querySelector('[data-closed-date]');
            const reasonCell = clone.querySelector('[data-closed-reason]');
            if (dateCell) dateCell.textContent = dateVal;
            if (reasonCell) reasonCell.textContent = reasonVal;
            closedDatesBody.appendChild(clone);
            closedDateInput.value = '';
            if (closedReasonInput) closedReasonInput.value = '';
            syncClosedDatesJson();
        });
    }

    function fieldVal(name) {
        const el = form.querySelector('[name="' + name + '"]');
        return el && String(el.value || '').trim() ? String(el.value).trim() : '—';
    }

    function checkedList(prefix) {
        const items = [];
        form.querySelectorAll('input[name="' + prefix + '[]"]:checked').forEach(function (cb) {
            items.push(cb.value);
        });
        return items.length ? items.join(', ') : 'None selected';
    }

    function populateReviewSummary() {
        const map = {
            businessName: fieldVal('business_name'),
            businessEmail: fieldVal('business_email'),
            businessPhone: fieldVal('business_phone'),
            businessLocation: fieldVal('business_city') + ', ' + fieldVal('business_state'),
            turfName: fieldVal('name'),
            groundType: fieldVal('ground_type'),
            turfCapacity: fieldVal('capacity') + ' players',
            sports: checkedList('sports'),
            amenities: checkedList('amenities'),
            operatingMode: toggle247 && toggle247.checked ? 'Open 24×7 (00:00 – 24:00)' : 'Custom Daily Schedule (30-min slots)',
            baseRate: '₹' + fieldVal('base_rate_30min') + ' / 30 min',
            peakRate: '₹' + fieldVal('peak_rate_30min') + ' / 30 min',
            weekendRate: '₹' + fieldVal('weekend_rate_30min') + ' / 30 min',
            peakRange: fieldVal('peak_start_hour').padStart(2, '0') + ':00 – ' + fieldVal('peak_end_hour').padStart(2, '0') + ':00',
            advancePercent: fieldVal('advance_percent') + '%',
            cancellationHours: fieldVal('cancellation_hours') + ' hours before slot',
            autoConfirm: form.querySelector('[name="auto_confirm"]:checked')?.value === '1' ? 'Auto-Confirm Bookings' : 'Manual Owner Approval',
            maxAdvanceDays: fieldVal('max_advance_days') + ' days'
        };

        Object.keys(map).forEach(function (key) {
            const target = document.querySelector('[data-review="' + key + '"]');
            if (target) target.textContent = map[key];
        });
    }

    if (draftBtn) {
        draftBtn.addEventListener('click', function () {
            if (saveActionInput) saveActionInput.value = 'draft';
            syncClosedDatesJson();
            form.submit();
        });
    }

    form.addEventListener('submit', function () {
        if (saveActionInput && !saveActionInput.value) {
            saveActionInput.value = 'submit';
        }
        syncClosedDatesJson();
    });

    syncClosedDatesJson();
    updateWizard();
});

@extends('layouts.frontend')

@section('title', 'Payment - ' . $booking->booking_reference)

@section('content')
    <section class="py-4">
        <div class="container">
            @include('booking.partials.stepper', ['activeStep' => 4])

            <div class="alert alert-light border d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div class="small">
                    <i class="bi bi-shield-check text-success me-1"></i>
                    Review charges for <strong>{{ $booking->booking_reference }}</strong> and select your preferred payment mode.
                    @if (! empty($hasRazorpayCheckout))
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 ms-2">
                            <i class="bi bi-lock-fill me-1"></i>{{ $gateway->display_name }} ({{ strtoupper($gateway->mode) }})
                        </span>
                    @endif
                </div>
                <div class="badge bg-warning bg-opacity-10 text-dark border px-3 py-2">
                    Hold expires in <strong id="holdCountdown" data-expires-at="{{ $booking->hold_expires_at?->toIso8601String() }}" data-expired-url="{{ route('turfs.book', $turf) }}">10:00</strong>
                </div>
            </div>

            <form method="POST" action="{{ route('customer.bookings.checkout.payment.complete', $booking) }}" id="bookingPaymentForm">
                @csrf
                <input type="hidden" name="razorpay_order_id" id="bookingRzpOrderId">
                <input type="hidden" name="razorpay_payment_id" id="bookingRzpPaymentId">
                <input type="hidden" name="razorpay_signature" id="bookingRzpSignature">

                <div class="row g-4">
                    <div class="col-lg-8">
                        <div class="card p-4 mb-4">
                            <h5 class="fw-bold mb-3">Select Payment Option</h5>
                            <div class="d-grid gap-3">
                                @if ($turf->online_payment_enabled)
                                    <label class="border rounded-3 p-3 cursor-pointer d-flex justify-content-between align-items-center bg-light bg-opacity-50">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input payment-option-radio" type="radio" name="payment_option" value="online_full" checked>
                                            <span class="form-check-label fw-semibold ms-1">Pay 100% Online Now</span>
                                            <div class="small text-muted ms-1">
                                                Instant booking verification via Razorpay UPI, Card, or NetBanking
                                                @if (($fullSplit['convenience_fee'] ?? 0) > 0)
                                                    (incl. ₹{{ number_format((float) $fullSplit['convenience_fee'], 2) }} platform fee).
                                                @else
                                                    .
                                                @endif
                                            </div>
                                        </div>
                                        <span class="fw-bold text-success">₹{{ number_format((float) ($fullSplit['total_gateway_charge'] ?? $booking->total_amount), 0) }}</span>
                                    </label>

                                    @if ($hasAdvanceOption)
                                        <label class="border rounded-3 p-3 cursor-pointer d-flex justify-content-between align-items-center">
                                            <div class="form-check mb-0">
                                                <input class="form-check-input payment-option-radio" type="radio" name="payment_option" value="online_advance">
                                                <span class="form-check-label fw-semibold ms-1">Pay {{ $advancePct }}% Online Advance</span>
                                                <div class="small text-muted ms-1">Pay ₹{{ number_format($advanceAmount, 0) }} now{{ ($advanceSplit['convenience_fee'] ?? 0) > 0 ? ' (+₹' . number_format((float) $advanceSplit['convenience_fee'], 2) . ' fee)' : '' }} and clear remaining ₹{{ number_format((float) $booking->total_amount - $advanceAmount, 0) }} at turf.</div>
                                            </div>
                                            <span class="fw-bold text-primary">₹{{ number_format((float) ($advanceSplit['total_gateway_charge'] ?? $advanceAmount), 0) }}</span>
                                        </label>
                                    @endif
                                @endif

                                @if ($turf->offline_payment_enabled)
                                    <label class="border rounded-3 p-3 cursor-pointer d-flex justify-content-between align-items-center">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input payment-option-radio" type="radio" name="payment_option" value="offline_turf" @checked(! $turf->online_payment_enabled)>
                                            @if ($onArrivalMinPct > 0)
                                                <span class="form-check-label fw-semibold ms-1">Pay on Arrival ({{ 100 - $onArrivalMinPct }}% at Turf + {{ $onArrivalMinPct }}% Deposit Online)</span>
                                                <div class="small text-muted ms-1">
                                                    Pay <strong>₹{{ number_format($onArrivalDepositAmount, 0) }}</strong> ({{ $onArrivalMinPct }}%){{ ($arrivalSplit['convenience_fee'] ?? 0) > 0 ? ' + ₹' . number_format((float) $arrivalSplit['convenience_fee'], 2) . ' platform fee' : '' }} online now, and pay the remaining <strong>₹{{ number_format($onArrivalBalanceAmount, 0) }}</strong> at the turf.
                                                </div>
                                            @else
                                                <span class="form-check-label fw-semibold ms-1">Pay at Turf Reception (Offline)</span>
                                                <div class="small text-muted ms-1">Booking enters <strong>Pending</strong> status until paid at desk via Cash or QR.</div>
                                            @endif
                                        </div>
                                        @if ($onArrivalMinPct > 0)
                                            <span class="fw-bold text-primary text-nowrap">₹{{ number_format((float) ($arrivalSplit['total_gateway_charge'] ?? $onArrivalDepositAmount), 0) }} due now</span>
                                        @else
                                            <span class="fw-bold text-nowrap">₹{{ number_format((float) $booking->total_amount, 0) }} due</span>
                                        @endif
                                    </label>
                                @endif
                            </div>

                            @if ($onArrivalMinPct > 0 && $turf->offline_payment_enabled)
                                <div id="onArrivalDepositNotice" class="alert alert-light border small mt-3 mb-0 {{ $turf->online_payment_enabled ? 'd-none' : '' }}">
                                    <i class="bi bi-shield-lock text-success me-1"></i>
                                    To prevent fake/unconfirmed slot blocking, pay-on-arrival bookings require a minimum <strong>{{ $onArrivalMinPct }}% (₹{{ number_format($onArrivalDepositAmount, 0) }})</strong> online deposit first.
                                </div>
                            @endif

                            <h6 class="fw-bold mt-4 mb-2">Payment Method</h6>
                            <div class="row g-2 small" id="paymentMethodSelector">
                                <div class="col-md-4"><label class="border rounded-3 p-2 d-flex align-items-center gap-2"><input type="radio" name="payment_method" value="razorpay_upi" checked> Razorpay UPI</label></div>
                                <div class="col-md-4"><label class="border rounded-3 p-2 d-flex align-items-center gap-2"><input type="radio" name="payment_method" value="razorpay_card"> Debit / Credit Card</label></div>
                                <div class="col-md-4"><label class="border rounded-3 p-2 d-flex align-items-center gap-2"><input type="radio" name="payment_method" value="razorpay_netbanking"> NetBanking</label></div>
                                @if ($turf->offline_payment_enabled && $onArrivalMinPct <= 0)
                                    <div class="col-md-4"><label class="border rounded-3 p-2 d-flex align-items-center gap-2"><input type="radio" name="payment_method" value="offline_cash" @checked(! $turf->online_payment_enabled)> Cash at Venue</label></div>
                                    <div class="col-md-4"><label class="border rounded-3 p-2 d-flex align-items-center gap-2"><input type="radio" name="payment_method" value="offline_upi"> Reception UPI QR</label></div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Final Order Breakdown -->
                    <div class="col-lg-4">
                        <div class="card p-4">
                            <div class="small fw-semibold text-uppercase text-muted mb-2">Order Breakdown</div>
                            <h6 class="fw-bold mb-1">{{ $turf->name }}</h6>
                            <p class="small text-muted mb-3">{{ $booking->booking_date?->format('d M Y') }} &bull; {{ $booking->timeWindowLabel() }}</p>

                            <div class="small d-grid gap-2 mb-3 pb-3 border-bottom">
                                <div class="d-flex justify-content-between"><span class="text-muted">Slots ({{ $booking->durationLabel() }}):</span><strong>₹{{ number_format((float) $booking->slots_subtotal, 0) }}</strong></div>
                                <div class="d-flex justify-content-between"><span class="text-muted">Add-ons ({{ $booking->addons->count() }}):</span><strong>₹{{ number_format((float) $booking->addons_total, 0) }}</strong></div>
                                @if ((float) $booking->discount_amount > 0)
                                    <div class="d-flex justify-content-between text-success"><span>Coupon ({{ $booking->coupon_code }}):</span><strong>-₹{{ number_format((float) $booking->discount_amount, 0) }}</strong></div>
                                @endif
                                <div class="d-flex justify-content-between d-none" id="platformFeeRow">
                                    <span class="text-muted">Platform &amp; Gateway Fee:</span>
                                    <strong id="platformFeeValue">₹0.00</strong>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-baseline mb-1">
                                <span class="fw-bold">Turf Booking Total</span>
                                <span class="h4 fw-bold text-success mb-0">₹{{ number_format((float) $booking->total_amount, 0) }}</span>
                            </div>
                            <div class="d-flex justify-content-between small text-muted mb-3" id="payableNowSummaryRow">
                                <span>Payable Online Now:</span>
                                <strong class="text-dark" id="payableNowValue">₹{{ number_format((float) ($fullSplit['total_gateway_charge'] ?? $booking->total_amount), 2) }}</strong>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2" id="bookingPaySubmitBtn">
                                Complete &amp; Verify Booking <i class="bi bi-check2-circle ms-1"></i>
                            </button>
                            @include('partials.booking-policy-consent', ['turf' => $turf, 'action' => 'paying'])
                            <a href="{{ route('customer.bookings.checkout.details', $booking) }}" class="btn btn-link btn-sm text-muted w-100 mt-2">
                                &larr; Back to Add-ons &amp; Details
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/booking-flow.js') }}"></script>
    @if (! empty($hasRazorpayCheckout))
        <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    @endif
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const onArrivalMinPct = {{ (int) $onArrivalMinPct }};
            const onArrivalNotice = document.getElementById('onArrivalDepositNotice');
            const submitBtn = document.getElementById('bookingPaySubmitBtn');
            const feeMap = {
                online_full: {{ (float) ($fullSplit['convenience_fee'] ?? 0) }},
                online_advance: {{ (float) ($advanceSplit['convenience_fee'] ?? 0) }},
                offline_turf: {{ (float) ($arrivalSplit['convenience_fee'] ?? 0) }},
            };
            const payableMap = {
                online_full: {{ (float) ($fullSplit['total_gateway_charge'] ?? $booking->total_amount) }},
                online_advance: {{ (float) ($advanceSplit['total_gateway_charge'] ?? $advanceAmount) }},
                offline_turf: {{ (int) $onArrivalMinPct > 0 ? (float) ($arrivalSplit['total_gateway_charge'] ?? $onArrivalDepositAmount) : 0 }},
            };
            const feeRow = document.getElementById('platformFeeRow');
            const feeVal = document.getElementById('platformFeeValue');
            const payableVal = document.getElementById('payableNowValue');
            const submitLabelMap = {
                online_full: @json('Pay ₹' . number_format((float) ($fullSplit['total_gateway_charge'] ?? $booking->total_amount), 0) . ' & Confirm Booking'),
                online_advance: @json('Pay ₹' . number_format((float) ($advanceSplit['total_gateway_charge'] ?? $advanceAmount), 0) . ' Advance & Book'),
                offline_turf: @json($onArrivalMinPct > 0 ? 'Pay ₹' . number_format((float) ($arrivalSplit['total_gateway_charge'] ?? $onArrivalDepositAmount), 0) . ' (' . $onArrivalMinPct . '% Deposit) & Book' : 'Complete & Verify Booking'),
            };

            const syncPaymentSelectionUi = () => {
                const checkedOpt = document.querySelector('input[name="payment_option"]:checked')?.value || 'online_full';
                const currentFee = Number(feeMap[checkedOpt] || 0);
                const currentPayable = Number(payableMap[checkedOpt] || 0);
                if (feeRow && feeVal) {
                    feeRow.classList.toggle('d-none', currentFee <= 0);
                    feeVal.textContent = '₹' + currentFee.toFixed(2);
                }
                if (payableVal) {
                    payableVal.textContent = currentPayable > 0 ? ('₹' + currentPayable.toFixed(2)) : '₹0.00 (Pay at Turf)';
                }
                if (checkedOpt === 'offline_turf' && onArrivalMinPct <= 0) {
                    const cashRadio = document.querySelector('input[name="payment_method"][value="offline_cash"]');
                    if (cashRadio) cashRadio.checked = true;
                } else {
                    const upiRadio = document.querySelector('input[name="payment_method"][value="razorpay_upi"]');
                    const currentMethod = document.querySelector('input[name="payment_method"]:checked')?.value || '';
                    if (upiRadio && (!currentMethod || currentMethod.startsWith('offline_'))) {
                        upiRadio.checked = true;
                    }
                }
                if (onArrivalNotice) {
                    onArrivalNotice.classList.toggle('d-none', checkedOpt !== 'offline_turf');
                }
                if (submitBtn && submitLabelMap[checkedOpt]) {
                    submitBtn.innerHTML = submitLabelMap[checkedOpt] + ' <i class="bi bi-check2-circle ms-1"></i>';
                }
            };

            document.querySelectorAll('.payment-option-radio').forEach((radio) => {
                radio.addEventListener('change', syncPaymentSelectionUi);
            });
            syncPaymentSelectionUi();

            @if (! empty($hasRazorpayCheckout))
            const form = document.getElementById('bookingPaymentForm');
            const orderIdInput = document.getElementById('bookingRzpOrderId');
            const paymentIdInput = document.getElementById('bookingRzpPaymentId');
            const signatureInput = document.getElementById('bookingRzpSignature');
            const createOrderUrl = @json(route('customer.bookings.checkout.razorpay-order', $booking));
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (form && submitBtn) {
                form.addEventListener('submit', async function (e) {
                    const origBtnHtml = submitBtn.innerHTML;
                    const selectedOption = document.querySelector('input[name="payment_option"]:checked')?.value || 'online_full';
                    const selectedMethod = document.querySelector('input[name="payment_method"]:checked')?.value || 'razorpay_upi';

                    if (selectedOption === 'offline_turf' && onArrivalMinPct <= 0) {
                        return;
                    }
                    if (selectedMethod.startsWith('offline_') && !(selectedOption === 'offline_turf' && onArrivalMinPct > 0)) {
                        return;
                    }
                    if (paymentIdInput.value && signatureInput.value) {
                        return;
                    }
                    if (typeof window.Razorpay === 'undefined') {
                        e.preventDefault();
                        if (typeof window.showToast === 'function') {
                            window.showToast('Razorpay Checkout failed to load. Please refresh the page or check your internet connection.', 'error');
                        }
                        return;
                    }

                    e.preventDefault();
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Opening Razorpay...';

                    try {
                        const res = await fetch(createOrderUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                payment_option: selectedOption,
                                payment_method: selectedMethod,
                            }),
                        });

                        const data = await res.json();
                        if (!res.ok || !data.ok) {
                            throw new Error(data.message || Object.values(data.errors || {})[0]?.[0] || 'Unable to start Razorpay checkout.');
                        }

                        const options = {
                            key: data.key_id,
                            amount: data.amount_paise,
                            currency: data.currency || 'INR',
                            name: data.name,
                            description: data.description,
                            order_id: data.order_id,
                            prefill: data.prefill || {},
                            theme: { color: '#0F7B56' },
                            handler: function (response) {
                                orderIdInput.value = response.razorpay_order_id || data.order_id;
                                paymentIdInput.value = response.razorpay_payment_id;
                                signatureInput.value = response.razorpay_signature;
                                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Verifying Booking...';
                                form.submit();
                            },
                            modal: {
                                ondismiss: function () {
                                    submitBtn.disabled = false;
                                    submitBtn.innerHTML = origBtnHtml;
                                    if (typeof window.showToast === 'function') {
                                        window.showToast('Razorpay payment cancelled. Your slot hold is still active.', 'warning');
                                    }
                                },
                            },
                        };

                        const rzp = new window.Razorpay(options);
                        rzp.on('payment.failed', function (resp) {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = origBtnHtml;
                            if (typeof window.showToast === 'function') {
                                window.showToast(resp?.error?.description || 'Payment failed. Please retry.', 'error');
                            }
                        });
                        rzp.open();
                    } catch (err) {
                        submitBtn.disabled = false;
                        submitBtn.innerHTML = origBtnHtml;
                        if (typeof window.showToast === 'function') {
                            window.showToast(err.message, 'error');
                        }
                    }
                });
            }
            @endif
        });
    </script>
@endpush

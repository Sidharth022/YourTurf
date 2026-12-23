<p>This Refund &amp; Return Policy applies to bookings at venues run by <strong>{{ $business }}</strong>{{ $venueSuffix }}. It works together with the {{ $platform }} <a href="{{ $platformRefundUrl }}">Refund &amp; Return Policy</a>.</p>

<h2>1. If you cancel</h2>
<ul>
    <li>You can cancel online from your bookings page up to <strong>{{ $cutoff }}</strong>.</li>
    <li>When you cancel in time, the full amount you paid online is refunded to your original payment method.</li>
    <li>After the cut-off, online refunds are not available. Call us and we will try to move your booking to another slot if one is free.</li>
    <li>If you do not turn up (no-show), the booking is not refunded.</li>
</ul>

<h2>2. If we cancel</h2>
<p>If we cancel your booking because of heavy rain, power failure, maintenance or any other reason on our side, you can choose another slot or get a <strong>full refund</strong>.</p>

<h2>3. Payments made at the venue</h2>
<p>Any balance or amount you paid in cash or UPI at the venue is refunded by the venue directly, in the same way it was paid.</p>

<h2>4. When you get your money</h2>
<p>Online refunds are started as soon as the cancellation is confirmed. The money usually reaches your bank, card or UPI account within <strong>5–7 working days</strong>, depending on your bank.</p>

<h2>5. Returns</h2>
<ul>
    <li>A turf booking is a service, so there is nothing to return once the slot has been played.</li>
    <li>Rented equipment (bats, balls, bibs, rackets) must be returned at the end of your slot in the same condition. Lost or damaged items are charged at cost.</li>
    <li>Items bought at the venue counter can be returned unused, with the receipt, within 7 days, unless they are marked non-returnable.</li>
</ul>

<h2>6. Need help?</h2>
<p>Share your booking reference when you contact us.@if ($email) Email: <a href="mailto:{{ $email }}">{{ $email }}</a>.@endif @if ($phone) Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>.@endif</p>

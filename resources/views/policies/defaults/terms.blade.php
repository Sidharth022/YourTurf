<p>These Terms &amp; Conditions apply to every booking made for venues run by <strong>{{ $business }}</strong>{{ $venueSuffix }}. By booking a slot, you agree to these terms and to the {{ $platform }} <a href="{{ $platformTermsUrl }}">platform Terms</a>.</p>

<h2>1. Bookings</h2>
<ul>
    <li>A slot is confirmed only after the online payment or deposit succeeds and you receive a booking reference.</li>
    <li>Slots held during checkout are released automatically if payment is not completed in time.</li>
    <li>Please arrive 10 minutes early. Play time ends at the booked end time, even if you start late.</li>
    <li>Extra time is subject to availability and is charged at the venue's current rate.</li>
</ul>

<h2>2. Prices and payment</h2>
<ul>
    <li>Prices are shown before you pay and may differ by day, time, ground and sport.</li>
    <li>Online payments are processed securely through {{ $platform }}'s checkout. Any convenience fee is shown before you pay.</li>
    <li>If you paid a deposit, the balance must be paid at the venue before play starts.</li>
</ul>

<h2>3. Venue rules</h2>
<ul>
    <li>Wear proper sports shoes (non-metal studs). Smoking, alcohol, chewing gum and glass bottles are not allowed on the turf.</li>
    <li>Keep to the maximum number of players allowed for your ground.</li>
    <li>Children under 14 must be accompanied by an adult.</li>
    <li>Follow instructions from venue staff. We may stop play for unsafe or abusive behaviour, without a refund.</li>
    <li>You are responsible for any damage caused to nets, lights, equipment or the playing surface by your group.</li>
</ul>

<h2>4. Changes by the venue</h2>
<p>We may cancel or move a booking because of heavy rain, power failure, maintenance or safety reasons. In that case you will be offered another slot or a full refund, as explained in our <strong>Refund &amp; Return Policy</strong>.</p>

<h2>5. Safety and liability</h2>
<p>Sports involve a risk of injury. You play at your own risk and should stop if you feel unwell. We are not responsible for loss of or damage to personal belongings left at the venue. Nothing in these terms limits liability that cannot be limited under Indian law.</p>

<h2>6. Governing law</h2>
<p>These terms are governed by the laws of India. Courts at {{ $jurisdiction }} have jurisdiction over any dispute.</p>

<h2>7. Contact</h2>
<p>{{ $business }}@if ($address)<br>{{ $address }}@endif @if ($email)<br>Email: <a href="mailto:{{ $email }}">{{ $email }}</a>@endif @if ($phone)<br>Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>@endif</p>

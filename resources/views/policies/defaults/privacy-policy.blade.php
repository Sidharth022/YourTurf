<p>This Privacy Policy explains how <strong>{{ $business }}</strong> uses your personal data when you book or enquire about our venues{{ $venueSuffix }}. Our booking website is provided by {{ $platform }}, which processes your data on our behalf as described in the {{ $platform }} <a href="{{ $platformPrivacyUrl }}">Privacy Policy</a>.</p>

<h2>1. What we collect</h2>
<ul>
    <li><strong>Contact details:</strong> your name, mobile number and email address.</li>
    <li><strong>Booking details:</strong> venue, ground, date, time, add-ons, amount and payment status.</li>
    <li><strong>Messages:</strong> anything you send us through the enquiry form, phone, email or WhatsApp.</li>
</ul>
<p>We do not see or store your card, UPI or bank login details. Payments are handled by the payment gateway.</p>

<h2>2. How we use it</h2>
<ul>
    <li>To confirm, manage and remind you about your bookings.</li>
    <li>To reply to your enquiries and handle refunds or complaints.</li>
    <li>To keep the venue safe and prevent misuse.</li>
    <li>To send you offers, only if you agreed to receive them. You can opt out at any time.</li>
</ul>

<h2>3. Who we share it with</h2>
<p>We share only what is needed with {{ $platform }} (our booking software), the payment gateway, and SMS, WhatsApp or email providers used to send booking messages. We may share data when the law requires it. We never sell your personal data.</p>

<h2>4. CCTV</h2>
<p>Our venues may use CCTV cameras for safety and security. Footage is kept only for a limited time and is shared only with authorities when required.</p>

<h2>5. How long we keep it</h2>
<p>We keep booking records for as long as needed to provide our services and to meet tax and accounting requirements. After that, the data is deleted or anonymised.</p>

<h2>6. Your rights</h2>
<p>Under the Digital Personal Data Protection Act, 2023, you can ask us to access, correct or delete your personal data, or withdraw your consent for marketing. Contact us using the details below. We will respond within a reasonable time.</p>

<h2>7. Contact</h2>
<p>{{ $business }}@if ($address)<br>{{ $address }}@endif @if ($email)<br>Email: <a href="mailto:{{ $email }}">{{ $email }}</a>@endif @if ($phone)<br>Phone: <a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>@endif</p>

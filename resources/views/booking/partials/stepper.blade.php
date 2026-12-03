@php
    $activeStep = $activeStep ?? 1;
    $steps = [
        1 => 'Turf & Date',
        2 => 'Select Slots',
        3 => 'Add-ons & Details',
        4 => 'Payment',
        5 => 'Confirmed',
    ];
@endphp

<div class="booking-stepper mb-4">
    @foreach ($steps as $num => $label)
        @php
            $state = $num < $activeStep ? 'done' : ($num === $activeStep ? 'active' : '');
        @endphp
        <div class="booking-step {{ $state }}" id="stepperItem{{ $num }}">
            <span class="step-num">{{ $num < $activeStep ? '✓' : $num }}</span>
            <span>{{ $label }}</span>
        </div>
    @endforeach
</div>

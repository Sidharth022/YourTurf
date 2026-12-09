<?php

use Carbon\Carbon;

if (! function_exists('generate_30min_slots')) {
    /**
     * Generate 30-minute time slots across a 24-hour range (e.g. '00:00' to '24:00').
     *
     * @return array<int, array{start: string, end: string, label: string}>
     */
    function generate_30min_slots(string $openTime = '00:00', string $closeTime = '24:00'): array
    {
        $slots = [];
        $start = Carbon::createFromFormat('H:i', $openTime);
        $endHour = $closeTime === '24:00' ? '23:59' : $closeTime;
        $end = $closeTime === '24:00'
            ? Carbon::createFromFormat('H:i', '00:00')->addDay()
            : Carbon::createFromFormat('H:i', $endHour);

        while ($start->lt($end)) {
            $slotEnd = $start->copy()->addMinutes(30);
            if ($slotEnd->gt($end)) {
                break;
            }

            $startStr = $start->format('H:i');
            $endStr = $slotEnd->format('H:i') === '00:00' && $slotEnd->isNextDay()
                ? '24:00'
                : $slotEnd->format('H:i');

            $slots[] = [
                'start' => $startStr,
                'end' => $endStr,
                'label' => $startStr . ' - ' . $endStr,
            ];

            $start->addMinutes(30);
        }

        return $slots;
    }
}

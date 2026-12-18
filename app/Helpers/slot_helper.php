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

if (! function_exists('clock_time_options')) {
    /**
     * Build 30-minute time picker options in HH:MM => "HH:MM — g:i A" format (supporting 24:00 end-of-day).
     *
     * @return array<string, string>
     */
    function clock_time_options(
        bool $includeMidnightStart = true,
        bool $includeMidnightEnd = false,
        ?string $ensureValue = null
    ): array {
        $options = [];
        $startMinute = $includeMidnightStart ? 0 : 30;

        for ($mins = $startMinute; $mins <= 1410; $mins += 30) {
            $hour = intdiv($mins, 60);
            $minute = $mins % 60;
            $key = sprintf('%02d:%02d', $hour, $minute);
            $options[$key] = $key . ' — ' . Carbon::createFromTime($hour, $minute)->format('g:i A');
        }

        if ($includeMidnightEnd) {
            $options['24:00'] = '24:00 — 12:00 AM (Midnight)';
        }

        $ensureValue = $ensureValue !== null ? trim($ensureValue) : null;
        if ($ensureValue && ! isset($options[$ensureValue])) {
            $options[$ensureValue] = $ensureValue;
            ksort($options);
        }

        return $options;
    }
}

if (! function_exists('clock_hour_options')) {
    /**
     * Build integer hour picker options (0..23 or 1..24) with human-readable 24h + 12h labels.
     *
     * @return array<int, string>
     */
    function clock_hour_options(int $fromHour = 0, int $toHour = 23): array
    {
        $options = [];
        for ($h = $fromHour; $h <= $toHour; $h++) {
            $options[$h] = $h === 24
                ? '24:00 — 12:00 AM (Midnight)'
                : sprintf('%02d:00 — %s', $h, Carbon::createFromTime($h, 0)->format('g:i A'));
        }

        return $options;
    }
}

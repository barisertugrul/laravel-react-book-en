<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\WorkingHour;
use Carbon\CarbonImmutable;

/**
 * Works out the times that can be booked for a service on a given day.
 * The class only calculates; it changes nothing, which makes it easy to test.
 */
class Availability
{
    /** Offer a time every N minutes (09:00, 09:15, 09:30...) */
    public const STEP_MINUTES = 15;

    /** How many minutes from now the earliest booking can be */
    public const MIN_NOTICE_MINUTES = 60;

    /** How many days ahead customers can book */
    public const BOOKING_WINDOW_DAYS = 14;

    /**
     * @return list<string> ["09:00", "09:15", ...]
     */
    public function slots(Service $service, CarbonImmutable $date): array
    {
        $date = $date->startOfDay();

        if (! $this->isBookableDate($date)) {
            return [];
        }

        $hours = WorkingHour::where('weekday', $date->dayOfWeekIso)->first();

        if (! $hours?->is_open) {
            return [];
        }

        $open = $date->setTimeFromTimeString($hours->opens_at);
        $close = $date->setTimeFromTimeString($hours->closes_at);
        $earliest = CarbonImmutable::now()->addMinutes(self::MIN_NOTICE_MINUTES);

        // Fetch the day's booked ranges in one query; no queries inside the loop.
        $busy = Appointment::active()->overlapping($open, $close)->get(['starts_at', 'ends_at']);

        $slots = [];

        for ($start = $open; $start->addMinutes($service->duration) <= $close; $start = $start->addMinutes(self::STEP_MINUTES)) {
            $end = $start->addMinutes($service->duration);

            if ($start < $earliest) {
                continue;
            }

            $taken = $busy->contains(
                fn (Appointment $appointment) => $appointment->starts_at < $end && $start < $appointment->ends_at,
            );

            if (! $taken) {
                $slots[] = $start->format('H:i');
            }
        }

        return $slots;
    }

    public function isBookableDate(CarbonImmutable $date): bool
    {
        $today = CarbonImmutable::today();

        return $date->betweenIncluded($today, $today->addDays(self::BOOKING_WINDOW_DAYS));
    }

    /**
     * The coming days, and whether each one is open.
     *
     * @return list<array{date: string, open: bool}>
     */
    public function days(): array
    {
        $openDays = WorkingHour::where('is_open', true)->pluck('weekday')->all();
        $today = CarbonImmutable::today();

        return collect(range(0, self::BOOKING_WINDOW_DAYS))
            ->map(fn (int $i) => $today->addDays($i))
            ->map(fn (CarbonImmutable $day) => [
                'date' => $day->toDateString(),
                'open' => in_array($day->dayOfWeekIso, $openDays, true),
            ])
            ->all();
    }
}

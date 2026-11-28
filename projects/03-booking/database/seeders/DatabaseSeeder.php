<?php

namespace Database\Seeders;

use App\Enums\AppointmentStatus;
use App\Models\Service;
use App\Models\User;
use App\Models\WorkingHour;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        // Monday-Saturday 09:00-19:00 (Saturday until 17:00), closed on Sunday
        foreach (range(1, 7) as $weekday) {
            WorkingHour::create([
                'weekday' => $weekday,
                'is_open' => $weekday !== 7,
                'opens_at' => '09:00',
                'closes_at' => $weekday === 6 ? '17:00' : '19:00',
            ]);
        }

        $services = collect([
            ['Haircut', 30, 35],
            ['Beard Trim', 15, 15],
            ['Haircut + Beard', 45, 45],
            ['Blow-dry', 30, 25],
            ['Hair Coloring', 90, 90],
        ])->map(fn ($s) => Service::create(['name' => $s[0], 'duration' => $s[1], 'price' => $s[2]]));

        // A few sample appointments on every open day, this week and next
        $customers = ['James Carter', 'Olivia Brown', 'Michael Davis', 'Sophia Wilson', 'Daniel Moore', 'Emily Taylor', 'Ryan Anderson', 'Grace Thomas'];
        $plan = [['09:30', 0], ['10:15', 2], ['11:30', 4], ['14:00', 1], ['15:00', 3], ['16:30', 0]];
        $monday = CarbonImmutable::now()->startOfWeek();

        foreach (range(0, 12) as $dayOffset) {
            $day = $monday->addDays($dayOffset);

            if ($day->isSunday()) {
                continue;
            }

            foreach ($plan as $i => [$time, $serviceIndex]) {
                // Leave some times free every day
                if (($dayOffset + $i) % 3 === 0) {
                    continue;
                }

                $service = $services[$serviceIndex];
                $start = $day->setTimeFromTimeString($time);
                $status = match (true) {
                    $start->isPast() => AppointmentStatus::Completed,
                    ($dayOffset + $i) % 7 === 0 => AppointmentStatus::Cancelled,
                    default => AppointmentStatus::Confirmed,
                };

                $service->appointments()->create([
                    'customer_name' => $customers[($dayOffset * 3 + $i) % count($customers)],
                    'customer_email' => 'customer'.($dayOffset * 10 + $i).'@example.com',
                    'customer_phone' => '+1 212 555 '.str_pad((string) ($dayOffset * 10 + $i), 4, '0', STR_PAD_LEFT),
                    'starts_at' => $start,
                    'ends_at' => $start->addMinutes($service->duration),
                    'status' => $status,
                ]);
            }
        }
    }
}

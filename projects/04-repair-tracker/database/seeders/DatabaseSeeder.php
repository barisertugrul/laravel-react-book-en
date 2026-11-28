<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TicketStatus;
use App\Models\Customer;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com', 'role' => Role::Admin]);
        $alex = User::factory()->create(['name' => 'Alex Rivera', 'email' => 'alex@example.com', 'role' => Role::Technician]);
        $maria = User::factory()->create(['name' => 'Maria Chen', 'email' => 'maria@example.com', 'role' => Role::Technician]);

        $devices = [
            ['Phone', 'Apple', 'iPhone 13', 'Cracked screen, touch not working', 'Case', 180],
            ['Phone', 'Samsung', 'Galaxy S22', 'Won\'t charge', null, 60],
            ['Laptop', 'Lenovo', 'IdeaPad 5', 'Won\'t turn on, charging light is on', 'Charger', 120],
            ['Laptop', 'Asus', 'Vivobook 15', 'Water spilled on the keyboard', 'Charger, bag', 150],
            ['Tablet', 'Apple', 'iPad 9', 'Battery drains quickly', null, 110],
            ['Phone', 'Xiaomi', 'Redmi Note 12', 'No sound from the speaker', null, 45],
            ['Desktop', 'Dell', 'OptiPlex 7090', 'Blue screen errors', 'Power cable', null],
            ['Phone', 'Google', 'Pixel 7', 'Blurry camera', 'Case', 55],
            ['Laptop', 'HP', 'Pavilion 15', 'Very loud fan', 'Charger', 60],
            ['Game console', 'Sony', 'PlayStation 5', 'No picture over HDMI', 'Controller', 140],
            ['Phone', 'Apple', 'iPhone 11', 'Face ID not working', null, 160],
            ['Smartwatch', 'Apple', 'Watch SE', 'Cracked screen glass', 'Band', 90],
        ];
        $names = ['James Carter', 'Olivia Brown', 'Michael Davis', 'Sophia Wilson', 'Daniel Moore', 'Emily Taylor', 'Ryan Anderson', 'Grace Thomas', 'Nathan Clark', 'Chloe Lewis'];

        // Move every ticket to a different stage, building its status history along the way
        $paths = [
            [],
            ['diagnosing'],
            ['diagnosing', 'waiting_approval'],
            ['diagnosing', 'repairing'],
            ['diagnosing', 'repairing', 'ready'],
            ['diagnosing', 'repairing', 'ready', 'delivered'],
            ['diagnosing', 'cancelled'],
        ];
        $notes = [
            'diagnosing' => 'Started looking at the device.',
            'waiting_approval' => 'Found a motherboard fault; waiting for your approval.',
            'repairing' => 'Parts ordered, repair started.',
            'ready' => 'Repair finished and tested.',
            'delivered' => 'Picked up by the customer.',
            'cancelled' => 'The customer declined the repair.',
        ];

        foreach ($devices as $i => [$type, $brand, $model, $problem, $accessories, $cost]) {
            $customer = Customer::create([
                'name' => $names[$i % count($names)],
                'phone' => '212555'.str_pad((string) (100 + $i * 7), 4, '0', STR_PAD_LEFT),
                'email' => 'customer'.$i.'@example.com',
            ]);
            $technician = [$alex, $maria, null][$i % 3];
            $path = $paths[$i % count($paths)];
            $at = CarbonImmutable::now()->subDays(12 - $i)->setTime(10, 0);

            $ticket = $customer->tickets()->create([
                'device_type' => $type, 'brand' => $brand, 'model' => $model,
                'serial_number' => strtoupper(substr(md5($model.$i), 0, 10)),
                'problem' => $problem, 'accessories' => $accessories, 'estimated_cost' => $cost,
                'assigned_to' => $path ? ($technician ?? $alex)->id : $technician?->id,
                'status' => $path ? end($path) : 'received',
                'final_cost' => in_array('ready', $path, true) ? $cost : null,
            ]);
            $ticket->forceFill(['created_at' => $at])->saveQuietly();

            $ticket->events()->create(['user_id' => $admin->id, 'to_status' => 'received', 'note' => 'Device received.', 'created_at' => $at]);
            $from = 'received';
            foreach ($path as $step => $to) {
                $ticket->events()->create([
                    'user_id' => ($technician ?? $alex)->id,
                    'from_status' => $from, 'to_status' => $to, 'note' => $notes[$to],
                    'created_at' => $at->addHours(($step + 1) * 20),
                ]);
                $from = $to;
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Actions\CancelInvoice;
use App\Actions\CreateInvoice;
use App\Actions\RecordPayment;
use App\Enums\ContactType;
use App\Models\Contact;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        $customers = collect([
            ['Northwind Architects LLC', '84-1029374', 'New York'],
            ['Harbor Café', '77-2301948', 'New Jersey'],
            ['Brightline Textiles Inc.', '01-9283746', 'Pennsylvania'],
            ['Emily Taylor', null, null],
            ['Bluebird Dental Clinic', '66-5019283', 'New York'],
        ])->map(fn ($c) => Contact::create([
            'type' => ContactType::Customer, 'name' => $c[0], 'tax_number' => $c[1], 'tax_office' => $c[2],
            'email' => 'accounts@example.com', 'phone' => '(212) 555-'.rand(1000, 9999),
        ]));

        $suppliers = collect([
            ['Cloudnest Hosting', '33-1920485', 'California'],
            ['Paper Trail Office Supply', '55-0291837', 'New York'],
            ['QuickShip Couriers', '90-8172635', 'New Jersey'],
        ])->map(fn ($s) => Contact::create([
            'type' => ContactType::Supplier, 'name' => $s[0], 'tax_number' => $s[1], 'tax_office' => $s[2],
        ]));

        $services = [
            ['Website design', '1', '8500', 20],
            ['Monthly maintenance and support', '1', '450', 20],
            ['Logo and brand identity', '1', '2400', 20],
            ['Social media management', '1', '1200', 20],
            ['Photo shoot (hour)', '3', '150', 20],
            ['Training workbook', '5', '34.90', 0],
        ];
        $purchases = [
            ['Server rental', '1', '185', 20],
            ['Copy paper (box)', '4', '45.90', 20],
            ['Courier delivery', '12', '12.50', 5],
        ];

        $create = new CreateInvoice;
        $pay = new RecordPayment;
        $today = CarbonImmutable::today();

        // Over the last twelve months, oldest first, so numbers follow the dates
        $plan = [];
        foreach (range(11, 0) as $monthsAgo) {
            foreach (range(1, rand(2, 4)) as $i) {
                $plan[] = ['sales', $today->subMonths($monthsAgo)->startOfMonth()->addDays(rand(0, 25))];
            }
            $plan[] = ['purchase', $today->subMonths($monthsAgo)->startOfMonth()->addDays(rand(0, 25))];
        }
        usort($plan, fn ($a, $b) => $a[1] <=> $b[1]);

        foreach ($plan as $n => [$type, $date]) {
            if ($date->isAfter($today)) {
                $date = $today;
            }
            $source = $type === 'sales' ? $services : $purchases;
            $lines = collect($source)->shuffle()->take(rand(1, 3))->map(fn ($l) => [
                'description' => $l[0],
                'quantity' => $l[1],
                'unit_price' => Money::parse($l[2]),
                'discount_rate' => rand(0, 3) === 0 ? 10 : 0,
                'vat_rate' => $l[3],
            ])->values()->all();

            $invoice = $create->handle([
                'type' => $type,
                'contact_id' => ($type === 'sales' ? $customers : $suppliers)->random()->id,
                'issue_date' => $date->toDateString(),
                'due_date' => $date->addDays(30)->toDateString(),
            ], $lines);

            // Cancel one invoice, so "Cancelled" shows up in the list and the PDF
            if ($n === 7) {
                (new CancelInvoice)->handle($invoice, 'Issued to the wrong contact; will be reissued.');

                continue;
            }

            // Most old invoices are paid, some partly paid, most new ones still open
            $age = $date->diffInDays($today);
            $roll = rand(1, 10);
            if ($type === 'sales' && $n % 5 === 3 && $age > 10) {
                // Half payment on one in five invoices, so "Partly paid" shows up too
                $pay->handle($invoice, intdiv($invoice->total, 2), $date->addDays(7)->min($today)->toDateString(), 'cash', $user, 'Rest at the end of the month');
            } elseif ($age > 45 && $roll <= 7 || $age > 15 && $roll <= 3) {
                $pay->handle($invoice, $invoice->total, $date->addDays(rand(5, min(40, max(5, (int) $age))))->min($today)->toDateString(), 'bank_transfer', $user);
            }
        }
    }
}

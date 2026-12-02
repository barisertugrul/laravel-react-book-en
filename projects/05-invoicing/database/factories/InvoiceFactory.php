<?php

namespace Database\Factories;

use App\Enums\InvoiceType;
use App\Models\Contact;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * A simple invoice for tests: $1,000.00 + 20% VAT = $1,200.00.
 * For invoices with lines and real calculations, use the CreateInvoice action.
 *
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => InvoiceType::Sales,
            'number' => 'INV-'.now()->year.'-'.fake()->unique()->numerify('####'),
            'contact_id' => Contact::factory(),
            'issue_date' => today(),
            'due_date' => today()->addDays(30),
            'subtotal' => 100000,
            'discount_total' => 0,
            'vat_total' => 20000,
            'total' => 120000,
            'paid_total' => 0,
        ];
    }

    public function overdue(int $days = 10): static
    {
        return $this->state(['issue_date' => today()->subDays($days + 30), 'due_date' => today()->subDays($days)]);
    }
}

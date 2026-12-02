<?php

namespace App\Actions;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPayment
{
    /**
     * @param  int  $amount  cents
     */
    public function handle(Invoice $invoice, int $amount, string $paidAt, string $method, User $by, ?string $note = null): Payment
    {
        // A lock, so two payments entered at once can't both pass the remaining-amount check
        return Cache::lock("invoice-payment:{$invoice->id}", 10)->block(5, function () use ($invoice, $amount, $paidAt, $method, $by, $note) {
            $invoice->refresh(); // read the current remaining amount once we hold the lock

            if ($invoice->isCancelled()) {
                throw ValidationException::withMessages(['amount' => 'You can\'t record a payment on a canceled invoice.']);
            }

            if ($amount > $invoice->remaining) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment can\'t be more than the remaining amount ('.Money::format($invoice->remaining).').',
                ]);
            }

            return DB::transaction(function () use ($invoice, $amount, $paidAt, $method, $by, $note) {
                $payment = $invoice->payments()->create([
                    'user_id' => $by->id,
                    'paid_at' => $paidAt,
                    'amount' => $amount,
                    'method' => $method,
                    'note' => $note,
                ]);

                // Tek bir UPDATE sorgusu: paid_total = paid_total + ?
                $invoice->increment('paid_total', $amount);

                return $payment;
            });
        });
    }
}

<?php

namespace App\Actions;

use App\Models\Invoice;
use Illuminate\Validation\ValidationException;

/**
 * Invoices are never deleted, only canceled (see "Security review").
 * A canceled invoice stays on record with its number, but leaves balances and reports.
 */
class CancelInvoice
{
    public function handle(Invoice $invoice, string $reason): Invoice
    {
        if ($invoice->isCancelled()) {
            throw ValidationException::withMessages(['reason' => 'This invoice is already canceled.']);
        }

        if ($invoice->paid_total > 0) {
            throw ValidationException::withMessages([
                'reason' => 'An invoice with payments can\'t be canceled. Create a refund (reversing) entry first.',
            ]);
        }

        $invoice->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);

        return $invoice;
    }
}

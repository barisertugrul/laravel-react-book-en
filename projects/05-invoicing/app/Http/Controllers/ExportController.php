<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Downloads invoices as a CSV file that opens in Excel.
 * No extra package needed; for a real .xlsx, see Exercise 5.
 */
class ExportController extends Controller
{
    public function __invoke(Request $request): StreamedResponse
    {
        $query = InvoiceController::filtered($request)->with('contact:id,name')->orderBy('issue_date');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');

            // UTF-8 BOM: so Excel reads accented characters (Zoë, Müller) correctly
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Number', 'Type', 'Contact', 'Date', 'Due', 'Net', 'VAT', 'Total', 'Paid', 'Remaining', 'Status']);

            // lazy(): reads thousands of invoices in chunks instead of loading them all at once
            foreach ($query->lazy(500) as $i) {
                fputcsv($out, [
                    $i->number,
                    $i->type->label(),
                    $i->contact->name,
                    $i->issue_date->format('Y-m-d'),
                    $i->due_date->format('Y-m-d'),
                    self::decimal($i->subtotal - $i->discount_total),
                    self::decimal($i->vat_total),
                    self::decimal($i->total),
                    self::decimal($i->paid_total),
                    self::decimal($i->remaining),
                    $i->status,
                ]);
            }

            fclose($out);
        }, 'invoices-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** 125050 → "1250.50": a plain number Excel can add up (no "$", no thousands separator) */
    private static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) abs($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}

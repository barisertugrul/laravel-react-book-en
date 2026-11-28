<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Barryvdh\DomPDF\Facade\Pdf;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/** The receipt with a tracking QR code that the customer gets when they drop off a device. */
class TicketReceiptController extends Controller
{
    public function __invoke(Ticket $ticket): Response
    {
        Gate::authorize('view', $ticket);

        $qr = (new Writer(new ImageRenderer(new RendererStyle(140, 0), new SvgImageBackEnd())))
            ->writeString($ticket->tracking_url);

        $pdf = Pdf::loadView('pdf.ticket', [
            'ticket' => $ticket->load('customer'),
            // dompdf can draw an SVG given to <img> as a data URI
            'qr' => 'data:image/svg+xml;base64,'.base64_encode($qr),
            'business' => config('app.name'),
        ])->setPaper('a5');

        return $pdf->download("{$ticket->code}.pdf");
    }
}

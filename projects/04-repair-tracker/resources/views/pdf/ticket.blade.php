<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $ticket->code }}</title>
<style>
    /* DejaVu Sans covers characters outside Latin-1 in dompdf */
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #111; }
    h1 { font-size: 16px; margin: 0; }
    .muted { color: #666; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    td, th { border: 1px solid #ccc; padding: 5px; text-align: left; vertical-align: top; }
    th { background: #f3f3f3; width: 32%; }
    .header td { border: none; padding: 0; }
    .code { font-size: 18px; font-weight: bold; letter-spacing: 1px; }
    .terms { margin-top: 12px; font-size: 8px; color: #555; }
    .sign td { border: none; padding-top: 30px; text-align: center; }
</style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <h1>{{ $business }}</h1>
                <div class="muted">Repair Drop-off Receipt</div>
                <div class="code" style="margin-top:8px">{{ $ticket->code }}</div>
                <div class="muted">{{ $ticket->created_at->format('M j, Y H:i') }}</div>
            </td>
            <td style="text-align:right; width:90px">
                <img src="{{ $qr }}" width="80" height="80" alt="">
                <div class="muted" style="font-size:7px">Track your repair</div>
            </td>
        </tr>
    </table>

    <table>
        <tr><th>Customer</th><td>{{ $ticket->customer->name }}</td></tr>
        <tr><th>Phone</th><td>{{ $ticket->customer->phone }}</td></tr>
        <tr><th>Device</th><td>{{ $ticket->device_type }} · {{ $ticket->brand }} {{ $ticket->model }}</td></tr>
        <tr><th>Serial no.</th><td>{{ $ticket->serial_number ?: '—' }}</td></tr>
        <tr><th>Problem</th><td>{{ $ticket->problem }}</td></tr>
        <tr><th>Accessories</th><td>{{ $ticket->accessories ?: '—' }}</td></tr>
        <tr><th>Estimated cost</th><td>{{ $ticket->estimated_cost ? '$'.number_format($ticket->estimated_cost, 2) : 'We\'ll let you know after diagnosis' }}</td></tr>
    </table>

    <p class="terms">
        Check your repair status at {{ route('tracking.lookup') }} with your service number and the last 4 digits of your phone.
        Devices must be picked up within 90 days of the ready notice. Backing up your data is your responsibility.
    </p>

    <table class="sign">
        <tr><td>Dropped off by (customer)</td><td>Received by</td></tr>
    </table>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="UTF-8">
    <title>{{ __('salonhub.invoice.title') }} - {{ $booking->booking_code }}</title>
    <style>
        body { font-family: 'DejaVu Sans', sans-serif; color: #1C1C19; background: #FFF; font-size: 13px; line-height: 1.5; margin: 0; padding: 28px; }
        .header { border-bottom: 2px solid #B8924A; padding-bottom: 16px; margin-bottom: 20px; display: table; width: 100%; }
        .header-left { display: table-cell; vertical-align: top; }
        .header-right { display: table-cell; vertical-align: top; text-align: right; }
        .brand { font-size: 22px; font-weight: bold; color: #000; }
        .gold { color: #795916; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
        .grid { display: table; width: 100%; margin-bottom: 20px; }
        .col { display: table-cell; width: 50%; vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 12px; }
        table.items th { background: #F6F3EE; text-align: left; padding: 10px; border-bottom: 1px solid #D0C4BE; font-size: 12px; }
        table.items td { padding: 10px; border-bottom: 1px solid #EBE8E3; }
        .totals { width: 45%; margin-left: auto; margin-top: 16px; }
        .totals td { padding: 5px 8px; }
        .totals .grand { font-weight: bold; font-size: 15px; border-top: 2px solid #000; }
        .footer { margin-top: 32px; border-top: 1px solid #D0C4BE; padding-top: 12px; text-align: center; color: #4D4540; font-size: 11px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-left">
            <div class="brand">SalonHub</div>
            <div class="gold">{{ __('salonhub.invoice.issued_by') }}</div>
        </div>
        <div class="header-right">
            <strong>{{ __('salonhub.invoice.title') }}</strong><br>
            <span>{{ __('salonhub.booking.booking_code') }}: <strong>{{ $booking->booking_code }}</strong></span><br>
            <span>{{ $booking->booking_date->format('d M Y') }} · {{ $booking->start_at->format('h:i A') }}</span>
        </div>
    </div>

    <div class="grid">
        <div class="col">
            <strong>{{ __('salonhub.invoice.salon_details') }}</strong><br>
            {{ $locale === 'hi' ? ($booking->salon->name_hi ?: $booking->salon->name_en) : $booking->salon->name_en }}<br>
            {{ $booking->salon->address_line }}, {{ $booking->salon->area }}<br>
            {{ $booking->salon->city }} - {{ $booking->salon->pin_code }}<br>
            {{ $booking->salon->phone }}
        </div>
        <div class="col" style="text-align: right;">
            <strong>{{ __('salonhub.invoice.customer_details') }}</strong><br>
            {{ $booking->customer->name }}<br>
            {{ $booking->customer->email }}<br>
            {{ $booking->customer->phone }}<br>
            Status: <strong>{{ __('salonhub.status.' . $booking->status) }}</strong>
        </div>
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>{{ __('salonhub.invoice.service') }}</th>
                <th>{{ __('salonhub.invoice.stylist') }}</th>
                <th>{{ __('salonhub.invoice.duration') }}</th>
                <th style="text-align: right;">{{ __('salonhub.invoice.amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($booking->services as $item)
            <tr>
                <td>{{ $locale === 'hi' ? ($item->service_name_hi ?: $item->service_name_en) : $item->service_name_en }}</td>
                <td>{{ $booking->worker?->name ?? __('salonhub.salon.any_stylist') }}</td>
                <td>{{ $item->duration_minutes }} min</td>
                <td style="text-align: right;">INR {{ number_format($item->price_inr) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>{{ __('salonhub.booking.subtotal') }}</td>
            <td style="text-align: right;">INR {{ number_format($booking->subtotal_inr) }}</td>
        </tr>
        @if($booking->discount_inr > 0)
        <tr>
            <td>{{ __('salonhub.booking.discount') }}</td>
            <td style="text-align: right;">- INR {{ number_format($booking->discount_inr) }}</td>
        </tr>
        @endif
        <tr>
            <td>{{ __('salonhub.booking.tax') }}</td>
            <td style="text-align: right;">INR {{ number_format($booking->tax_inr) }}</td>
        </tr>
        <tr class="grand">
            <td>{{ __('salonhub.booking.total') }}</td>
            <td style="text-align: right;">INR {{ number_format($booking->total_amount_inr) }}</td>
        </tr>
        <tr>
            <td>Paid</td>
            <td style="text-align: right;">INR {{ number_format($booking->paid_amount_inr) }}</td>
        </tr>
    </table>

    <div class="footer">
        {{ __('salonhub.invoice.thank_you') }}
    </div>
</body>
</html>

@php
    /** @var \App\Models\Invoice $invoice */
    $letterhead = config('cats.invoice');
    $lines = $invoice->services ?? [];
    $money = fn ($value) => number_format((float) $value, 2);
    $paidOn = $invoice->paid_date ?? $invoice->paid_at;
@endphp
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 28px 30px; }

        body {
            font-family: Helvetica, sans-serif;
            font-size: 9pt;
            color: #1a1a1a;
        }

        table { border-collapse: collapse; width: 100%; }

        .head-logo { width: 84px; vertical-align: top; }
        .head-logo img { width: 80px; }

        .head-brand {
            vertical-align: top;
            padding-top: 6px;
            font-size: 13.5pt;
            font-family: Helvetica-Bold, sans-serif;
            line-height: 1.25;
        }
        .head-brand .brand-kicker {
            font-family: Helvetica-Bold, sans-serif;
            font-size: 7.5pt;
            color: #D87E45;
        }
        .brand-accent { color: #D87E45; }

        .head-title {
            text-align: right;
            vertical-align: top;
            font-family: Helvetica-Bold, sans-serif;
            font-size: 34pt;
            color: #4D4D4D;
        }

        .company { font-size: 9.5pt; line-height: 1.55; }
        .company .bp,
        .company .legal { font-family: Helvetica-Bold, sans-serif; }
        .company .site { text-decoration: underline; }

        .summary { width: 100%; }
        .summary td {
            border: 1px solid #1a1a1a;
            padding: 3px 7px;
            font-size: 9.5pt;
        }
        .summary .label {
            background: #D87E45;
            font-family: Helvetica-Bold, sans-serif;
            width: 46%;
        }
        .summary .value { text-align: center; font-family: Helvetica-Bold, sans-serif; }

        .parties { margin-top: 14px; font-size: 9.5pt; line-height: 1.55; }
        .parties .heading { font-family: Helvetica-Bold, sans-serif; }

        .items {
            margin-top: 16px;
            table-layout: fixed;
            border: 1px solid #1a1a1a;
        }
        .items th {
            background: #D87E45;
            border: 1px solid #1a1a1a;
            font-family: Helvetica-Bold, sans-serif;
            font-size: 9.5pt;
            padding: 4px 3px;
        }
        .items td {
            border-left: 1px dotted #4D4D4D;
            border-right: 1px dotted #4D4D4D;
            border-bottom: 1px dotted #b4b4b4;
            padding: 4px 3px;
            font-size: 9pt;
        }
        .items .col-date { width: 13%; text-align: center; }
        .items .col-service { width: 40%; text-align: center; }
        .items .col-rate { width: 14%; text-align: center; }
        .items .col-qty { width: 15%; text-align: center; }
        .items .col-amount { width: 18%; text-align: center; }

        .totals { margin-top: 0; width: 100%; }
        .totals td {
            border: 1px solid #1a1a1a;
            padding: 5px 7px;
            font-size: 9.5pt;
        }
        .totals .spacer { border: none; width: 52%; }
        .totals .label {
            background: #D87E45;
            font-family: Helvetica-Bold, sans-serif;
            width: 26%;
        }
        .totals .value { text-align: right; font-family: Helvetica-Bold, sans-serif; }

        .paid-stamp {
            margin-top: 22px;
            text-align: center;
        }
        .paid-stamp span {
            display: inline-block;
            border: 3px solid #2e7d32;
            color: #2e7d32;
            font-family: Helvetica-Bold, sans-serif;
            font-size: 22pt;
            letter-spacing: 4px;
            padding: 4px 22px;
        }

        .thanks {
            margin-top: 18px;
            text-align: center;
            font-size: 9.5pt;
            line-height: 1.6;
        }
        .tagline {
            margin-top: 6px;
            text-align: center;
            font-family: Helvetica-Oblique, sans-serif;
        }
    </style>
</head>
<body>

<table>
    <tr>
        <td class="head-logo">
            <img src="{{ $logo }}" alt="">
        </td>
        <td class="head-brand">
            <div class="brand-kicker">Creative Abilities Therapy Services</div>
            Empowering Every <span class="brand-accent">Child,</span><br>
            Embracing Every <span class="brand-accent">Ability</span>
        </td>
        <td class="head-title">RECEIPT</td>
    </tr>
</table>

<table style="margin-top: 10px;">
    <tr>
        <td style="width: 58%; vertical-align: top;">
            <div class="company">
                <div class="bp">Business Partner # {{ $letterhead['business_partner_number'] }}</div>
                <div class="legal">{{ $letterhead['legal_name'] }}</div>
                <div>{{ $letterhead['street'] }}</div>
                <div>{{ $letterhead['city_line'] }}</div>
                <div>{{ $letterhead['phone'] }}</div>
                <div class="site">{{ $letterhead['website'] }}</div>
            </div>
        </td>
        <td style="width: 42%; vertical-align: top;">
            <table class="summary">
                <tr>
                    <td class="label">Receipt #:</td>
                    <td class="value">{{ $invoice->receiptNumber() }}</td>
                </tr>
                <tr>
                    <td class="label">Payment Date:</td>
                    <td class="value">{{ $paidOn?->format('Y-M-d') ?? '' }}</td>
                </tr>
                <tr>
                    <td class="label">Invoice #:</td>
                    <td class="value">{{ $invoice->invoice_id ?? $invoice->id }}</td>
                </tr>
                <tr>
                    <td class="label">Invoice Date:</td>
                    <td class="value">{{ $invoice->invoice_date?->format('Y-M-d') ?? '' }}</td>
                </tr>
                <tr>
                    <td class="label">Payment Method:</td>
                    <td class="value">{{ $invoice->payment_method ?? 'Not recorded' }}</td>
                </tr>
                @if (filled($invoice->payment_reference))
                    <tr>
                        <td class="label">Reference:</td>
                        <td class="value">{{ $invoice->payment_reference }}</td>
                    </tr>
                @endif
            </table>
        </td>
    </tr>
</table>

<table class="parties">
    <tr>
        <td style="width: 58%; vertical-align: top;">
            <div class="heading">RECEIVED FROM:</div>
            <div>{{ $billTo['name'] }}</div>
            @foreach ($billTo['address'] as $addressLine)
                <div>{{ $addressLine }}</div>
            @endforeach
        </td>
        <td style="width: 42%; vertical-align: top;">
            <div class="heading">CLIENT:</div>
            <div>{{ $clientDetails['name'] }}</div>
            <div>{{ $clientDetails['date_of_birth'] }}</div>
            <div>{{ $clientDetails['number'] }}</div>
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th class="col-date">Date</th>
            <th class="col-service">Service Provided</th>
            <th class="col-rate">Rate</th>
            <th class="col-qty">Quantity</th>
            <th class="col-amount">Amount</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($lines as $line)
            @php
                $quantity = (float) ($line['numberOfSessions'] ?? 0);
                $rate = (float) ($line['rate_numeric'] ?? 0);
                $lineDate = $line['date'] ?? $invoice->invoice_date?->format('Y-M-d');
            @endphp
            <tr>
                <td class="col-date">{{ $lineDate }}</td>
                <td class="col-service">{{ $line['name'] ?? '' }}</td>
                <td class="col-rate">{{ $money($rate) }}</td>
                <td class="col-qty">{{ $money($quantity) }}</td>
                <td class="col-amount">{{ $money($rate * $quantity) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<table class="totals">
    <tr>
        <td class="spacer"></td>
        <td class="label">Invoice Total</td>
        <td class="value">CA${{ $money($invoice->total) }}</td>
    </tr>
    <tr>
        <td class="spacer"></td>
        <td class="label">Amount Paid</td>
        <td class="value">CA${{ $money($invoice->total) }}</td>
    </tr>
    <tr>
        <td class="spacer"></td>
        <td class="label">Balance</td>
        <td class="value">CA$0.00</td>
    </tr>
</table>

<div class="paid-stamp"><span>PAID</span></div>

<div class="thanks">
    Thank you for your payment. Please keep this receipt for your records
    and for submission to your insurance provider.
</div>
<div class="tagline">{{ $letterhead['tagline'] }}</div>

</body>
</html>

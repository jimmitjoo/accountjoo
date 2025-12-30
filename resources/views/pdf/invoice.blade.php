<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Faktura #{{ str_pad($invoice->invoice_number, 4, '0', STR_PAD_LEFT) }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #333;
            margin: 0;
            padding: 20px;
        }
        .invoice-header {
            display: table;
            width: 100%;
            margin-bottom: 30px;
        }
        .invoice-header-left {
            display: table-cell;
            width: 60%;
            vertical-align: top;
        }
        .invoice-header-right {
            display: table-cell;
            width: 40%;
            vertical-align: top;
            text-align: right;
        }
        .company-name {
            font-size: 18pt;
            font-weight: bold;
            color: #4f46e5;
            margin-bottom: 5px;
        }
        .company-info {
            font-size: 9pt;
            color: #666;
            line-height: 1.6;
        }
        .invoice-title {
            font-size: 24pt;
            font-weight: bold;
            color: #333;
            margin-bottom: 10px;
        }
        .invoice-meta {
            font-size: 9pt;
            color: #666;
        }
        .invoice-meta table {
            margin-left: auto;
        }
        .invoice-meta td {
            padding: 2px 0;
        }
        .invoice-meta td:first-child {
            text-align: right;
            padding-right: 10px;
            color: #888;
        }
        .customer-box {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 15px;
            margin-bottom: 30px;
        }
        .customer-label {
            font-size: 8pt;
            color: #888;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .customer-name {
            font-size: 12pt;
            font-weight: bold;
        }
        .customer-address {
            font-size: 10pt;
            color: #666;
            line-height: 1.6;
        }
        table.lines {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        table.lines th {
            background-color: #4f46e5;
            color: white;
            padding: 10px 8px;
            text-align: left;
            font-size: 9pt;
            font-weight: 600;
        }
        table.lines th.text-right {
            text-align: right;
        }
        table.lines td {
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .text-right {
            text-align: right;
        }
        .totals-box {
            float: right;
            width: 250px;
        }
        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 8px;
        }
        .totals-table td:first-child {
            text-align: left;
            color: #666;
        }
        .totals-table td:last-child {
            text-align: right;
        }
        .total-row {
            background-color: #4f46e5;
            color: white;
            font-size: 14pt;
            font-weight: bold;
        }
        .total-row td {
            padding: 12px 8px;
        }
        .payment-box {
            clear: both;
            margin-top: 50px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 20px;
        }
        .payment-title {
            font-size: 11pt;
            font-weight: bold;
            margin-bottom: 15px;
            color: #4f46e5;
        }
        .payment-info {
            display: table;
            width: 100%;
        }
        .payment-col {
            display: table-cell;
            width: 33%;
            vertical-align: top;
        }
        .payment-label {
            font-size: 8pt;
            color: #888;
            text-transform: uppercase;
            margin-bottom: 3px;
        }
        .payment-value {
            font-size: 12pt;
            font-weight: bold;
        }
        .ocr-number {
            font-family: monospace;
            font-size: 14pt;
            letter-spacing: 2px;
        }
        .notes {
            margin-top: 30px;
            padding: 15px;
            background-color: #fffbeb;
            border: 1px solid #fcd34d;
            font-size: 9pt;
        }
        .notes-title {
            font-weight: bold;
            margin-bottom: 5px;
        }
        .footer {
            position: fixed;
            bottom: 20px;
            left: 20px;
            right: 20px;
            text-align: center;
            font-size: 8pt;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
        }
    </style>
</head>
<body>
    <div class="invoice-header">
        <div class="invoice-header-left">
            <div class="company-name">{{ $invoice->organization->name }}</div>
            <div class="company-info">
                @if($invoice->organization->org_number)
                    Org.nr: {{ $invoice->organization->org_number }}<br>
                @endif
            </div>
        </div>
        <div class="invoice-header-right">
            <div class="invoice-title">FAKTURA</div>
            <div class="invoice-meta">
                <table>
                    <tr>
                        <td>Fakturanummer:</td>
                        <td><strong>{{ str_pad($invoice->invoice_number, 4, '0', STR_PAD_LEFT) }}</strong></td>
                    </tr>
                    <tr>
                        <td>Fakturadatum:</td>
                        <td>{{ $invoice->invoice_date->format('Y-m-d') }}</td>
                    </tr>
                    <tr>
                        <td>Förfallodatum:</td>
                        <td>{{ $invoice->due_date->format('Y-m-d') }}</td>
                    </tr>
                    @if($invoice->reference)
                    <tr>
                        <td>Er referens:</td>
                        <td>{{ $invoice->reference }}</td>
                    </tr>
                    @endif
                </table>
            </div>
        </div>
    </div>

    <div class="customer-box">
        <div class="customer-label">Faktureras</div>
        <div class="customer-name">{{ $invoice->customer->name }}</div>
        <div class="customer-address">
            @if($invoice->customer->org_number)
                Org.nr: {{ $invoice->customer->org_number }}<br>
            @endif
            @if($invoice->customer->address)
                {{ $invoice->customer->address }}<br>
            @endif
            @if($invoice->customer->postal_code || $invoice->customer->city)
                {{ $invoice->customer->postal_code }} {{ $invoice->customer->city }}
            @endif
        </div>
    </div>

    <table class="lines">
        <thead>
            <tr>
                <th>Beskrivning</th>
                <th class="text-right" style="width: 80px;">Antal</th>
                <th class="text-right" style="width: 100px;">Pris</th>
                <th class="text-right" style="width: 60px;">Moms</th>
                <th class="text-right" style="width: 120px;">Belopp</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoice->lines as $line)
            <tr>
                <td>{{ $line->description }}</td>
                <td class="text-right">{{ number_format($line->quantity, 2, ',', ' ') }}</td>
                <td class="text-right">{{ number_format($line->unit_price, 2, ',', ' ') }} kr</td>
                <td class="text-right">{{ $line->vat_rate }}%</td>
                <td class="text-right">{{ number_format($line->totalExcludingVat(), 2, ',', ' ') }} kr</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="totals-box">
        <table class="totals-table">
            <tr>
                <td>Summa exkl. moms</td>
                <td>{{ number_format($invoice->totalExcludingVat(), 2, ',', ' ') }} kr</td>
            </tr>
            <tr>
                <td>Moms</td>
                <td>{{ number_format($invoice->totalVat(), 2, ',', ' ') }} kr</td>
            </tr>
            <tr class="total-row">
                <td>Att betala</td>
                <td>{{ number_format($invoice->totalIncludingVat(), 2, ',', ' ') }} kr</td>
            </tr>
        </table>
    </div>

    <div class="payment-box">
        <div class="payment-title">Betalningsinformation</div>
        <div class="payment-info">
            <div class="payment-col">
                <div class="payment-label">OCR-nummer</div>
                <div class="payment-value ocr-number">{{ app(\App\Services\OcrNumberService::class)->format($invoice->ocr_number) }}</div>
            </div>
            <div class="payment-col">
                <div class="payment-label">Förfallodatum</div>
                <div class="payment-value">{{ $invoice->due_date->format('Y-m-d') }}</div>
            </div>
            <div class="payment-col">
                <div class="payment-label">Att betala</div>
                <div class="payment-value">{{ number_format($invoice->totalIncludingVat(), 2, ',', ' ') }} kr</div>
            </div>
        </div>
    </div>

    @if($invoice->notes)
    <div class="notes">
        <div class="notes-title">Noteringar</div>
        {{ $invoice->notes }}
    </div>
    @endif

    <div class="footer">
        {{ $invoice->organization->name }} @if($invoice->organization->org_number)| Org.nr: {{ $invoice->organization->org_number }}@endif
    </div>
</body>
</html>

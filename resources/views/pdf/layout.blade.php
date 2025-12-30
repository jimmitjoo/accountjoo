<!DOCTYPE html>
<html lang="sv">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>@yield('title')</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10pt;
            line-height: 1.4;
            color: #333;
        }
        .header {
            margin-bottom: 20px;
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 10px;
        }
        .header h1 {
            margin: 0;
            color: #4f46e5;
            font-size: 18pt;
        }
        .header .organization {
            font-size: 11pt;
            color: #666;
        }
        .header .period {
            font-size: 9pt;
            color: #888;
            margin-top: 5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        th {
            background-color: #f3f4f6;
            border-bottom: 2px solid #e5e7eb;
            padding: 8px;
            text-align: left;
            font-weight: 600;
            font-size: 9pt;
            text-transform: uppercase;
            color: #6b7280;
        }
        td {
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .font-bold {
            font-weight: bold;
        }
        .section-header {
            background-color: #e5e7eb;
            font-weight: 600;
            padding: 8px;
        }
        .subtotal-row {
            background-color: #f9fafb;
            border-top: 2px solid #d1d5db;
        }
        .total-row {
            background-color: #eef2ff;
            font-weight: bold;
        }
        .positive {
            color: #059669;
        }
        .negative {
            color: #dc2626;
        }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 8pt;
            color: #9ca3af;
            border-top: 1px solid #e5e7eb;
            padding-top: 5px;
        }
        .page-break {
            page-break-after: always;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>@yield('title')</h1>
        @if(isset($organization))
            <div class="organization">{{ $organization->name }} ({{ $organization->org_number }})</div>
        @endif
        @hasSection('period')
            <div class="period">@yield('period')</div>
        @endif
    </div>

    @yield('content')

    <div class="footer">
        Utskrivet: {{ now()->format('Y-m-d H:i') }} | Sida {{ '{PAGE_NUM}' }} av {{ '{PAGE_COUNT}' }}
    </div>
</body>
</html>

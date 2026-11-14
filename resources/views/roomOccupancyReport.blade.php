<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111827;
        }
        .accent { color: #365e7d; }
        .header-table { width: 100%; border-collapse: collapse; margin-bottom: 8px; text-align: left; border: none !important; }
        .header-table tr,
        .header-table td {
            border: none !important;
            border-radius: 0 !important;
            vertical-align: top;
        }
        .header-table td { padding: 0; }
        .header-table td:first-child { padding-right: 12px; }
        .logo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: contain;
        }
        .hotel-name {
            font-size: 18pt;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .contact-block {
            font-size: 8.5pt;
            line-height: 1.35;
            margin-top: 4px;
        }
        @if(!empty($pdf_mode))
        @php
            $wmCss = null;
            if (! empty($logo_data_uri) && ! str_starts_with($logo_data_uri, 'data:image/webp')) {
                $wmCss = $logo_data_uri;
            } elseif (! empty($logo_absolute_path) && is_string($logo_absolute_path) && is_readable($logo_absolute_path)) {
                $r = realpath($logo_absolute_path);
                $wmCss = $r !== false ? str_replace('\\', '/', $r) : null;
            }
        @endphp
        @if(!empty($wmCss))
        /* mPDF <style> converts url(data:image/png|jpeg|gif;...) to a temp file; WebP data URIs use disk path instead */
        body {
            background-image: url({!! str_starts_with($wmCss, 'data:') ? $wmCss : json_encode($wmCss) !!});
            background-repeat: no-repeat;
            background-position: center center;
            background-image-opacity: 0.22;
            background-image-resize: 3;
        }
        @endif
        @endif
        .report-meta {
            width: 100%;
            margin: 0 0 8px 0;
            border-collapse: collapse;
            font-size: 9pt;
        }
        .report-meta td {
            border: none;
            padding: 1px 0;
            text-align: left;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
        }
        th, td {
            border: 0.2px solid #365e7d;
            padding: 3px 4px;
            vertical-align: middle;
            text-align: left;
        }
        th {
            background: #fff;
            text-align: left;
            font-weight: 700;
        }
        td.center {
            text-align: center;
        }
        .empty {
            text-align: center;
            color: #6b7280;
            padding: 16px;
        }
    </style>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle ?? 'Room Occupancy Report' }}</title>
</head>
<body>
<table class="header-table">
    <tr>
        <td style="width: 172px;">
            @if(!empty($pdf_mode) && !empty($logo_data_uri))
                <img class="logo" src="{{ $logo_data_uri }}" width="150px" height="150px" style="width:156px;height:108px;" alt="Logo">
            @elseif(!empty($pdf_mode) && !empty($logo_absolute_path))
                <img class="logo" src="{{ $logo_absolute_path }}" width="150px" height="150px" style="width:156px;height:108px;" alt="Logo">
            @elseif(empty($pdf_mode) && !empty($logo_url))
                <img class="logo" src="{{ $logo_url }}" width="150px" height="150px" style="width:156px;height:108px;" alt="Logo">
            @else
                <img class="logo" src="{{ asset('storage/images/kimere.png') }}" width="150px" height="150px" style="width:110px;height:110px;" alt="Logo">
            @endif
        </td>
        <td>
            <div class="hotel-name accent">{{ $subscriber_name ?? 'BWAMI DUBAI HOTEL' }}</div>
            <div class="contact-block accent">
                MINGOI - BAGAMOYO, TANZANIA<br>
                Mob: +225 678 128 896<br>
                Email: kimereresort2@gmail.com &nbsp;|&nbsp; Website: www.kimereresort.co.tz<br>
                TIN Number: <b>{{ \App\Support\TaxDisplayFormat::tin($subscriber_tin ?? null) }}</b> VRN Number: <b>{{ \App\Support\TaxDisplayFormat::vrn($subscriber_vrn ?? null) }}</b>
            </div>
        </td>
    </tr>
</table>

<hr style="color: #efefef"/>

<table class="report-meta">
    <tr>
        <td><b>Report:</b> {{ $reportTitle ?? 'Room Occupancy Report' }}</td>
        <td><b>Store:</b> {{ $store_name ?? '-' }}</td>
    </tr>
    <tr>
        <td><b>Date:</b> {{ $reportDateLabel ?? 'All Dates' }}</td>
        <td><b>Generated At:</b> {{ $generatedAt ?? now()->format('d/m/Y H:i:s') }}</td>
    </tr>
</table>

<table>
    <thead>
    <tr>
        <th style="width: 6%;">SN</th>
        <th style="width: 16%;">Date</th>
        <th style="width: 14%;">Room</th>
        <th style="width: 34%;">Customer</th>
        <th style="width: 18%;">Booking ref</th>
        <th style="width: 12%;">Individuals</th>
    </tr>
    </thead>
    <tbody>
    @forelse($rows as $row)
        <tr>
            <td class="center">{{ $row->sn }}</td>
            <td>{{ $row->display_date }}</td>
            <td>{{ $row->room }}</td>
            <td>{{ $row->customer }}</td>
            <td>{{ $row->booking_reference }}</td>
            <td class="center">{{ $row->occupied_individuals }}</td>
        </tr>
    @empty
        <tr>
            <td colspan="6" class="empty">No occupancy records found for the selected filter.</td>
        </tr>
    @endforelse
    </tbody>
</table>
</body>
</html>

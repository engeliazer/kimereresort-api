<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            line-height: 1.6;
            color: #333;
            background: #ffffff; 
            padding: 15px;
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
        .header-table .logo {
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
        .store-line {
            font-size: 9pt;
            color: #365e7d;
            font-weight: 500;
            margin-top: 2px;
        }
        @if(!empty($pdf_mode))
        @php
            $wmCss = null;
            if (! empty($logo_data_uri) && ! str_starts_with($logo_data_uri, 'data:image/webp')) {
                $wmCss = $logo_data_uri;
            } elseif (! empty($logo_absolute_path) && is_string($logo_absolute_path) && is_readable($logo_absolute_path)) {
                $r = realpath($logo_absolute_path);
                $wmCss = $r !== false ? str_replace('\\', '/', $r) : null;
            } elseif (! empty($logo_path) && is_string($logo_path) && is_readable($logo_path)) {
                $r = realpath($logo_path);
                $wmCss = $r !== false ? str_replace('\\', '/', $r) : null;
            }
        @endphp
        @if(!empty($wmCss))
        body {
            background-image: url({!! str_starts_with($wmCss, 'data:') ? $wmCss : json_encode($wmCss) !!});
            background-repeat: no-repeat;
            background-position: center center;
            background-image-opacity: 0.22;
            background-image-resize: 3;
        }
        @endif
        @endif

        .report-title {
            font-size: 18px;
            color: #365e7d;
            font-weight: 600;
            text-align: center;
            margin: 20px 0;
            padding: 10px;
            background: linear-gradient(to right, transparent, #f0f4f8, transparent);
        }

        .content-wrapper {
            display: flex;
            gap: 20px;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .summary-section {
            flex: 0 0 calc(50% - 10px);
            min-width: 280px;
        }

        .approvals-section {
            flex: 1;
            min-width: 280px;
        }

        .section-title {
            font-size: 14px;
            color: #365e7d;
            font-weight: 600;
            margin-bottom: 12px;
            padding-bottom: 6px;
            border-bottom: 2px solid #365e7d;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
            font-size: 10px;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .summary-table th {
            background: #f5f7fa;
            color: #365e7d;
            padding: 8px 12px;
            text-align: left;
            font-weight: 600;
            font-size: 10px;
            width: 40%;
            border: 1px solid #d0d5dc;
        }

        .summary-table td {
            padding: 8px 12px;
            background: #ffffff;
            border: 1px solid #d0d5dc;
            color: #333;
        }

        .summary-table tr:nth-child(even) th,
        .summary-table tr:nth-child(even) td {
            background: #fafbfc;
        }

        .summary-table tr:last-child th,
        .summary-table tr:last-child td {
            background: #fff9e6;
            font-weight: 600;
            border-top: 2px solid #365e7d;
            border-bottom: 1px solid #d0d5dc;
        }

        .data-table thead {
            background: #365e7d;
        }

        .data-table th {
            background: #365e7d;
            color: #ffffff;
            padding: 10px 8px;
            text-align: left;
            font-weight: 700;
            font-size: 11px;
            border: 1px solid #2a4a6a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .data-table td {
            padding: 8px;
            border: 1px solid #d0d5dc;
            background: #ffffff;
        }

        .data-table tbody tr:nth-child(even) {
            background: #f8f9fa;
        }

        .data-table tbody tr:hover {
            background: #e8f0f8;
        }

        .data-table tfoot {
            background: linear-gradient(135deg, #fff9e6 0%, #ffe6cc 100%);
            font-weight: 700;
        }

        .data-table tfoot td {
            padding: 10px 8px;
            border-top: 2px solid #365e7d;
            border-bottom: 1px solid #d0d5dc;
            border-left: 1px solid #d0d5dc;
            border-right: 1px solid #d0d5dc;
            font-size: 11px;
        }

        .status-approved {
            color: #28a745;
            font-weight: 700;
            text-transform: uppercase;
        }

        .align-right {
            text-align: right !important;
        }

        .footer {
            position: fixed;
            bottom: 10px;
            right: 15px;
            font-size: 9px;
            color: #666;
            background: rgba(255, 255, 255, 0.9);
            padding: 5px 10px;
            border-radius: 4px;
        }

        .footer-left {
            position: fixed;
            bottom: 10px;
            left: 15px;
            font-size: 9px;
            color: #666;
            background: rgba(255, 255, 255, 0.9);
            padding: 5px 10px;
            border-radius: 4px;
        }

        .footer b {
            color: #365e7d;
            font-weight: 600;
        }

        .divider {
            height: 2px;
            background: linear-gradient(to right, transparent, #365e7d, transparent);
            margin: 15px 0;
        }
    </style>
</head>
<body>

<table class="header-table">
    <tr>
        <td style="width: 172px;">
            @if(!empty($pdf_mode) && !empty($logo_data_uri))
                <img class="logo" src="{{ $logo_data_uri }}" width="150px" height="150px" style="width:156px;height:108px;" alt="Logo">
            @elseif(!empty($pdf_mode) && !empty($logo_absolute_path))
                <img class="logo" src="{{ $logo_absolute_path }}" width="150px" height="150px" style="width:156px;height:108px;" alt="Logo">
            @elseif(!empty($pdf_mode) && !empty($logo_path) && is_string($logo_path) && file_exists($logo_path) && is_readable($logo_path))
                <img class="logo" src="{{ $logo_path }}" width="150px" height="150px" style="width:156px;height:108px;" alt="Logo">
            @elseif(empty($pdf_mode) && !empty($logo_url))
                <img class="logo" src="{{ $logo_url }}" width="110" height="110" style="width:110px;height:110px;" alt="Logo">
            @else
                <img class="logo" src="{{ asset('storage/images/kimere.png') }}" width="150px" height="150px" style="width:110px;height:110px;" alt="Logo">
            @endif
        </td>
        <td>
            <div class="hotel-name accent">{{ $subscriber_name }}</div>
            @if(!empty($store_name))
                <div class="store-line accent">{{ $store_name }}</div>
            @endif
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

    <div class="report-title">{{ $reportTitle }}</div>

    <div class="content-wrapper">
        <div class="summary-section">
            <h4 class="section-title">Summary</h4>
            <table class="summary-table">
                <tr>
                    <th>Reference</th>
                    <td>{{ $requestSummary->id }}</td>
                </tr>
                <tr>
                    <th>Purchase Amount</th>
                    <td>{{ number_format($requestSummary->purchase_amount, 2) }}</td>
                </tr>
                <tr>
                    <th>Additional Amount</th>
                    <td>{{ number_format($requestSummary->additional_amount, 2) }}</td>
                </tr>
                <tr>
                    <th>Total Amount</th>
                    <td>{{ number_format($requestSummary->total_amount, 2) }}</td>
                </tr>
                <tr>
                    <th>Request Date</th>
                    <td>{{ $requestSummary->request_date }}</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <td>{{ $requestSummary->description }}</td>
                </tr>
                <tr>
                    <th>Requested By</th>
                    <td>{{ $requestSummary->requested_by }}</td>
                </tr>
                <tr>
                    <th>Status</th>
                    <td>
                        @if($requestSummary->status == 'APPROVED')
                            <span class="status-approved">{{ $requestSummary->status }}</span>
                        @else
                            {{ $requestSummary->status }}
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <div class="approvals-section">
            <h4 class="section-title">Approvals</h4>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>SN</th>
                        <th>Date</th>
                        <th>User</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @php $index = 0; @endphp
                    @foreach($approvals as $approval)
                        <tr>
                            <td>{{ ++$index }}</td>
                            <td>{{ $approval->created_at }}</td>
                            <td>{{ $approval->processed_by }}</td>
                            <td>{{ $approval->status }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="divider"></div>

    <h4 class="section-title" style="margin-top: 20px;">Purchase Details</h4>

    <table class="data-table">
        <thead>
            <tr>
                @foreach($headerDetails as $columnName)
                    <th>{{ ucwords(str_replace('_', ' ', $columnName)) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($reportDetails as $row)
                <tr>
                    @foreach($row as $columnName => $columnValue)
                        <td class="@if((str_contains(strtolower($columnName), 'amount') || str_contains(strtolower($columnName), 'price')) && (is_numeric($columnValue))) align-right @endif">
                            @if (str_contains(strtolower($columnName), 'amount') && is_numeric($columnValue))
                                {{ number_format($columnValue, 2) }}
                            @else
                                {{ $columnValue }}
                            @endif
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                @foreach($headerDetails as $columnName)
                    @if (isset($numericColumnTotals[$columnName]))
                        <td class="align-right">
                            {{ number_format($numericColumnTotals[$columnName], 2) }}
                        </td>
                    @else
                        <td></td>
                    @endif
                @endforeach
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        <p>Printed by: <b>@php echo $printed_by; @endphp</b></p>
    </div>
    <div class="footer-left">
        <p>Ref #<b>@php echo $requestSummary->id; echo '</b> | '.date('dmY-Hi') @endphp</p>
    </div>

</body>
</html>

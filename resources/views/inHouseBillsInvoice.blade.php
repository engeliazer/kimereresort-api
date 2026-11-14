<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-right: 20px;
        }

        h1 {
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;
            margin-bottom: 10px;
            font-size: small;
        }

        th, td {
            border: 0.2px solid #365e7d;
            padding: 2px;
            text-align: left;
            border-radius: 10%;
        }

        .th-no-ln, .td-no-ln {
            border: 0.2px solid #efefef;
            padding: 1px;
            text-align: left;
            border-radius: 10%;
        }

        th {
            background-color: #fff;
            border-radius: 20px;
        }

        tbody tr:hover {
            background-color: #f5f5f5;
        }

        tfoot {
            font-weight: bold;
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
            width: 156px;
            height: 108px;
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

        .footer {
            position: fixed;
            bottom: 1px;
            width: 100%;
            text-align: right;
        }

        .footerLeft {
            position: fixed;
            bottom: 1px;
            width: 100%;
            text-align: left;
        }

        .header {
            position: fixed;
            top: -20px;
            left: 0;
            right: 0;
            text-align: left;
            width: 100%;
            font-weight: bold;
        }

        .align-right {
            text-align: right !important;
        }

        .invoice-summary-wrap {
            padding: 4px 6px 2px;
        }
        .invoice-summary-wrap h4 {
            margin: 0 0 4px;
            font-size: 10pt;
        }
        .invoice-summary {
            width: 100%;
            margin: 0;
            font-size: 8.5pt;
            line-height: 1.2;
        }
        .invoice-summary th,
        .invoice-summary td {
            padding: 1px 5px 1px 3px;
            line-height: 1.2;
        }
        .invoice-summary th {
            width: 34%;
            white-space: nowrap;
            font-weight: 600;
            vertical-align: top;
        }
        .invoice-summary td {
            vertical-align: top;
        }
        {{-- Same pattern as commercial (lease) invoice: separate body rule for background. This view is PDF-only — no pdf_mode guard. --}}
        @php
            $wmCss = null;
            if (! empty($logo_data_uri) && is_string($logo_data_uri) && ! str_starts_with($logo_data_uri, 'data:image/webp')) {
                $wmCss = $logo_data_uri;
            } elseif (! empty($logo_absolute_path) && is_string($logo_absolute_path) && is_readable($logo_absolute_path)) {
                $r = realpath($logo_absolute_path);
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
    </style>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }}</title>
</head>
<body>

<table class="header-table">
    <tr>
        <td style="width: 172px;">
            @if(!empty($pdf_mode) && !empty($logo_data_uri))
                <img class="logo" src="{{ $logo_data_uri }}" width="156px" height="108px" style="width:156px;height:108px;" alt="Logo">
            @elseif(!empty($pdf_mode) && !empty($logo_absolute_path))
                <img class="logo" src="{{ $logo_absolute_path }}" width="156px" height="108px" style="width:156px;height:108px;" alt="Logo">
            @elseif(empty($pdf_mode) && !empty($logo_url))
                <img class="logo" src="{{ $logo_url }}" width="156px" height="108px" style="width:156px;height:108px;" alt="Logo">
            @else
                <img class="logo" src="{{ asset('storage/images/logo.png') }}" width="156px" height="108px" style="width:156px;height:108px;" alt="Logo">
            @endif
        </td>
        <td>
            <div class="hotel-name accent">{{ $subscriber_name }}</div>
            <div class="contact-block accent">
                {{ $store_name }}<br>
                MINGOI - BAGAMOYO, TANZANIA<br>
                Mob: +225 678 128 896<br>
                Email: kimereresort2@gmail.com &nbsp;|&nbsp; Website: www.kimereresort.co.tz
                TIN Number: <b>{{ \App\Support\TaxDisplayFormat::tin($subscriber_tin ?? null) }}</b> VRN Number: <b>{{ \App\Support\TaxDisplayFormat::vrn($subscriber_vrn ?? null) }}</b>
            </div>
        </td>
    </tr>
</table>

<hr style="color: #efefef"/>

<div style="width: 100%; align-self: stretch;">
    <h3 style="color: #365e7d; margin: 0.5em 0 0.25em;">{{ $reportTitle }}</h3>
    <div style="text-align: right; color: #365e7d; font-size: 11pt;">
        <span style="font-weight: normal;">Invoice #</span>
        <strong>{{ $invoiceSummary->reference }}</strong>
    </div>
</div>

<div style="display: flex; justify-content: space-between; width: 100%;">
    <div class="invoice-summary-wrap" style="width: 60%;">
        <h4 style="text-align: left; color: #365e7d">Invoice Summary</h4>
        <table class="invoice-summary">
            <tbody>
            <tr>
                <th>Invoice Number</th>
                <td>{{ $invoiceSummary->reference }}</td>
            </tr>
            <tr>
                <th>Invoice Date</th>
                <td>{{ $invoiceSummary->sale_date }}</td>
            </tr>
            <tr>
                <th>Company Name</th>
                <td>{{ $invoiceSummary->company }}</td>
            </tr>
            <tr>
                <th>TIN Number</th>
                <td>{{ \App\Support\TaxDisplayFormat::tin($company_tin ?? null) }}</td>
            </tr>
            <tr>
                <th>Customer Name</th>
                <td>{{ $invoiceSummary->customer_name.' |'.$invoiceSummary->customer_phone }}</td>
            </tr>
            <tr>
                <th>Total Amount</th>
                <td><b>{{ number_format($invoiceSummary->total_amount, 2) }}</b></td>
            </tr>
            <tr>
                <th>Due Date</th>
                <td>{{ $invoiceSummary->sale_date }}</td>
            </tr>
            <tr>
                <th>Description</th>
                <td>In-House Bills (excluding accommodation)</td>
            </tr>
            <tr>
                <th>Amount Paid</th>
                <td>{{ number_format($total_payments, 2) }}</td>
            </tr>
            <tr>
                <th>Amount Due</th>
                <td><b>{{ number_format($invoiceSummary->total_amount - $total_payments, 2) }}</b></td>
            </tr>
            </tbody>
        </table>
    </div>

</div>

<h4 style="text-align: left; padding-left: 10px; color: #365e7d">Invoice Details</h4>

<div style="width: 100%; padding-left: 10px; margin-top: -20px">
    <table>
        <thead style="background: #efefef;">
        <tr>
            @foreach($headerDetails as $columnName)
                <th style="font-size: small">{{ ucwords(str_replace('_', ' ', $columnName)) }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($invoiceDetails as $row)
            <tr>
                @foreach($row as $columnName => $columnValue)
                    <td style="font-size: small"
                        class="@if((str_contains(strtolower($columnName), 'amount') || str_contains(strtolower($columnName), 'price')) && (is_numeric($columnValue))) align-right @endif">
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
                    <td class="align-right" style="font-size: small">
                        <strong>{{ number_format($numericColumnTotals[$columnName],2) }}</strong>
                    </td>
                @else
                    <td></td>
                @endif
            @endforeach
        </tr>
        </tfoot>
    </table>
</div>

<div style="width: 60%; padding: 10px; text-align: left; font-size: small">
    <p>Client Name</p>
    <b>{{ $invoiceSummary->customer_name }}</b>
    <p>Client Signature</p>
    <p>...............................</p>
</div>

<div class="footer">
    <p>Printed by: <b>@php echo $printed_by; @endphp</b></p>
</div>
<div class="footerLeft">

    <div style="width: 100%; padding: 10px; font-size: x-small">
        <p>Invoice #<b>@php echo $invoiceSummary->reference; echo '</b> | '.date('dmY-Hi') @endphp</p>
        <table>

            <tr>
                <td style="font-size: x-small">
                    <p>Account No: <b>@php echo $account['crdb_account_number']; @endphp</p>
                    <p>Account Name: <b>@php echo $account['crdb_account_name']; @endphp</p>
                    <p>Bank Name: <b>@php echo $account['crdb_bank_name']; @endphp</p>
                    <p>Branch Name: <b>@php echo $account['crdb_branch']; @endphp</p>
                </td>
                <td style="font-size: x-small">
                    <p>Account No: <b>@php echo $account['nmb_account_number']; @endphp</p>
                    <p>Account Name: <b>@php echo $account['nmb_account_name']; @endphp</p>
                    <p>Bank Name: <b>@php echo $account['nmb_bank_name']; @endphp</p>
                    <p>Branch Name: <b>@php echo $account['nmb_branch']; @endphp</p>
                </td>
            </tr>
        </table>
    </div>

</div>

</body>
</html>

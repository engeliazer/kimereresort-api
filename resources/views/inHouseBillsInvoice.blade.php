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

        .logo {
            width: 120px;
            margin-top: 10px;
            display: block;
            border-radius: 50%;
            overflow: hidden;
            background: #ffffff;
            padding: 2px;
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
    </style>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }}</title>
</head>
<body>

<img class="logo" src="{{ asset('storage/images/logo.png') }}" alt="Your Logo">
<div style="font-size: x-large; margin-top: -10px;">{{ $subscriber_name }}</div>
<div style="color: #365e7d">{{ $store_name }}</div>

<hr style="color: #efefef"/>

<h3 style="color: #365e7d">{{ $reportTitle }}</h3>

<div style="display: flex; justify-content: space-between; width: 100%;">
    <!-- Left side (50% width) -->
    <div style="width: 60%; padding: 10px;">
        <h4 style="text-align: left; color: #365e7d">Invoice Summary</h4>
        <table style="width: 100%;">
            <thead>
            <tr>
                <th style="font-size: small">Invoice Number</th>
                <td style="font-size: small">{{ $invoiceSummary->reference }}</td>
            </tr>
            <tr>
                <th style="font-size: small">Invoice Date</th>
                <td style="font-size: small">{{ $invoiceSummary->sale_date }}</td>
            </tr>
            <tr>
                <th style="font-size: small">Company Name</th>
                <td style="font-size: small">{{ $invoiceSummary->company }}</td>
            </tr>
            <tr>
                <th style="font-size: small">Customer Name</th>
                <td style="font-size: small">{{ $invoiceSummary->customer_name.' |'.$invoiceSummary->customer_phone }}</td>
            </tr>
            <tr>
                <th style="font-size: small">Total Amount</th>
                <td style="font-size: small"><b>{{ number_format($invoiceSummary->total_amount, 2) }}</b></td>
            </tr>
            <tr>
                <th style="font-size: small">Due Date</th>
                <td style="font-size: small">{{ $invoiceSummary->sale_date }}</td>
            </tr>
            <tr>
                <th style="font-size: small">Description</th>
                <td style="font-size: small">{{ 'Lease/Accommodation Invoice' }}</td>
            </tr>
            <tr>
                <th style="font-size: small">Amount Paid</th>
                <td style="font-size: small">{{ number_format($total_payments,2)}}</td>
            </tr>
            <tr>
                <th style="font-size: small">Amount Due</th>
                <td style="font-size: small"><b>{{number_format($invoiceSummary->total_amount - $total_payments,2)}}</b>
                </td>
            </tr>
            </thead>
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

<!-- Printed by footer -->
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

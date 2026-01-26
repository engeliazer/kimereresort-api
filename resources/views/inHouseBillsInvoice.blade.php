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

        .header-section {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #365e7d;
        }

        .logo {
            width: 100px;
            height: 100px;
            margin: 0 auto 10px;
            display: block;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #365e7d;
            box-shadow: 0 2px 8px rgba(54, 94, 125, 0.2);
        }

        .company-name {
            font-size: 24px;
            font-weight: 700;
            color: #2c3e50;
            margin: 8px 0 5px;
            letter-spacing: 0.5px;
        }

        .store-name {
            font-size: 14px;
            color: #365e7d;
            font-weight: 500;
            margin-bottom: 5px;
        }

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
            flex: 0 0 calc(60% - 10px);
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

        .signature-section {
            width: 60%;
            padding: 15px 10px;
            margin-top: 20px;
            font-size: 11px;
        }

        .signature-section p {
            margin: 8px 0;
        }

        .signature-line {
            border-top: 2px solid #333;
            width: 200px;
            margin-top: 40px;
        }

        .account-info {
            font-size: 9px;
            line-height: 1.4;
        }

        .account-info p {
            margin: 3px 0;
        }
    </style>
</head>
<body>

    <div class="header-section">
        @if(!empty($logo_data_uri))
            <img class="logo" src="{{ $logo_data_uri }}" alt="Company Logo">
        @elseif(!empty($logo_path) && file_exists($logo_path))
            <img class="logo" src="{{ $logo_path }}" alt="Company Logo">
        @endif
        <div class="company-name">{{ $subscriber_name }}</div>
        <div class="store-name">{{ $store_name }}</div>
    </div>

    <div class="report-title">{{ $reportTitle }}</div>

    <div class="content-wrapper">
        <div class="summary-section">
            <h4 class="section-title">Invoice Summary</h4>
            <table class="summary-table">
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
                    <th>Customer Name</th>
                    <td>{{ $invoiceSummary->customer_name.' | '.$invoiceSummary->customer_phone }}</td>
                </tr>
                <tr>
                    <th>Total Amount</th>
                    <td>{{ number_format($invoiceSummary->total_amount, 2) }}</td>
                </tr>
                <tr>
                    <th>Due Date</th>
                    <td>{{ $invoiceSummary->sale_date }}</td>
                </tr>
                <tr>
                    <th>Description</th>
                    <td>Lease/Accommodation Invoice</td>
                </tr>
                <tr>
                    <th>Amount Paid</th>
                    <td>{{ number_format($total_payments, 2) }}</td>
                </tr>
                <tr>
                    <th>Amount Due</th>
                    <td>{{ number_format($invoiceSummary->total_amount - $total_payments, 2) }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="divider"></div>

    <h4 class="section-title" style="margin-top: 20px;">Invoice Details</h4>

    <table class="data-table">
        <thead>
            <tr>
                @foreach($headerDetails as $columnName)
                    <th>{{ ucwords(str_replace('_', ' ', $columnName)) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($invoiceDetails as $row)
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

    <div class="signature-section">
        <p><strong>Client Name</strong></p>
        <p><b>{{ $invoiceSummary->customer_name }}</b></p>
        <p style="margin-top: 15px;"><strong>Client Signature</strong></p>
        <div class="signature-line"></div>
    </div>

    <div class="footer">
        <p>Printed by: <b>@php echo $printed_by; @endphp</b></p>
    </div>
    <div class="footer-left">
        <div class="account-info">
            <p>Invoice #<b>@php echo $invoiceSummary->reference; echo '</b> | '.date('dmY-Hi') @endphp</p>
            <table style="margin-top: 5px; font-size: 8px;">
                <tr>
                    <td style="padding-right: 15px;">
                        <p><strong>Account No:</strong> <b>@php echo $account['crdb_account_number']; @endphp</b></p>
                        <p><strong>Account Name:</strong> <b>@php echo $account['crdb_account_name']; @endphp</b></p>
                        <p><strong>Bank Name:</strong> <b>@php echo $account['crdb_bank_name']; @endphp</b></p>
                        <p><strong>Branch Name:</strong> <b>@php echo $account['crdb_branch']; @endphp</b></p>
                    </td>
                    <td>
                        <p><strong>Account No:</strong> <b>@php echo $account['nmb_account_number']; @endphp</b></p>
                        <p><strong>Account Name:</strong> <b>@php echo $account['nmb_account_name']; @endphp</b></p>
                        <p><strong>Bank Name:</strong> <b>@php echo $account['nmb_bank_name']; @endphp</b></p>
                        <p><strong>Branch Name:</strong> <b>@php echo $account['nmb_branch']; @endphp</b></p>
                    </td>
                </tr>
            </table>
        </div>
    </div>

</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center; /* Center inline content horizontally */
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
            margin-top: -50px; /* Center horizontally */
            display: block;
            border-radius: 50%; /* Make it a circle */
            overflow: hidden; /* Ensure the content stays within the circle */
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
            top: -20px; /* Adjust this value as needed */
            left: 0;
            right: 0;
            text-align: left;
            width: 100%;
            font-weight: bold; /* Optional: Make the header text bold */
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

{{--<div class="header">--}}
{{--    <p>Printed by: <b>@php echo $printed_by; @endphp</b></p>--}}
{{--</div>--}}
@if(!empty($logo_data_uri))
<img class="logo" src="{{ $logo_data_uri }}" alt="Your Logo">
@elseif(!empty($logo_path) && file_exists($logo_path))
<img class="logo" src="{{ $logo_path }}" alt="Your Logo">
@endif
<div style="font-size: x-large; margin-top: -10px;">{{ $subscriber_name }}</div>
<div style="color: #365e7d">{{ $store_name }}</div>


<hr style="color: #efefef"/>

<h3 style="color: #365e7d">{{ $reportTitle }}</h3>

<div style="display: flex; justify-content: space-between; width: 100%;">
    <!-- Left side (50% width) -->
    <div style="width: 50%; padding: 10px;">
        <h4 style="text-align: left; color: #365e7d">Summary</h4>
        <table style="width: 100%;">
            <thead>
            <tr>
                <th>Reference</th>
                <td>{{$requestSummary->id }}</td>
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
                <td><b>{{ number_format($requestSummary->total_amount, 2) }}</b></td>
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
                <td>{!! $requestSummary->status == 'APPROVED' ? '<b>'.$requestSummary->status.'</b>' : $requestSummary->status !!}</td>
            </tr>
            </thead>
        </table>
    </div>

        <!-- Right side (50% width) -->
    <div style="width: 100%; padding-left: 10px; margin-top: -20px">
        <h4 style="text-align: left; color: #365e7d">Approvals</h4>
        <table>
            <thead style="background: #efefef;">
            <tr>
                <th>SN</th>
                <th>DATE</th>
                <th>USER</th>
                <th>ACTION</th>
            </tr>
            </thead>
            <tbody>
            @php $index = 0; @endphp
            @foreach($approvals as $approval)
                <tr key="{{$index}}">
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

<h4 style="text-align: left; padding-left: 10px; color: #365e7d">Purchase Details</h4>

<div style="width: 100%; padding-left: 10px; margin-top: -20px">
    <table>
        <thead style="background: #efefef;">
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
<!-- Printed by footer -->
<div class="footer">
    <p>Printed by: <b>@php echo $printed_by; @endphp</b></p>
</div>
<div class="footerLeft">
    <p>Ref #<b>@php echo $requestSummary->id; echo '</b> | '.date('dmY-Hi') @endphp</p>
</div>

</body>
</html>

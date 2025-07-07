<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        body {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center; /* Center inline content horizontally */
            margin: 20px;
        }

        h1 {
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
            margin-bottom: 20px;
            height: 300px; /* Adjust the height as needed */
        }

        th, td {
            border: 1px solid #ddd;
            padding: 5px;
            text-align: left;
        }

        th {
            background-color: #fff;
        }

        tbody tr:hover {
            background-color: #f5f5f5;
        }

        tfoot {
            font-weight: bold;
        }

        .logo {
            width:100px;
            margin: 5px auto; /* Center horizontally */
            display: block;
            border-radius: 50%; /* Make it a circle */
            overflow: hidden; /* Ensure the content stays within the circle */
            background: #efefef;
            padding: 2px;
        }

        .footer {
            position: fixed;
            bottom: 1px;
            width: 100%;
            text-align: right;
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

<img class="logo" src="{{ asset('storage/images/logo.jpg') }}" alt="Your Logo">
<div style="font-size: x-large">{{ $subscriber_name }}</div>
<div style="color: #365e7d">{{ $store_name }}</div>


<hr style="color: #efefef"/>

<h3 style="color: #365e7d">{{ $reportTitle }}</h3>


<div style="padding: 10px">
    <table border="1">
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

</body>
</html>

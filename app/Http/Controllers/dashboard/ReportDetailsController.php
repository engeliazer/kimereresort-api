<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\common\BaseController;
use App\Models\dashboard\BiSummaries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\JsonResponse;
use PDF;


class ReportDetailsController extends BaseController
{
    //get total sales details from dashboard
    public function totalSalesDetails(Request $request): JsonResponse
    {
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $store_id = $request->store_id;
        $requested_by = $request->requested_by;

        $subscriber_id = DB::table('service_centers')->where('id', $store_id)
            ->select('subscriber_id')
            ->value('subscriber_id');

        $data = DB::table('sale_details')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('product_categories as categories', 'products.category_id', '=', 'categories.id')
            ->join('service_centers as stores', 'sales.store_id', '=', 'stores.id')
            ->join('stock_sessions', 'sale_details.stock_session_id', '=', 'stock_sessions.id')
            ->select(
                'sale_details.id',
//                'sale_details.batch_id',
                'products.name as product_name',
                'categories.name as category_name',
                'sales.created_at as sale_date',
                'sale_details.quantity',
                'sale_details.unit_price',
                'products.current_purchase_price as purchase_price',
                'sale_details.subtotal as sale_amount',
                DB::raw('sale_details.subtotal - (sale_details.quantity * products.current_purchase_price) as profit_amount'),
            )
            ->where('stores.subscriber_id', $subscriber_id)
            ->whereBetween(DB::raw('Date(stock_sessions.stock_date)'), [$fromDate, $toDate]);

        // Get the first row from the result set
        $firstRow = clone $data;
        $firstRow = $firstRow->first();

        // Get the column names as an array
        $columnNames = $firstRow ? array_keys(get_object_vars($firstRow)) : [];

        $report = $data->get();

        $printed_by = DB::table('users')->where('id', $requested_by)
            ->select(DB::raw('CONCAT(first_name, " ", middle_name," ", last_name) as printed_by'))
            ->first();

        $store_name = DB::table('service_centers')->where('id', $store_id)
            ->select('name')
            ->value('name');

        $reportTitle = 'Total Sales Details between '.$fromDate.' and '.$toDate;
        $numericColumnTotals = BiSummaries::calculateNumericColumnTotals($report);

        //        get subscription name using store id
        $subscriber = DB::table('service_centers as stores')
            ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
            ->where('stores.id', $store_id)
            ->select('subscribers.name as subscriber_name')
            ->first();

        $data = [
            'headerDetails' => $columnNames,
            'reportDetails' => $report,
            'reportTitle' => $reportTitle,
            'reportCategory' => 'Dashboards',
            'numericColumnTotals' => $numericColumnTotals,
            'subscriber_name' => $subscriber->subscriber_name,
            'printed_by' => $printed_by->printed_by,
            'store_name' => $store_name,
        ];

        $pdf = PDF::loadView('dashboard-details', $data);
        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('margin-bottom', 30); // Adjust bottom margin
        // Adjusting margins for the first page
        $pdf->setOption('margin-top', 10);    // Adjust top margin
        $pdf->setOption('margin-right', 10);  // Adjust right margin
        $pdf->setOption('margin-bottom', 30); // Adjust bottom margin
        $pdf->setOption('margin-left', 10);   // Adjust left margin



//        // Add a footer
//        $pdf->setOptions(['isHtml5ParserEnabled' => true, 'isPhpEnabled' => true]);
//        $pdf->setOption('footer-html', '<div style="text-align:center;">Printed by: '.$printed_by->printed_by.'</div>');


        // Get the raw PDF content
        $pdfContent = $pdf->output();

        // Convert to base64
        $pdfBase64 = base64_encode($pdfContent);



        $result = ['status' => 101, 'message' => 'Total Sales Details Retrieved Successfully', 'report' => $report,'title'=>$reportTitle,'printed_by'=>$printed_by->printed_by,'columnNames'=>$columnNames,'pdf'=>$pdfBase64,];
        return $this->sendResponse($result, 'Total Sales Details Retrieved Successfully', 100);
    }



    //    get sale quantities
    public function saleQuantities(Request $request): JsonResponse
    {
        $fromDate = $request->fromDate;
        $toDate = $request->toDate;
        $store_id = $request->store_id;
        $requested_by = $request->requested_by;

        $data = DB::table('vw_purchase_sale_history')
            ->select(
                'id',
                'product_name',
                'batch_id',
                'category_name',
                'activity_date',
                'type',
                'created_by',
                'quantity',
                'unit_price',
                'purchase_amount',
                'sale_amount'
            )
            ->where('store_id', $store_id)
            ->whereBetween(DB::raw('Date(activity_date)'), [$fromDate, $toDate]);

        // Get the first row from the result set
        $firstRow = clone $data;
        $firstRow = $firstRow->first();

        // Get the column names as an array
        $columnNames = $firstRow ? array_keys(get_object_vars($firstRow)) : [];

        $report = $data->get();

        $printed_by = DB::table('users')->where('id', $requested_by)
            ->select(DB::raw('CONCAT(first_name, " ", middle_name," ", last_name) as printed_by'))
            ->first();

        $store_name = DB::table('stores')->where('id', $store_id)
            ->select('name')
            ->value('name');

        $reportTitle = 'Purchase & Sales Details between ' . $fromDate . ' and ' . $toDate;
        $numericColumnTotals = BiSummaries::calculateNumericColumnTotals($report);

        //        get subscription name using store id
        $subscriber = DB::table('stores')
            ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
            ->where('stores.id', $store_id)
            ->select('subscribers.name as subscriber_name')
            ->first();

        $data = [
            'headerDetails' => $columnNames,
            'reportDetails' => $report,
            'reportTitle' => $reportTitle,
            'reportCategory' => 'Dashboards',
            'numericColumnTotals' => $numericColumnTotals,
            'subscriber_name' => $subscriber->subscriber_name,
            'printed_by' => $printed_by->printed_by,
            'store_name' => $store_name,
        ];

        $pdf = PDF::loadView('dashboard-details', $data);
        $pdf->setPaper('a4', 'landscape');
        $pdf->setOption('margin-bottom', 30); // Adjust bottom margin
        // Adjusting margins for the first page
        $pdf->setOption('margin-top', 10);    // Adjust top margin
        $pdf->setOption('margin-right', 10);  // Adjust right margin
        $pdf->setOption('margin-bottom', 30); // Adjust bottom margin
        $pdf->setOption('margin-left', 10);   // Adjust left margin

        // Get the raw PDF content
        $pdfContent = $pdf->output();

        // Convert to base64
        $pdfBase64 = base64_encode($pdfContent);

        $result = ['status' => 101, 'message' => 'Purchase & Sales Details Retrieved Successfully', 'report' => $report, 'title' => $reportTitle, 'printed_by' => $printed_by->printed_by, 'columnNames' => $columnNames, 'pdf' => $pdfBase64,];
        return $this->sendResponse($result, 'Purchase & Sales Details Retrieved Successfully', 100);

    }

//    get profit and expenses

public function profitAndExpenses(Request $request): JsonResponse
{
    $fromDate = $request->fromDate;
    $toDate = $request->toDate;
    $store_id = $request->store_id;
    $requested_by = $request->requested_by;

    $data = DB::table('vw_daily_expense_profit_details')
        ->select(
            'category',
            'expense_date',
            'created_by',
            'description',
            'profit_amount',
            'expense_amount'
        )
        ->where('store_id', $store_id)
        ->whereBetween(DB::raw('Date(expense_date)'), [$fromDate, $toDate])
        ->orderBy('expense_date')
        ->orderBy('type', 'desc');

    // Get the first row from the result set
    $firstRow = clone $data;
    $firstRow = $firstRow->first();

    // Get the column names as an array
    $columnNames = $firstRow ? array_keys(get_object_vars($firstRow)) : [];

    $report = $data->get();

    $printed_by = DB::table('users')->where('id', $requested_by)
        ->select(DB::raw('CONCAT(first_name, " ", middle_name," ", last_name) as printed_by'))
        ->first();

    $store_name = DB::table('stores')->where('id', $store_id)
        ->select('name')
        ->value('name');

    $reportTitle = 'Profit & Expenses Details between ' . $fromDate . ' and ' . $toDate;
    $numericColumnTotals = BiSummaries::calculateNumericColumnTotals($report);

    //        get subscription name using store id
    $subscriber = DB::table('stores')
        ->join('subscribers', 'stores.subscriber_id', '=', 'subscribers.id')
        ->where('stores.id', $store_id)
        ->select('subscribers.name as subscriber_name')
        ->first();

    $data = [
        'headerDetails' => $columnNames,
        'reportDetails' => $report,
        'reportTitle' => $reportTitle,
        'reportCategory' => 'Dashboards',
        'numericColumnTotals' => $numericColumnTotals,
        'subscriber_name' => $subscriber->subscriber_name,
        'printed_by' => $printed_by->printed_by,
        'store_name' => $store_name,
    ];

    $pdf = PDF::loadView('dashboard-details', $data);
    $pdf->setPaper('a4', 'landscape');
    $pdf->setOption('margin-bottom', 30); // Adjust bottom margin
    // Adjusting margins for the first page
    $pdf->setOption('margin-top', 10);    // Adjust top margin
    $pdf->setOption('margin-right', 10);  // Adjust right margin
    $pdf->setOption('margin-bottom', 30); // Adjust bottom margin
    $pdf->setOption('margin-left', 10);   // Adjust left margin

    // Get the raw PDF content
    $pdfContent = $pdf->output();

    // Convert to base64
    $pdfBase64 = base64_encode($pdfContent);

    $result = ['status' => 101, 'message' => 'Profit & Expenses Details Retrieved Successfully', 'report' => $report, 'title' => $reportTitle, 'printed_by' => $printed_by->printed_by, 'columnNames' => $columnNames, 'pdf' => $pdfBase64,];
    return $this->sendResponse($result, 'Profit & Expenses Details Retrieved Successfully', 100);


}


}

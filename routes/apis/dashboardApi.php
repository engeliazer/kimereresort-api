<?php

use App\Http\Controllers\dashboard\DashboardController;
use App\Http\Controllers\dashboard\ReportDetailsController;
use Illuminate\Support\Facades\Route;

Route::prefix('dashboard')->middleware('auth:sanctum')->group(function () {
    //    resourceful endpoint for dashboard
    Route::resource('summaries', DashboardController::class);

//    get sales data for dashboard
    Route::post('total-sales', [DashboardController::class, 'totalSales']);

//    get stock status for dashboard
    Route::post('stock-status', [DashboardController::class, 'stockStatus']);

//    get total sales details from dashboard
    Route::post('report-details/total-sales', [ReportDetailsController::class, 'totalSalesDetails']);

//    get sale quantities
    Route::post('report-details/sale-quantities', [ReportDetailsController::class, 'saleQuantities']);

//    get profit and expenses
    Route::post('report-details/averages', [ReportDetailsController::class, 'profitAndExpenses']);

});

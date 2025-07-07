<?php

use App\Http\Controllers\report\ReportCategoriesController;
use App\Http\Controllers\report\ReportsController;
use Illuminate\Support\Facades\Route;

Route::get('reports/purchase-request/{id}/{userId}/{storeId}', [ReportsController::class, 'purchaseRequest']);
Route::get('reports/lease-invoice/{id}/{userId}/{storeId}', [ReportsController::class, 'leaseInvoice']);
Route::get('reports/other-bills/{id}/{userId}/{storeId}', [ReportsController::class, 'otherBills']);

Route::prefix('reports')->middleware('auth:sanctum')->group(function () {

//    Route::get('purchase-request/{id}/{userId}/{storeId}', [ReportsController::class, 'purchaseRequest']);
    Route::get('report-categories/{storeId}', [ReportCategoriesController::class, 'subscriberReportTypes']);
    Route::post('management-reports', [ReportCategoriesController::class, 'managementReports']);

});

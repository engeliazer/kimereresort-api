<?php

use App\Http\Controllers\stock\StockController;
use Illuminate\Support\Facades\Route;

Route::prefix('stock')->middleware('auth:sanctum')->group(function () {

    //    Stock verification schedules per store id
    Route::get('store-schedules/{id}', [StockController::class, 'storeSchedules']);

    //    unverified product categories per schedule id
    Route::get('un-verified-categories/{id}', [StockController::class, 'unVerifiedProductCategories']);

//    unverified products per schedule id and category id
    Route::get('un-verified-products/{schedule_id}/{category_id}', [StockController::class, 'unVerifiedProducts']);
//    Resourceful Stock verification schedules
    Route::resource('schedules', StockController::class);

//    save stock verification schedule
    Route::post('stock-verification', [StockController::class, 'saveStockVerification']);

//    summary of stock verification
    Route::get('stock-verification-summary/{id}', [StockController::class, 'stockVerificationSummary']);

    //    details of stock verification
    Route::get('stock-verification-details/{id}', [StockController::class, 'stockVerificationDetails']);

//    details of stock verification approval
    Route::get('stock-verification-approval/{id}', [StockController::class, 'stockVerificationApproval']);

//    approve stock verification
    Route::post('approve-stock-verification', [StockController::class, 'approveStockVerification']);

//    get product batches
    Route::get('product-batches/{id}', [StockController::class, 'getProductBatches']);


});

<?php

use App\Http\Controllers\cashflow\CashFlowController;
use Illuminate\Support\Facades\Route;

Route::prefix('accounting')->middleware('auth:sanctum')->group(function () {
    //    resourceful endpoint for CashFlow
    Route::resource('cash-flows', CashFlowController::class);

//    get cash flow categories
    Route::get('cash-flow-categories', [CashFlowController::class, 'getCategories']);

    //    get cash flow per store
    Route::get('store-cash-flows/{storeId}/{fromDate}/{toDate}', [CashFlowController::class, 'getStoreCashFlow']);
    Route::get('store-pending-cash-flows/{storeId}', [CashFlowController::class, 'getStorePendingCashFlow']);

});

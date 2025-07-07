<?php

use App\Http\Controllers\payment\ReceiptController;
use App\Http\Controllers\payment\SessionPaymentModeController;
use App\Http\Controllers\sales\OrdersController;
use App\Http\Controllers\sales\SalesController;
use Illuminate\Support\Facades\Route;

Route::prefix('payment')->middleware('auth:sanctum')->group(function () {

    //    Resourcefully endpoint for orders
    Route::resource('receipts', ReceiptController::class);

//    get orders per store
    Route::get('unpaid-sales/{id}/{mode}', [ReceiptController::class, 'unpaidSales']);
    Route::get('unpaid-sales-params/{id}/{param}/{value}', [ReceiptController::class, 'unpaidSalesParams']);
    Route::get('my-unpaid-sales/{id}', [ReceiptController::class, 'myUnpaidSales']);
    Route::get('receipt-details/{id}', [ReceiptController::class, 'receiptDetails']);
    Route::post('payment-receipts', [ReceiptController::class, 'receipts']);
    Route::put('receipts/{id}/cancel', [ReceiptController::class, 'cancel']);

    Route::resource('session-payment-modes', SessionPaymentModeController::class);
    Route::get('store-session-payment-modes/{id}', [SessionPaymentModeController::class, 'storeIndex']);

});

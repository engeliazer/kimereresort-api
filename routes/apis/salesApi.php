<?php

use App\Http\Controllers\sales\OrdersController;
use App\Http\Controllers\sales\SalesController;
use App\Http\Controllers\sales\SalesDepositController;
use App\Http\Controllers\sales\TableBillingController;
use Illuminate\Support\Facades\Route;

Route::prefix('sales')->middleware('auth:sanctum')->group(function () {

    //    Resourcefully endpoint for orders
    Route::resource('orders', OrdersController::class);
    Route::post('orders-payment-mode', [OrdersController::class,'updatePaymentMode']);
    Route::post('orders-bill-type', [OrdersController::class,'updateBillType']);

//    get orders per store
    Route::get('store-orders/{id}', [OrdersController::class, 'getOrdersPerStore']);

//    get order details per order id
    Route::get('order-details/{id}', [OrdersController::class, 'getOrderDetailsPerOrder']);

//    get sales summary between two dates
    Route::get('sales-summary/{id}/{from_date}/{to_date}', [SalesController::class, 'salesSummary']);

//    get cancellable sales
    Route::get('cancellable-sales/{store_id}', [SalesController::class, 'cancellableSales']);
    Route::get('pending-sale-cancellations/{store_id}', [SalesController::class, 'pendingCancellations']);
    Route::post('request-sale-cancellation', [SalesController::class, 'requestSaleCancellation']);
    Route::post('approve-sale-cancellation', [SalesController::class, 'approveSaleCancellation']);

//    post additional bill
    Route::post('add-order-item', [OrdersController::class, 'addOrderItem']);
    Route::post('additional-bill', [OrdersController::class, 'postAdditionalBill']);
    Route::post('additional-table-bill', [OrdersController::class, 'postAdditionalTableBill']);
    Route::post('complete-table-bill-item', [OrdersController::class, 'postCompleteTableBillItem']);

//    get table billing
    Route::get('pending-table-billing/{storeId}', [TableBillingController::class, 'sessionIndex']);
    Route::get('table-billing-users/{storeId}/{roleId}', [TableBillingController::class, 'sessionUsers']);
    Route::get('table-user-billings/{storeId}/{userId}', [TableBillingController::class, 'sessionUserIndex']);
    Route::post('close-table', [TableBillingController::class, 'closeTableBilling']);
    Route::post('cancel-order-item', [TableBillingController::class, 'cancelOrderDetailItem']);

    // Sales Deposits
    Route::post('deposits', [SalesDepositController::class, 'store']);
    Route::get('deposits/{saleId}', [SalesDepositController::class, 'getSaleDeposits']);
    Route::put('deposits/{depositId}/status', [SalesDepositController::class, 'updateStatus']);
});

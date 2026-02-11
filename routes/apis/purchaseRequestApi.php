<?php

use App\Http\Controllers\payment\ReceiptController;
use App\Http\Controllers\purchase\PurchaseRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('purchase-request')->middleware('auth:sanctum')->group(function () {

    //    Resourcefully endpoint for orders
    Route::resource('requests', PurchaseRequestController::class);

//    get orders per store
    Route::get('request-details/{id}', [PurchaseRequestController::class, 'purchaseRequestDetails']);
    Route::get('pending-requests/{id}', [PurchaseRequestController::class, 'pendingPurchaseRequests']);
    Route::get('approved-requests/{id}', [PurchaseRequestController::class, 'approvedPurchaseRequests']);
    Route::post('approve-request', [PurchaseRequestController::class, 'approveRequest']);
    Route::get('unpurchased-products/{id}', [PurchaseRequestController::class, 'unPurchasedProducts']);
    Route::get('unspent-amount/{id}', [PurchaseRequestController::class, 'unspentAmount']);

});

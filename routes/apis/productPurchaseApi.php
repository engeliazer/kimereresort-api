<?php

use App\Http\Controllers\purchase\ProductPurchaseController;
use App\Http\Controllers\purchase\PurchaseRequestController;
use Illuminate\Support\Facades\Route;

Route::prefix('purchases')->middleware('auth:sanctum')->group(function () {

    //    Resourcefully endpoint for orders
    Route::resource('product-purchase', ProductPurchaseController::class);

//    get orders per store
    Route::get('store-product-purchases/{id}', [ProductPurchaseController::class, 'storeProductPurchases']);
    Route::get('initiated-product-purchases/{id}', [ProductPurchaseController::class, 'initiatedProductPurchases']);
    Route::get('verified-product-purchases/{id}', [ProductPurchaseController::class, 'verifiedProductPurchases']);
    Route::get('completed-product-purchases/{id}', [ProductPurchaseController::class, 'completedProductPurchases']);
    Route::get('product-purchase-details/{id}', [ProductPurchaseController::class, 'productPurchaseDetails']);
    Route::get('pending-requests/{id}', [PurchaseRequestController::class, 'pendingPurchaseRequests']);
    Route::get('approved-requests/{id}', [PurchaseRequestController::class, 'approvedPurchaseRequests']);
    Route::post('approve-request', [PurchaseRequestController::class, 'approveRequest']);
    Route::post('additional-item', [PurchaseRequestController::class, 'additionalPurchaseProductItem']);
    Route::get('incomplete-product-purchases/{id}', [PurchaseRequestController::class, 'incompleteProductPurchases']);

});

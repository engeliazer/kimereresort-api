<?php

use App\Http\Controllers\food\FoodBomController;
use App\Http\Controllers\food\FoodProductionController;
use App\Http\Controllers\food\FoodTypeController;
use App\Http\Controllers\food\MenuComponentController;
use App\Http\Controllers\food\MenuTypeController;
use App\Http\Controllers\product\ProductCategoryController;
use App\Http\Controllers\product\ProductPriceListController;
use App\Http\Controllers\product\ProductsController;
use App\Http\Controllers\product\SpoilProductController;
use App\Http\Controllers\product\StockRequisitionController;
use App\Http\Controllers\product\UnitOfMeasureController;
use App\Http\Controllers\purchase\PurchasesController;
use App\Http\Controllers\stock\CurrentStockController;
use App\Http\Controllers\stock\RequestStockController;
use App\Http\Controllers\stock\StockMovementController;
use App\Http\Controllers\stock\StockSessionController;
use App\Http\Controllers\stock\StockTakingController;
use App\Http\Controllers\vendors\VendorsController;
use Illuminate\Support\Facades\Route;

Route::prefix('products')->middleware('auth:sanctum')->group(function () {

//    Resourceful endpoint for categories
    Route::resource('categories', ProductCategoryController::class);

//    Product categories per store id
    Route::get('store-categories/{id}', [ProductCategoryController::class, 'categoriesPerStore']);

    //    Product per category
    Route::get('category-products/{id}', [ProductCategoryController::class, 'categoryProducts']);


    //    Product categories per store id
    Route::get('un-approved-categories/{id}', [ProductCategoryController::class, 'unApprovedCategories']);

    //    Product categories per store id
    Route::get('un-approved-products/{id}', [ProductCategoryController::class, 'unApprovedProducts']);

//   Resourceful endpoint for products
    Route::resource('products', ProductsController::class);

//    Get store product portfolio
    Route::post('store-product-portfolio', [ProductsController::class, 'getStoreProductPortfolio']);

//    Products per store id
    Route::get('store-products/{id}', [ProductsController::class, 'productsPerStore']);
    Route::get('store-products-with-stock/{id}', [ProductsController::class, 'productsPerStoreWithStock']);

//    Get all product classifications
    Route::get('classifications', [ProductsController::class, 'getClassifications']);

//    Update product classifications
    Route::post('update-classifications', [ProductsController::class, 'updateClassifications']);
//    Units of Measure
    Route::resource('units-of-measure', UnitOfMeasureController::class);

    //    Store purchases
    Route::get('store-purchases/{id}', [PurchasesController::class, 'storePurchases']);

//    Resourceful endpoint for vendors
    Route::resource('vendors', VendorsController::class);

//    Resourceful endpoint for purchases
    Route::resource('purchases', PurchasesController::class);

    //    get current stock summary using CurrentStockController
    Route::get('current-stock-summary/{id}', [CurrentStockController::class, 'currentStockSummary']);
    Route::get('sales-stock-summary/{id}', [CurrentStockController::class, 'salesStockSummary']);
    Route::get('overall-stock-status/{storeId}', [CurrentStockController::class, 'overallStockStatus']);
    Route::get('purchase-stock-status/{storeId}', [CurrentStockController::class, 'purchaseStockStatus']);
    Route::get('additional-purchase-stock-status/{storeId}/{id}', [CurrentStockController::class, 'additionalPurchaseStockStatus']);
//
//    get current stock details using CurrentStockController
    Route::get('current-stock-details/{id}', [CurrentStockController::class, 'currentStockDetails']);
    Route::get('stock-request-item-details/{storeId}/{productId}', [CurrentStockController::class, 'stockRequestItemDetails']);

//    get current stock details per product and price using CurrentStockController
    Route::get('product-price-stock-details/{productId}/{price}', [CurrentStockController::class, 'currentStockDetailsByProductAndPrice']);

//    get pending product prices
    Route::get('store-pending-price-product/{storeId}', [ProductPriceListController::class, 'pendingPriceList']);
    Route::get('pending-store-price-product/{storeId}', [ProductPriceListController::class, 'pendingStorePriceList']);
    Route::get('store-pending-price-product-categories/{storeId}', [ProductPriceListController::class, 'pendingPriceCategories']);
    Route::get('store-pending-price-products/{storeId}/{categoryId}', [ProductPriceListController::class, 'pendingProducts']);
    Route::get('stock-movement/{storeId}', [StockMovementController::class, 'getMovements']);
    Route::get('stock-status/{storeId}', [StockMovementController::class, 'getStockStatus']);
    Route::resource('product-price-list', ProductPriceListController::class);
    Route::resource('update-product-price', ProductPriceListController::class);
    Route::post('update-product-quantity', [ProductPriceListController::class, 'updateQuantity']);
    Route::resource('stock-movements', StockMovementController::class);
    Route::resource('stock-request', RequestStockController::class);

//    get stock request details
    Route::get('store-stock-sessions/{id}', [StockSessionController::class, 'viewSessions']);
    Route::get('un-cleared-stock-sessions', [StockSessionController::class, 'unClearedStockSessions']);
    Route::get('stock-session-details/{id}', [StockSessionController::class, 'getSessionStockVerifications']);
    Route::post('close-stock-session', [StockSessionController::class, 'closeStockSession']);

    // Get current active session for a store
    Route::get('current-session/{storeId}', [StockSessionController::class, 'getCurrentSession']);
    Route::get('current-session-simple/{storeId}', [StockSessionController::class, 'getCurrentSessionSimple']);
    Route::get('overdue-sessions', [StockSessionController::class, 'getOverdueSessions']);
    Route::post('bulk-close-sessions', [StockSessionController::class, 'bulkCloseSessions']);

//    spoil products resourceful api
    Route::resource('spoil-products', SpoilProductController::class);
    Route::get('store-spoil-products/{storeId}', [SpoilProductController::class, 'storeIndex']);
    Route::get('stock-requisition-products/{storeId}/{targetStore}', [RequestStockController::class, 'stockRequisitionProducts']);
    Route::resource('stock-requisition', StockRequisitionController::class);
    Route::post('edit-stock-requisition-detail', [StockRequisitionController::class, 'editDetailItem']);
    Route::post('delete-stock-requisition-detail', [StockRequisitionController::class, 'deleteDetailItem']);
    Route::get('stock-requisitions/{storeId}/{myRole}', [StockRequisitionController::class,'pendingStockRequisitions']);
    Route::get('processed-stock-requisitions/{storeId}/{myRole}', [StockRequisitionController::class,'processedStockRequisitions']);
    Route::get('approved-stock-requisitions/{storeId}/{myRole}', [StockRequisitionController::class,'approvedStockRequisitions']);
    Route::get('stock-requisition-details/{id}', [StockRequisitionController::class,'stockRequisitionDetails']);

    // Stock Taking Sessions Routes
    Route::get('all-stock-taking-sessions', [StockTakingController::class, 'getAllStockTakingSessions']);
    Route::get('store-stock-taking-sessions/{storeId}', [StockTakingController::class, 'getStoreStockSessions']);
    Route::post('create-stock-taking-session', [StockTakingController::class, 'createStockSession']);
    Route::post('close-stock-taking-session', [StockTakingController::class, 'closeStockSession']);
    Route::get('stock-taking-session-details/{sessionId}', [StockTakingController::class, 'getStockSessionDetails']);
    Route::get('stock-taking-status/{sessionId}', [StockTakingController::class, 'getStockTakingStatus']);
    Route::put('stock-taking/update-physical-count', [StockTakingController::class, 'updatePhysicalCount']);
    Route::put('stock-taking/process-session', [StockTakingController::class, 'processStockTaking']);
    Route::get('pending-stock-taking', [StockTakingController::class, 'getPendingStockTaking']);
    Route::get('stock-taking-history', [StockTakingController::class, 'getStockTakingHistory']);


    // Food BOM (Bill of Materials) Routes
    Route::resource('food-bom', FoodBomController::class);
    Route::get('food-bom-product/{productId}', [FoodBomController::class, 'bomPerProduct']);
    Route::get('food-bom-store/{storeId}', [FoodBomController::class, 'bomPerStore']);

    // Food Production Routes
    Route::resource('food-productions', FoodProductionController::class);
    Route::get('food-productions-store/{storeId}', [FoodProductionController::class, 'productionsPerStore']);
    Route::get('food-productions/{id}/details', [FoodProductionController::class, 'getProductionDetails']);
    Route::post('food-productions/{id}/post', [FoodProductionController::class, 'postProduction']);
    Route::post('food-productions/{id}/void', [FoodProductionController::class, 'voidProduction']);

    // Food Types Routes
    Route::resource('food-types', FoodTypeController::class);
    Route::get('food-types-store/{storeId}', [FoodTypeController::class, 'foodTypesPerStore']);
    Route::post('food-types/{id}/approve', [FoodTypeController::class, 'processApproval']);

    // Menu Types Routes
    Route::resource('menu-types', MenuTypeController::class);
    Route::get('menu-types-store/{storeId}', [MenuTypeController::class, 'menuTypesPerStore']);
    Route::post('menu-types/{id}/approve', [MenuTypeController::class, 'processApproval']);

    // Product unit of measure
    Route::get('product-uom/{productId}', [ProductsController::class, 'getProductUom']);

    // Menu Components Routes
    Route::resource('menu-components', MenuComponentController::class);
    Route::get('menu-components-product/{menuProductId}', [MenuComponentController::class, 'componentsPerMenuProduct']);
    Route::get('menu-components-product/{menuProductId}/active', [MenuComponentController::class, 'activeComponentsPerMenuProduct']);
    Route::get('menu-components-type/{menuTypeId}', [MenuComponentController::class, 'componentsPerMenuType']);

});

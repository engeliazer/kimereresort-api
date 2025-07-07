<?php

use App\Http\Controllers\asset\AssetBatchController;
use App\Http\Controllers\asset\AssetCategoryController;
use App\Http\Controllers\asset\AssetController;
use App\Http\Controllers\asset\AssetDepreciationController;
use App\Http\Controllers\asset\AssetLocationController;
use Illuminate\Support\Facades\Route;

Route::prefix('asset')->middleware('auth:sanctum')->group(function () {

//    resourceful endpoint for utility types
    Route::resource('asset-categories', AssetCategoryController::class);
    Route::resource('assets', AssetController::class);
//    Route::resource('lease-spaces', AssetCategoryController::class);
    Route::get('store-asset-categories/{storeId}', [AssetCategoryController::class, 'storeIndex']);
    Route::get('store-assets/{storeId}', [AssetController::class, 'storeIndex']);
    Route::get('search-store-assets/{storeId}/{searchValue}', [AssetController::class, 'searchStoreAsset']);
    Route::get('asset-summary/{id}', [AssetController::class, 'assetSummary']);
    Route::resource('asset-purchase', AssetBatchController::class);
    Route::resource('asset-depreciation', AssetDepreciationController::class);
    Route::resource('asset-movement', AssetLocationController::class);

});

<?php

use App\Http\Controllers\utilities\UtilitiesController;
use App\Http\Controllers\utilities\UtilityTypesController;
use Illuminate\Support\Facades\Route;

Route::prefix('utilities')->middleware('auth:sanctum')->group(function () {
    // Move your utility-related routes here
    Route::resource('/', UtilitiesController::class);
    Route::get('store-utilities/{id}', [UtilitiesController::class, 'indexPerStore']);
    Route::put('update-utility/{id}', [UtilitiesController::class, 'update']);
    Route::get('store-pending-utilities/{id}/{status}', [UtilitiesController::class, 'pendingPerStore']);
    Route::get('store-utilities/{id}/{from_date}/{to_date}', [UtilitiesController::class, 'storeUtilitiesBetweenDates']);
    Route::post('approve-utility', [UtilitiesController::class, 'approveUtility']);
//    resourceful endpoint for utility types
    Route::resource('utility-types', UtilityTypesController::class);
    Route::get('utility-categories/{id}', [UtilityTypesController::class, 'utilityTypes']);
});

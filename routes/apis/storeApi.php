<?php

use App\Http\Controllers\centers\StoreController;
use Illuminate\Support\Facades\Route;

Route::prefix('stores')->middleware('auth:sanctum')->group(function () {

    Route::resource('stores', StoreController::class);
    Route::get('subscriber-stores/{id}', [StoreController::class, 'subscriberStores']);
    Route::get('store-subscriber/{id}', [StoreController::class, 'storeSubscriber']);

});

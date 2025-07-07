<?php

use App\Http\Controllers\centers\StoreController;
use App\Http\Controllers\subscribers\SubscriberRegistrationController;
use Illuminate\Support\Facades\Route;

Route::resource('subscriber/registrations', SubscriberRegistrationController::class);


Route::prefix('subscribers')->middleware('auth:sanctum')->group(function () {
    //    resourceful endpoint for CashFlow
    Route::get('subscriber-stores/{id}', [StoreController::class, 'subscriberStores']);

});

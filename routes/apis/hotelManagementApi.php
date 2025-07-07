<?php

// use App\HotelManagement\Controllers\AccommodationController;
use App\HotelManagement\Controllers\BookingController;
use App\HotelManagement\Controllers\BookingApprovalController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    // Accommodation Routes - Commented out until AccommodationController is created
    // Route::prefix('accommodations')->group(function () {
    //     Route::get('/', [AccommodationController::class, 'index']);
    //     Route::post('/', [AccommodationController::class, 'store']);
    //     Route::get('/{id}', [AccommodationController::class, 'show']);
    //     Route::put('/{id}', [AccommodationController::class, 'update']);
    //     Route::delete('/{id}', [AccommodationController::class, 'destroy']);
    // });

    // Booking Routes
    Route::prefix('bookings')->group(function () {
        Route::get('/', [BookingController::class, 'index']);
        Route::post('/', [BookingController::class, 'store']);
        Route::get('/{id}', [BookingController::class, 'show']);
        Route::put('/{id}', [BookingController::class, 'update']);
        Route::post('/{id}/cancel', [BookingController::class, 'cancel']);
        Route::get('/guest/{guestId}/history', [BookingController::class, 'guestHistory']);
    });

    // Booking Approval Routes
    Route::prefix('booking/approvals')->group(function () {
        Route::get('/', [BookingApprovalController::class, 'index']);
        Route::get('/{id}', [BookingApprovalController::class, 'show']);
        Route::post('/{id}/process', [BookingApprovalController::class, 'process']);
        Route::post('/bulk-process', [BookingApprovalController::class, 'bulkProcess']);
    });
}); 
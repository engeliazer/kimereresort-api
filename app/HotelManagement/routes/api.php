<?php

use Illuminate\Support\Facades\Route;
use App\HotelManagement\Controllers\BookingController;
use App\HotelManagement\Controllers\RoomController;
use App\HotelManagement\Controllers\RoomTypeController;
use App\HotelManagement\Controllers\AmenityController;
use App\HotelManagement\Controllers\BookingApprovalController;
use App\HotelManagement\Controllers\DashboardController;
use App\HotelManagement\Controllers\RoomStatusController;
use App\HotelManagement\Controllers\HouseKeepingController;
use App\HotelManagement\Models\Amenity;

// Dashboard Routes
Route::prefix('api/dashboard')->middleware('auth:sanctum')->group(function () {
    Route::get('/room-status', [DashboardController::class, 'getRoomStatusOverview']);
    Route::get('/room-type-stats', [DashboardController::class, 'getRoomTypeStats']);
    Route::get('/rooms', [DashboardController::class, 'getRoomList']);
});

Route::prefix('api/booking')->middleware('auth:sanctum')->group(function () {
    // Specific routes first (before parameterized routes)
    Route::get('/room-availability', [RoomController::class, 'availability']);
    Route::post('/extend', [BookingController::class, 'extend']);
    Route::post('/change-room', [BookingController::class, 'changeRoom']);
    Route::post('/request-cancellation', [BookingController::class, 'requestCancellation']);

    // Approval routes
    Route::get('/approvals', [BookingApprovalController::class, 'index']);
    Route::get('/approvals/{id}', [BookingApprovalController::class, 'show']);
    Route::post('/approvals/{id}/process', [BookingApprovalController::class, 'process']);
    Route::post('/approvals/bulk-process', [BookingApprovalController::class, 'bulkProcess']);

    // Check-in/Check-out routes
    Route::post('/check-in', [BookingController::class, 'checkIn']);
    Route::post('/check-out', [BookingController::class, 'checkOut']);
    Route::post('/check-out/{bookingId}', [BookingController::class, 'checkOutByBooking']);

    // Basic CRUD routes
    Route::get('/', [BookingController::class, 'index']);
    Route::post('/', [BookingController::class, 'store']);

    // Parameterized routes last (to avoid conflicts)
    Route::post('/cancel/{booking}', [BookingController::class, 'cancel']);
    Route::get('/{booking}', [BookingController::class, 'show']);
    Route::put('/{booking}', [BookingController::class, 'update']);
});

Route::prefix('api/room')->group(function () {
    Route::get('/available', [RoomController::class, 'available']);
    Route::get('/availability', [RoomController::class, 'availability']);
    Route::get('/status', [RoomController::class, 'status']);
    Route::get('/', [RoomController::class, 'index']);
    Route::post('/', [RoomController::class, 'store']);
    Route::get('/{room}', [RoomController::class, 'show']);
    Route::put('/{room}', [RoomController::class, 'update']);
    Route::delete('/{room}', [RoomController::class, 'destroy']);
});

Route::prefix('api/room-type')->group(function () {
    // Public routes
    Route::get('/', [RoomTypeController::class, 'index']);
    Route::get('/{roomType}', [RoomTypeController::class, 'show']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/', [RoomTypeController::class, 'store']);
        Route::put('/{roomType}', [RoomTypeController::class, 'update']);
        Route::delete('/{roomType}', [RoomTypeController::class, 'destroy']);
    });
});

Route::prefix('api/amenity')->group(function () {
    // Debug route
    Route::get('/debug/{id}', function ($id) {
        $amenity = Amenity::find($id);
        return response()->json([
            'exists' => $amenity ? true : false,
            'data' => $amenity
        ]);
    });

    // Public routes
    Route::get('/', [AmenityController::class, 'index']);
    Route::get('/{amenity}', [AmenityController::class, 'show']);

    // Protected routes
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/', [AmenityController::class, 'store']);
        Route::put('/{amenity}', [AmenityController::class, 'update']);
        Route::delete('/{amenity}', [AmenityController::class, 'destroy']);
    });
});

// Room Status Management Routes
Route::prefix('api/room-status')->middleware('auth:sanctum')->group(function () {
    // Update room status (cleaning/maintenance)
    Route::post('/update', [RoomStatusController::class, 'updateStatus']);
    
    // Get rooms for cleaning
    Route::get('/cleaning', [RoomStatusController::class, 'getRoomsForCleaning']);
    
    // Complete cleaning
    Route::post('/complete-cleaning', [RoomStatusController::class, 'completeCleaning']);
    
    // Get rooms under maintenance
    Route::get('/maintenance', [RoomStatusController::class, 'getRoomsUnderMaintenance']);
    
    // Complete maintenance
    Route::post('/complete-maintenance', [RoomStatusController::class, 'completeMaintenance']);
});

// Housekeeping Management Routes
Route::prefix('api/housekeeping')->middleware('auth:sanctum')->group(function () {
    // Create housekeeping assignment
    Route::post('/assignments', [HouseKeepingController::class, 'createAssignment']);
    
    // Get housekeeping assignments
    Route::get('/assignments', [HouseKeepingController::class, 'getAssignments']);
    
    // Get assignment details by ID (for debugging)
    Route::get('/assignments/{id}', [HouseKeepingController::class, 'getAssignmentById']);
    
    // Update materials for an assignment
    Route::put('/assignments/{id}/materials', [HouseKeepingController::class, 'updateMaterials']);
    
    // Confirm materials for an assignment
    Route::post('/assignments/confirm-materials', [HouseKeepingController::class, 'confirmMaterials']);
    
    // Update status for an assignment
    Route::put('/assignments/{id}/status', [HouseKeepingController::class, 'updateStatus']);
    
    // Get housekeeping reports
    Route::get('/reports', [HouseKeepingController::class, 'getReports']);
});

// Booking Deposits API
Route::prefix('api/booking-deposits')->middleware('auth:sanctum')->group(function () {
    Route::post('/deposits', [\App\HotelManagement\Controllers\BookingDepositController::class, 'store']);
    Route::get('/deposits', [\App\HotelManagement\Controllers\BookingDepositController::class, 'index']);
    Route::get('/deposits/statistics', [\App\HotelManagement\Controllers\BookingDepositController::class, 'statistics']);
    Route::get('/current-stock-date', [\App\HotelManagement\Controllers\BookingDepositController::class, 'getCurrentStockDate']);
    Route::get('/available-deposit-ids', [\App\HotelManagement\Controllers\BookingDepositController::class, 'getAvailableDepositIds']);
    Route::get('/deposits/{id}', [\App\HotelManagement\Controllers\BookingDepositController::class, 'show']);
    Route::put('/deposits/{id}', [\App\HotelManagement\Controllers\BookingDepositController::class, 'update']);
    Route::put('/deposits/{id}/allocate', [\App\HotelManagement\Controllers\BookingDepositController::class, 'allocate']);
    // Add more reporting endpoints as needed
}); 
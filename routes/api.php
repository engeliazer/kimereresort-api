<?php

use App\Http\Controllers\auth\AuthenticationController;
use App\Http\Controllers\images\ImagesController;
use App\Http\Controllers\notification\SmsController;
use App\Http\Controllers\orders\OrdersController;
use App\Http\Controllers\purchases\PurchasesController;
use App\Http\Controllers\stores\StoreController;
use App\Http\Controllers\subscribers\SubscriberController;
use App\Http\Controllers\support\ITSupportController;
use App\Http\Controllers\vendors\VendorsController;
use App\HotelManagement\Controllers\BookingController;
use App\HotelManagement\Controllers\BookingApprovalController;
use App\HotelManagement\Controllers\RoomController;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

//Include utility routes
// Include utility routes
include __DIR__ . '/apis/utilityApi.php';
// Include SMS routes
//include __DIR__ . '/apis/SMSServicesApi.php';
// Include dashboard routes
include __DIR__ . '/apis/dashboardApi.php';
// Include products routes
include __DIR__ . '/apis/productsApi.php';
// Include stock routes
include __DIR__ . '/apis/stockApi.php';
// Include accounting routes
//include __DIR__ . '/apis/accountingApi.php';
// Include subscribers routes
include __DIR__ . '/apis/subscriberApi.php';
// Include accounting routes
include __DIR__ . '/apis/leaseApi.php';
// Include customers routes
include __DIR__ . '/apis/customerApi.php';
// Include stores routes
include __DIR__ . '/apis/storeApi.php';
// Include assets routes
include __DIR__ . '/apis/assetApi.php';
// Include sales routes
include __DIR__ . '/apis/salesApi.php';
// Include payment routes
include __DIR__ . '/apis/paymentApi.php';
// Include purchase requests
include __DIR__ . '/apis/purchaseRequestApi.php';
// Include purchase requests
include __DIR__ . '/apis/reportsApi.php';
// Include purchases
include __DIR__ . '/apis/productPurchaseApi.php';
// Include hotel management routes
include __DIR__ . '/apis/hotelManagementApi.php';
// Include approval routes
include __DIR__ . '/apis/approvalApi.php';
// Include hotel management module routes
include __DIR__ . '/../app/HotelManagement/routes/api.php';
/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('login', [AuthenticationController::class, 'login']);
Route::post('create-user-super', [AuthenticationController::class, 'create']);
Route::post('register-participant', [AuthenticationController::class, 'create']);
// Public endpoint: get subscriber by reference number (no auth required)
Route::get('subscriber-by-reference/{reference_no}', [SubscriberController::class, 'showByReferenceNo']);
//    get Images
//Route::get('/images/categories/{imageName}', [ImagesController::class, 'getImage']);

//    get support centers using ITSupportController
//Route::resource('business_support', ITSupportController::class);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('create-user', [AuthenticationController::class, 'create']);
    Route::post('lock-user', [AuthenticationController::class, 'lockUser']);
    Route::get('users-list/{storeId}', [AuthenticationController::class, 'index']);
    //    Switch between user roles
    Route::post('switch-role', [AuthenticationController::class, 'switchUserRoles']);
//    Resourceful endpoint for subscribers (protected)
    Route::resource('subscribers', SubscriberController::class);
//    Reset user password
    Route::post('reset-password', [AuthenticationController::class, 'resetPassword']);

//    EndPoint to create user using AuthController
    Route::post('create-user', [AuthenticationController::class, 'store']);

//    Change Password
    Route::post('change-password', [AuthenticationController::class, 'changePassword']);

//    Assign User Stores using AuthController
    Route::post('assign-store', [AuthenticationController::class, 'assignStore']);

//    get user details
    Route::get('user-details/{id}', [AuthenticationController::class, 'show']);

//    Delete User Store
    Route::post('delete-user-store', [AuthenticationController::class, 'deleteUserStore']);

//    Assign user role using AuthController
    Route::post('assign-role', [AuthenticationController::class, 'assignRole']);

//    get all roles
    Route::get('roles', [AuthenticationController::class, 'getRoles']);

//    Delete user role using AuthController
    Route::post('delete-user-role', [AuthenticationController::class, 'deleteUserRole']);


//    Get vendors per store
    Route::get('store-vendors/{id}', [VendorsController::class, 'vendorsPerStore']);

    Route::post('send-sms', [SmsController::class, 'sendSms']);
    Route::post('send-sms/bulk', [SmsController::class, 'sendBulkSms']);
    Route::get('sms/sms-balance', [SmsController::class, 'smsBalance']);
    Route::get('sms/reports', [SmsController::class, 'smsReports']);
    Route::post('sms/portal-access', [SmsController::class, 'portalAccess']);

    Route::prefix('booking')->group(function () {
        Route::get('/', [BookingController::class, 'index']);
        Route::post('/', [BookingController::class, 'store']);
        
        // Specific routes first (before parameterized routes)
        Route::get('/room-availability', [RoomController::class, 'availability']);
        
        // Approval routes - must come before parameterized routes
        Route::get('/approvals', [BookingApprovalController::class, 'index']);
        Route::get('/approvals/{id}', [BookingApprovalController::class, 'show']);
        Route::post('/approvals/{id}/process', [BookingApprovalController::class, 'process']);
        Route::post('/approvals/bulk-process', [BookingApprovalController::class, 'bulkProcess']);
        
        // Parameterized routes last
        Route::get('/{booking}', [BookingController::class, 'show']);
        Route::put('/{booking}', [BookingController::class, 'update']);
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel']);
        Route::post('/{booking}/check-in', [BookingController::class, 'checkIn']);
        Route::post('/{booking}/check-out', [BookingController::class, 'checkOut']);
    });

    Route::prefix('hotel-management')->group(function () {
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::post('/extend', [BookingController::class, 'extend']);
        Route::post('/change-room', [BookingController::class, 'changeRoom']);
        Route::post('/check-in', [BookingController::class, 'checkIn']);
        Route::post('/check-out', [BookingController::class, 'checkOut']);
        Route::post('/cancel', [BookingController::class, 'cancel']);
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
    });

    Route::get('/user', function (Request $request) {
        return $request->user();
    });
});

// Hotel Management Routes
Route::prefix('hotel-management')->group(function () {
    // Booking Approval Routes
    Route::prefix('booking/approvals')->group(function () {
        Route::get('/', [BookingApprovalController::class, 'index']);
        Route::get('/{id}', [BookingApprovalController::class, 'show']);
        Route::post('/{id}/process', [BookingApprovalController::class, 'process']);
        Route::post('/bulk-process', [BookingApprovalController::class, 'bulkProcess']);
    });
});

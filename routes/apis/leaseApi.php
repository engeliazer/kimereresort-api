<?php

use App\Http\Controllers\lease\ContractualAccommodationController;
use App\Http\Controllers\lease\ContractualBookingNoticeController;
use App\Http\Controllers\lease\LeaseBookingController;
use App\Http\Controllers\lease\LeaseBookingDetailController;
use App\Http\Controllers\lease\LeaseSpacesController;
use App\Http\Controllers\lease\LeaseStatusChangeController;
use App\Http\Controllers\lease\LeaseTypesController;
use App\Http\Controllers\lease\LeasingController;
use App\Http\Controllers\lease\RoomBookingDepositController;
use App\Http\Controllers\lease\RoomOccupancyController;
use Illuminate\Support\Facades\Route;

Route::prefix('lease')->middleware('auth:sanctum')->group(function () {

//    resourceful endpoint for utility types
    Route::resource('lease-types', LeaseTypesController::class);
    Route::resource('lease-spaces', LeaseSpacesController::class);
    Route::get('store-lease-types/{storeId}/{category}', [LeaseTypesController::class, 'storeIndex']);
    Route::get('store-lease-spaces/{storeId}/{category}', [LeaseSpacesController::class, 'storeIndex']);
    Route::get('store-booked-lease-spaces/{storeId}', [LeaseBookingController::class, 'storeBookedSpaces']);
    Route::get('search-booked-lease-spaces/{storeId}/{searchItem}', [LeaseBookingController::class, 'searchBookedSpaces']);

    Route::get('store-leased-spaces/{storeId}/{category}', [LeasingController::class, 'storeLeasedSpaces']);
    Route::get('cancellable-leased-spaces/{storeId}/{category}', [LeasingController::class, 'storeCancellableLease']);
    Route::get('search-leased-spaces/{storeId}/{category}/{searchItem}', [LeasingController::class, 'searchLeasedSpaces']);
    Route::resource('booking', LeaseBookingController::class);
    Route::get('store-bookings/{storeId}/{leaseSpaceId}', [LeaseBookingController::class, 'storeIndex']);
    Route::get('store-pending-bookings/{storeId}/{category}/{status}', [LeaseBookingController::class, 'pendingBookings']);
//    Route::get('store-bookings/{storeId}/{leaseSpaceId}', [LeaseBookingController::class,'storeIndex']);
    Route::resource('leasing', LeasingController::class);
    Route::resource('check-in-cancellation', LeaseStatusChangeController::class);
    Route::get('checkin-cancellation-details/{id}', [LeaseStatusChangeController::class, 'requestDetails']);
    Route::post('approve-cancellation-request', [LeaseStatusChangeController::class, 'approveRequest']);
    Route::get('pending-cancellations/{id}', [LeaseStatusChangeController::class, 'pendingLeaseCancellations']);
    Route::get('store-checked-in-spaces/{storeId}/{category}', [LeasingController::class, 'unSettledCheckIns']);
    Route::get('search-checked-in-spaces/{storeId}/{category}/{searchItem}', [LeasingController::class, 'searchSettledCheckIns']);
    Route::get('checkin-order-details/{id}', [LeasingController::class, 'orderDetails']);
    Route::resource('booking-details', LeaseBookingDetailController::class);
    Route::get('store-booking-details/{id}', [LeaseBookingDetailController::class, 'leasedBookingDetails']);
    Route::get('server-time', [LeaseBookingDetailController::class, 'checkServerTime']);
    Route::post('check-out', [LeaseBookingDetailController::class, 'checkOut']);
    Route::get('active-check-ins/{storeId}', [LeaseBookingDetailController::class, 'activeCheckIns']);
    Route::get('checked-in-customers/{storeId}', [LeaseBookingDetailController::class, 'checkedInCustomers']);
    Route::get('booking-details-by-id/{leaseBookingId}', [LeaseBookingDetailController::class, 'getBookingDetails']);
    Route::post('daily-booking-checkin', [LeaseBookingDetailController::class, 'dailyBookingCheckin']);
    Route::post('cancel-booking-details', [LeaseBookingDetailController::class, 'cancelBookingDetails']);
    Route::post('check-room-availability', [LeaseBookingDetailController::class, 'checkRoomAvailability']);
    Route::post('extend-booking-details', [LeaseBookingDetailController::class, 'extendBookingDetails']);
    Route::post('booking-check-out', [LeaseBookingDetailController::class, 'bookingCheckOut']);

    // Room Booking Deposits
    Route::get('booking-deposits/{leaseBookingId}', [RoomBookingDepositController::class, 'getDepositsByBooking']);
    Route::post('booking-deposits', [RoomBookingDepositController::class, 'store']);
    Route::put('booking-deposits/status', [RoomBookingDepositController::class, 'updateStatus']);
    Route::delete('booking-deposits/{id}', [RoomBookingDepositController::class, 'destroy']);
    Route::get('deposits-by-date', [RoomBookingDepositController::class, 'getDepositsByStockDate']);

    // Room Occupancy (booking_id + lease_space_id + occupancy_date)
    Route::get('room-occupancy', [RoomOccupancyController::class, 'index']);
    Route::post('room-occupancy/sync', [RoomOccupancyController::class, 'sync']);
    Route::post('room-occupancy', [RoomOccupancyController::class, 'storeOrUpdate']);
    Route::get('room-occupancy/by-booking-space/{bookingId}/{leaseSpaceId}', [RoomOccupancyController::class, 'byBookingAndSpace']);
    Route::get('room-occupancy/details/{id}', [RoomOccupancyController::class, 'show']);
    Route::delete('room-occupancy/{id}', [RoomOccupancyController::class, 'destroy']);

    Route::resource('contractual-accommodation', ContractualAccommodationController::class);
    Route::get('store-contractual-accommodation/{storeId}', [ContractualAccommodationController::class, 'storeIndex']);
    Route::resource('contractual-booking-notice', ContractualBookingNoticeController::class);
    Route::get('store-contractual-booking-notice/{storeId}', [ContractualBookingNoticeController::class,'storeIndex']);
    Route::get('store-contractual-booking-notice-details/{id}', [ContractualBookingNoticeController::class,'noticeDetails']);
    Route::get('booking-discount-approvals/{id}', [LeaseBookingController::class,'bookingDiscountApprovals']);

    Route::get('next-check-in-dates/{bookingId}', [LeasingController::class,'getNextAvailableCheckInDates']);
    Route::post('extend-check-in', [LeasingController::class, 'extendCheckIn']);


});

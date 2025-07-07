<?php

use App\Http\Controllers\customers\CompaniesController;
use App\Http\Controllers\customers\CustomersController;
use Illuminate\Support\Facades\Route;

Route::prefix('customers')->middleware('auth:sanctum')->group(function () {

//    resourceful endpoint for utility types
    Route::resource('customers', CustomersController::class);
    Route::resource('companies', CompaniesController::class);
    Route::get('store-customers/{storeId}', [CustomersController::class, 'storeIndex']);
    Route::get('store-companies/{storeId}', [CompaniesController::class, 'storeIndex']);
    Route::get('service-centers/{customerId}', [CustomersController::class, 'customerServiceCenters']);
    Route::get('company-customers/{id}', [CustomersController::class, 'companyCustomers']);
    Route::get('customer-portfolio/{id}/{type}', [CustomersController::class, 'customerPortfolio']);
});

<?php

use App\Http\Controllers\notifications\SMSController;
use Illuminate\Support\Facades\Route;

Route::prefix('sms')->middleware('auth:sanctum')->group(function () {
//Check sms balance
    Route::get('sms-balance', [SMSController::class, 'checkSMSBalance']);
//send sms
    Route::get('send-sms', [SMSController::class, 'sendSMS']);
});

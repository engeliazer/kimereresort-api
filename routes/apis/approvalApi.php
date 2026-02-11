<?php

use App\Http\Controllers\common\ApprovalProcessController;
use Illuminate\Support\Facades\Route;

Route::prefix('approval')->middleware('auth:sanctum')->group(function () {

    // List all approval processes
    Route::get('processes', [ApprovalProcessController::class, 'listProcesses']);

    // Get all steps for a given approval process
    Route::get('processes/{processId}/steps', [ApprovalProcessController::class, 'getSteps']);

    // Save (replace) all approval steps for a given process in one request
    Route::post('processes/{processId}/steps', [ApprovalProcessController::class, 'saveSteps']);

    // Reset approval steps for a given process back to default definition
    Route::post('processes/{processId}/steps/reset', [ApprovalProcessController::class, 'resetSteps']);

    // Determine the current required approval step for a process instance
    Route::post('current-step', [ApprovalProcessController::class, 'currentStep']);

});


<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('payin/api/v2/t12/external/upi/qr')->middleware(\App\Http\Middleware\PayinSecurityMiddleware::class)->group(function () {
    Route::post('/generate/intent', [\App\Http\Controllers\PayinController::class, 'generateIntent']);
    Route::post('/status', [\App\Http\Controllers\PayinController::class, 'checkStatus']);
});

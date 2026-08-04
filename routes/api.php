<?php

use App\Http\Controllers\Api\CourierAuthController;
use App\Http\Controllers\Api\CourierDeliveryController;
use App\Http\Controllers\Api\CourierNotificationController;
use App\Http\Controllers\Api\CourierProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/courier')->group(function () {
    Route::post('login', [CourierAuthController::class, 'login'])
        ->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('me', [CourierAuthController::class, 'me']);
        Route::patch('me', [CourierProfileController::class, 'update']);
        Route::post('me/avatar', [CourierProfileController::class, 'updateAvatar']);
        Route::delete('me/avatar', [CourierProfileController::class, 'destroyAvatar']);
        Route::patch('me/password', [CourierProfileController::class, 'updatePassword']);
        Route::post('logout', [CourierAuthController::class, 'logout']);

        Route::get('deliveries', [CourierDeliveryController::class, 'index']);
        Route::get('deliveries/{sale}', [CourierDeliveryController::class, 'show']);
        Route::post('deliveries/{sale}/claim', [CourierDeliveryController::class, 'claim']);
        Route::patch('deliveries/{sale}/status', [CourierDeliveryController::class, 'updateStatus']);

        Route::get('notifications', [CourierNotificationController::class, 'index']);
        Route::patch('notifications/{notification}/read', [CourierNotificationController::class, 'markAsRead']);
    });
});

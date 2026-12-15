<?php

use Core\Users\Controllers\Api\AddressesController;
use Core\Users\Controllers\Api\AuthenticationController;
use Core\Users\Controllers\Api\Driver\AuthController;
use Core\Users\Controllers\Api\FavsController;
use Core\Users\Controllers\Api\PointsController;
use Core\Users\Controllers\Api\Technical\AuthController as TechnicalAuthController;
use Core\Users\Controllers\Api\UserController;
use Core\Users\Controllers\Api\UserAttributionController;
use Core\Users\Controllers\Api\UserAcquisitionController;
use Core\Users\Controllers\Api\BranchWebhookController;
use Core\Users\Controllers\Api\DeviceSyncController;
use Illuminate\Support\Facades\Route;


//all users routes
Route::group([
    'middleware' => ['auth:sanctum', 'active']
], function () {
    Route::post('devices/sync', [DeviceSyncController::class, 'sync']);
    Route::delete('devices/{installation_id}/user', [DeviceSyncController::class, 'detach']);
    Route::put('client/notification-preference', [DeviceSyncController::class, 'updateMarketingPreference']);
    Route::post('update_fcm', [UserController::class, 'updateFcm']);
    Route::post('delete_account', [UserController::class, 'deleteAccount']);
    Route::post('attribution', [UserAttributionController::class, 'store']);
    Route::apiResource('addresses', AddressesController::class);
    Route::post('addresses/{id}/delete', [AddressesController::class, 'destroy']);
    Route::post('addresses/delete/{id}', [AddressesController::class, 'destroy']);
});

Route::group([
    'middleware' => ['auth:sanctum', 'role:client']
], function () {
    Route::post('user/acquisition', [UserAcquisitionController::class, 'store']);
});

//all client routes
Route::group([
    'prefix' => 'client',
], function () {
    Route::post('/login', [AuthenticationController::class, 'login']);
    Route::post('/login_new', [AuthenticationController::class, 'loginNew']);
    Route::post('/verify', [AuthenticationController::class, 'verify']);
    Route::post('/send_code', [AuthenticationController::class, 'sendCode']);
    Route::post('/check_profile', [AuthenticationController::class, 'checkProfile']);
});

Route::group([
    'prefix' => 'client',
    'middleware' => ['auth:sanctum', 'role:client', 'active']
], function () {

    //all client routes on points
    Route::group(['prefix' => 'points', 'as' => 'points.'], function () {
        Route::get('/', [PointsController::class, 'index']);
    });
    //all client routes on fav
    Route::group(['prefix' => 'fav', 'as' => 'fav.'], function () {
        Route::get('/', [FavsController::class, 'index']);
        Route::post('/', [FavsController::class, 'store']);
    });

    Route::get('/profile', [AuthenticationController::class, 'profile']);
    Route::get('/referral', [AuthenticationController::class, 'referral']);
    Route::post('/referral/update', [AuthenticationController::class, 'referralUpdate']);
    Route::post('/edit_profile', [AuthenticationController::class, 'editProfile']);
    Route::post('/update_location', [AuthenticationController::class, 'updateLocation']);
    Route::post('/update_qr_code', [AuthenticationController::class, 'updateQrCode']);
    Route::post('/logout', [AuthenticationController::class, 'logout']);

    Route::apiResource('addresses', AddressesController::class);
    Route::post('addresses/{id}/delete', [AddressesController::class, 'destroy']);
    Route::post('addresses/delete/{id}', [AddressesController::class, 'destroy']);

});

//all driver routes
Route::group([
    'prefix' => 'driver',
], function () {
    Route::post('/login', [AuthController::class, 'login']);
});

Route::group([
    'prefix' => 'driver',
    'middleware' => ['auth:sanctum', 'role:driver', 'active']
], function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/edit_profile', [AuthController::class, 'edit_profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

//all technical routes
Route::group([
    'prefix' => 'technical',
], function () {
    Route::post('/login', [TechnicalAuthController::class, 'login']);
});

Route::group([
    'prefix' => 'technical',
    'middleware' => ['auth:sanctum', 'role:technical', 'active']
], function () {
    Route::get('/profile', [TechnicalAuthController::class, 'profile']);
    Route::post('/edit_profile', [TechnicalAuthController::class, 'edit_profile']);
    Route::post('/logout', [TechnicalAuthController::class, 'logout']);
});

// Branch integrations
Route::group(['prefix' => 'integrations/branch'], function () {
    Route::post('/webhook', [BranchWebhookController::class, 'handle']);
});

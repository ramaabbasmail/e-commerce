<?php

use App\Http\Controllers\AddressController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Middleware\CheckPassportToken;
use App\Http\Middleware\SetLocale;

Route::middleware(SetLocale::class)->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtpEndpoint']);
    Route::post('/verifyOtp-forgetPassword', [AuthController::class, 'verifyOtpForForgetPassword']);
    Route::post('/resetPassword-SpecialCode', [AuthController::class, 'resetPasswordWithSpecialCode']);
    Route::post('/forgetPassword', [AuthController::class, 'forgetPassword']);



    Route::middleware(CheckPassportToken::class)->group(function () {

        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/profile', [AuthController::class, 'getProfile']);
        Route::delete('/address/{id}', [AddressController::class, 'deleteAddress']);

        Route::post('/update-two-step-verification', [AuthController::class, 'updateTwoStepVerification']);
        Route::post('/update-password', [AuthController::class, 'updatePassword']);

        Route::get('/active-devices', [AuthController::class, 'getActiveDevices']);
        Route::delete('/delete-session', [AuthController::class, 'deleteSession']);

        Route::post('/addresses', [AddressController::class, 'store']);
        Route::get('/addresses', [AddressController::class, 'index']);
    });
});
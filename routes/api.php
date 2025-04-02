<?php

use App\Http\Controllers\AddressController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CouponController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ImageSliderController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SectionController;
use App\Http\Middleware\CheckAdminToken;
use App\Http\Middleware\CheckPassportToken;
use App\Http\Middleware\SetLocale;

Route::middleware(SetLocale::class)->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/verify-otp', [AuthController::class, 'verifyOtpEndpoint']);
    Route::post('/verifyOtp-forgetPassword', [AuthController::class, 'verifyOtpForForgetPassword']);
    Route::post('/resetPassword-SpecialCode', [AuthController::class, 'resetPasswordWithSpecialCode']);
    Route::post('/forgetPassword', [AuthController::class, 'forgetPassword']);


    Route::get('/categories', [CategoryController::class, 'index']);

    Route::get('/products', [ProductController::class, 'index']);

    Route::get('sliders', [ImageSliderController::class, 'index']);

    Route::get('/sections', [SectionController::class, 'index']);

    Route::post('/coupons/verify', [OrderController::class, 'verifyCoupon']);

    Route::post('/payment/success', [OrderController::class, 'paymentSuccess']);

    Route::post('/notifications/test', [NotificationController::class, 'testStore']);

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

        Route::post('/products/{productId}/reviews', [ReviewController::class, 'store']);

        Route::post('favorites/toggle', [FavoriteController::class, 'toggleFavorite']);
        Route::get('favorites', [FavoriteController::class, 'getFavorites']);

        Route::post('/orders', [OrderController::class, 'store']);
        Route::get('/myorders', [OrderController::class, 'myOrders']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/mark-as-read', [NotificationController::class, 'markAsRead']);

        Route::get('/profile/summary', [AuthController::class, 'profileSummary']);
    });
});

Route::middleware(CheckAdminToken::class)->group(function () {
    Route::post('/categories', [CategoryController::class, 'store']);
    Route::post('/categories/{category}', [CategoryController::class, 'update']);
    Route::delete('/categories/{id}', [CategoryController::class, 'destroy']);

    Route::post('/products', [ProductController::class, 'store']);
    Route::post('/products/{productId}', [ProductController::class, 'update']);
    Route::delete('/products/{productId}', [ProductController::class, 'destroy']);

    Route::post('/products/{productId}/discount', [ProductController::class, 'addDiscount']);
    Route::delete('/products/{productId}/discount', [ProductController::class, 'removeDiscount']);

    Route::post('slider/store', [ImageSliderController::class, 'store']);
    Route::patch('slider/deactivate/{id}', [ImageSliderController::class, 'deactivate']);

    Route::post('/coupons', [CouponController::class, 'store']);
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::patch('/coupons/{id}/deactivate', [CouponController::class, 'deactivate']);
    Route::put('/coupons/{id}', [CouponController::class, 'update']);
    Route::delete('/coupons/{id}', [CouponController::class, 'destroy']);

    Route::get('/orders', [OrderController::class, 'index']);
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus']);

    Route::post('/sections', [SectionController::class, 'store']);
    Route::put('/sections/{id}', [SectionController::class, 'update']);
    Route::delete('/sections/{id}', [SectionController::class, 'destroy']);

    Route::get('/dashboard/summary', [AuthController::class, 'dashboardSummary']);
});
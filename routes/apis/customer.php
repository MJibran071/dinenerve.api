<?php

use App\Http\Controllers\Api\Customer\CustomerAddressController;
use App\Http\Controllers\Api\Customer\CustomerCheckoutController;
use App\Http\Controllers\Api\Customer\CustomerFeedbackController;
use App\Http\Controllers\Api\Customer\CustomerOrderController;
use App\Http\Controllers\Api\Customer\CustomerProfileController;
use App\Http\Controllers\Api\Customer\CustomerReservationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer API Routes
|--------------------------------------------------------------------------
|
| Prefix: /api/customer — role:customer only
|
*/

Route::get('profile', [CustomerProfileController::class, 'show']);
Route::patch('profile', [CustomerProfileController::class, 'update']);

Route::post('orders', [CustomerCheckoutController::class, 'store']);
Route::get('orders', [CustomerOrderController::class, 'index']);
Route::get('orders/{id}', [CustomerOrderController::class, 'show']);

Route::post('feedback', [CustomerFeedbackController::class, 'store']);

Route::get('reservations', [CustomerReservationController::class, 'index']);
Route::post('reservations', [CustomerReservationController::class, 'store']);

Route::apiResource('addresses', CustomerAddressController::class)->only(['index', 'store', 'update', 'destroy']);

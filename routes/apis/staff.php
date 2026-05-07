<?php

use App\Http\Controllers\Api\Admin\AdminOrderController;
use App\Http\Controllers\Api\Staff\StaffDeliveryController;
use App\Http\Controllers\Api\Staff\StaffKitchenController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Staff API Routes
|--------------------------------------------------------------------------
*/

// Cashier POS — create counter orders (dine_in / takeaway only)
Route::middleware(['role:cashier'])->post('orders', [AdminOrderController::class, 'store']);

// Waiter — take dine_in orders
Route::middleware(['role:waiter'])->post('orders', [AdminOrderController::class, 'store']);

// Chef — kitchen order tickets + status updates
Route::middleware(['role:chef'])->prefix('kitchen')->group(function () {
    Route::get('orders', [StaffKitchenController::class, 'orders']);
    Route::patch('orders/{id}/status', [StaffKitchenController::class, 'updateStatus']);
});

Route::prefix('delivery')->group(function () {
    Route::get('orders', [StaffDeliveryController::class, 'orders']);
    Route::patch('orders/{orderId}/driver-location', [StaffDeliveryController::class, 'updateDriverLocation']);
    Route::patch('orders/{orderId}/complete', [StaffDeliveryController::class, 'completeDelivery']);
});

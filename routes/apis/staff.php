<?php

use App\Http\Controllers\Api\Admin\AdminOrderController;
use App\Http\Controllers\Api\Staff\StaffCashierController;
use App\Http\Controllers\Api\Staff\StaffDeliveryController;
use App\Http\Controllers\Api\Staff\StaffKitchenController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Staff API Routes
|--------------------------------------------------------------------------
*/

// Cashier — list and create counter orders
Route::middleware(['role:cashier'])->group(function () {
    Route::get('orders', [StaffCashierController::class, 'orders']);
    Route::post('orders', [AdminOrderController::class, 'store']);
    Route::get('customers', [StaffCashierController::class, 'customers']);
});

// Waiter — take dine_in orders
Route::middleware(['role:waiter'])->post('orders', [AdminOrderController::class, 'store']);

// Chef — kitchen order tickets + status updates + item availability
Route::middleware(['role:chef'])->prefix('kitchen')->group(function () {
    Route::get('orders', [StaffKitchenController::class, 'orders']);
    Route::get('orders/completed', [StaffKitchenController::class, 'completedOrders']);
    Route::patch('orders/{id}/status', [StaffKitchenController::class, 'updateStatus']);
    Route::get('menu-items', [StaffKitchenController::class, 'menuItems']);
    Route::post('menu-items/{id}/toggle-availability', [StaffKitchenController::class, 'toggleItemAvailability']);
});

Route::prefix('delivery')->group(function () {
    Route::get('orders', [StaffDeliveryController::class, 'orders']);
    Route::patch('orders/{orderId}/driver-location', [StaffDeliveryController::class, 'updateDriverLocation']);
    Route::patch('orders/{orderId}/complete', [StaffDeliveryController::class, 'completeDelivery']);
});

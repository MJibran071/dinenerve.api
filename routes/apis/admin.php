<?php

use App\Http\Controllers\Api\Admin\AdminDashboardController;
use App\Http\Controllers\Api\Admin\AdminFeedbackController;
use App\Http\Controllers\Api\Admin\AdminInventoryItemController;
use App\Http\Controllers\Api\Admin\AdminOrderController;
use App\Http\Controllers\Api\Admin\AdminPurchaseOrderController;
use App\Http\Controllers\Api\Admin\AdminReservationController;
use App\Http\Controllers\Api\Admin\AdminRestaurantSettingsController;
use App\Http\Controllers\Api\Admin\AdminSupplierController;
use App\Http\Controllers\Api\MenuMediaController;
use App\Http\Controllers\Api\Admin\BranchController;
use App\Http\Controllers\Api\Admin\StaffProfileController;
use App\Http\Controllers\Api\Admin\MenuCategoryController;
use App\Http\Controllers\Api\Admin\MenuItemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Admin API Routes
|--------------------------------------------------------------------------
|
| Routes accessible only by users with 'owner' role.
| All routes here are prefixed with /api/admin and require authentication.
|
*/

Route::get('dashboard/summary', [AdminDashboardController::class, 'summary']);
Route::get('dashboard/analytics', [AdminDashboardController::class, 'analytics']);

Route::get('restaurant-settings', [AdminRestaurantSettingsController::class, 'show']);
Route::put('restaurant-settings', [AdminRestaurantSettingsController::class, 'update']);

Route::get('orders', [AdminOrderController::class, 'index']);
Route::post('orders', [AdminOrderController::class, 'store']);
Route::get('orders/{id}', [AdminOrderController::class, 'show']);
Route::patch('orders/{id}/driver-location', [AdminOrderController::class, 'updateDriverLocation']);

Route::get('reservations', [AdminReservationController::class, 'index']);

Route::get('feedback', [AdminFeedbackController::class, 'index']);

Route::post('menu/upload-media', [MenuMediaController::class, 'store']);

// Branch Management
Route::get('branches', [BranchController::class, 'index']);
Route::get('branches/{id}', [BranchController::class, 'show']);
Route::apiResource('branches', BranchController::class)->only(['store', 'update', 'destroy']);
Route::post('branches/{id}/activate', [BranchController::class, 'activate']);

// Inventory & procurement (owner)
Route::get('inventory-items', [AdminInventoryItemController::class, 'index']);
Route::post('inventory-items', [AdminInventoryItemController::class, 'store']);
Route::put('inventory-items/{id}', [AdminInventoryItemController::class, 'update']);
Route::delete('inventory-items/{id}', [AdminInventoryItemController::class, 'destroy']);
Route::post('inventory-items/{id}/adjust', [AdminInventoryItemController::class, 'adjust']);

Route::apiResource('suppliers', AdminSupplierController::class)->only(['index', 'store', 'update', 'destroy']);

Route::get('purchase-orders', [AdminPurchaseOrderController::class, 'index']);
Route::post('purchase-orders', [AdminPurchaseOrderController::class, 'store']);
Route::get('purchase-orders/{id}', [AdminPurchaseOrderController::class, 'show']);

// Staff Management (Owner has full control)
Route::get('staff', [StaffProfileController::class, 'index']);
Route::get('staff/{id}', [StaffProfileController::class, 'show']);
Route::apiResource('staff', StaffProfileController::class)->only(['store', 'update', 'destroy']);
Route::post('staff/{id}/activate', [StaffProfileController::class, 'activate']);

// Menu Management
Route::prefix('menu')->group(function () {
    // Categories
    Route::apiResource('categories', MenuCategoryController::class)->only(['store', 'update', 'destroy']);
    Route::post('categories/{id}/activate', [MenuCategoryController::class, 'activate']);
    
    // Items
    Route::apiResource('items', MenuItemController::class)->only(['store', 'update', 'destroy']);
    Route::post('items/{id}/toggle-availability', [MenuItemController::class, 'toggleAvailability']);
    Route::post('items/{itemId}/variants', [MenuItemController::class, 'addVariant']);
    Route::post('items/{itemId}/addons', [MenuItemController::class, 'addAddon']);
});

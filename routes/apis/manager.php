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
use App\Http\Controllers\Api\Manager\MenuCategoryController;
use App\Http\Controllers\Api\Manager\MenuItemController;
use App\Http\Controllers\Api\Manager\StaffProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Manager API Routes
|--------------------------------------------------------------------------
|
| Routes accessible by users with 'owner', 'manager', or 'inventory_manager' roles.
| All routes here are prefixed with /api/manager and require authentication.
|
*/

/** Operations dashboards & read-only lists (same controllers as admin; scoped to manager's branch). */
Route::get('dashboard/summary', [AdminDashboardController::class, 'summary']);
Route::get('dashboard/analytics', [AdminDashboardController::class, 'analytics']);
Route::get('orders', [AdminOrderController::class, 'index']);
Route::get('orders/{id}', [AdminOrderController::class, 'show']);
Route::post('orders', [AdminOrderController::class, 'store']);
Route::get('reservations', [AdminReservationController::class, 'index']);
Route::get('feedback', [AdminFeedbackController::class, 'index']);

// Restaurant settings (read-only — managers need tax rate for POS display)
Route::get('restaurant-settings', [AdminRestaurantSettingsController::class, 'show']);

// Inventory & procurement (manager and inventory_manager)
Route::get('inventory-items', [AdminInventoryItemController::class, 'index']);
Route::post('inventory-items', [AdminInventoryItemController::class, 'store']);
Route::put('inventory-items/{id}', [AdminInventoryItemController::class, 'update']);
Route::delete('inventory-items/{id}', [AdminInventoryItemController::class, 'destroy']);
Route::post('inventory-items/{id}/adjust', [AdminInventoryItemController::class, 'adjust']);

Route::apiResource('suppliers', AdminSupplierController::class)->only(['index', 'store', 'update', 'destroy']);

Route::get('purchase-orders', [AdminPurchaseOrderController::class, 'index']);
Route::post('purchase-orders', [AdminPurchaseOrderController::class, 'store']);
Route::get('purchase-orders/{id}', [AdminPurchaseOrderController::class, 'show']);

Route::post('menu/upload-media', [MenuMediaController::class, 'store']);

// Staff Management - Managers can create and manage staff
Route::apiResource('staff', StaffProfileController::class)->only(['store', 'update', 'destroy']);
Route::post('staff/{id}/activate', [StaffProfileController::class, 'activate']);

// Menu Management - Managers can manage menu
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

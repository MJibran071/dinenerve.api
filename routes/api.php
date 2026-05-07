<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\PublicCatalogController;
use App\Http\Controllers\Api\Shared\BranchController;
use App\Http\Controllers\Api\Shared\MenuCategoryController;
use App\Http\Controllers\Api\Shared\MenuItemController;
use App\Http\Controllers\Api\Shared\StaffProfileController;
use App\Http\Controllers\Api\Staff\StaffKitchenController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public & Shared API Routes
|--------------------------------------------------------------------------
|
| Public routes (no authentication) and shared routes accessible by
| all authenticated users regardless of role.
|
*/

// Public catalog (no auth) — storefront / menu site
Route::prefix('public')->group(function () {
    Route::get('branches/active', [PublicCatalogController::class, 'activeBranches']);
    Route::get('menu/branch/{branchId}', [PublicCatalogController::class, 'menuByBranch']);
    Route::get('menu/item/{id}', [PublicCatalogController::class, 'menuItem']);
});

// Public Authentication Routes
Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
    Route::post('reset-password', [AuthController::class, 'resetPassword']);
});

// Protected Routes - All authenticated users
Route::middleware('auth:api')->group(function () {
    
    // Auth routes
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);
        Route::patch('profile', [AuthController::class, 'updateProfile']);
    });

    // Shared resources - All authenticated users can view
    Route::get('branches/active', [BranchController::class, 'active']);
    Route::apiResource('branches', BranchController::class)->only(['index', 'show']);

    // Menu resources
    Route::prefix('menu')->group(function () {
        // Custom routes must come before apiResource to avoid {category} capturing static segments
        Route::get('categories/branch/{branchId}', [MenuCategoryController::class, 'byBranch']);
        Route::apiResource('categories', MenuCategoryController::class)->only(['index', 'show']);
        Route::apiResource('items', MenuItemController::class)->only(['index', 'show']);
    });

    // Staff resources - Only staff roles can view (owner, manager, cashier, waiter, chef, inventory_manager, delivery_rider)
    Route::middleware(['role:owner,manager,cashier,waiter,chef,inventory_manager,delivery_rider'])->group(function () {
        // Custom routes must come before apiResource to avoid {staff} capturing static segments
        Route::get('staff/branch/{branchId}', [StaffProfileController::class, 'byBranch']);
        Route::get('staff/me', [StaffProfileController::class, 'me']);
        Route::get('staff/tables', [StaffKitchenController::class, 'tables']);
        Route::apiResource('staff', StaffProfileController::class)->only(['index', 'show'])->where(['staff' => '[0-9]+']);
    });
});

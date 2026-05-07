<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Shared bootstrap — all authenticated roles
            Route::middleware(['api', 'auth:api'])
                ->prefix('api/common')
                ->group(base_path('routes/apis/common.php'));

            // Admin routes - Owner only
            Route::middleware(['api', 'auth:api', 'role:owner'])
                ->prefix('api/admin')
                ->group(base_path('routes/apis/admin.php'));

            // Manager routes - Owner, Manager, Inventory manager (stock/menu ops)
            Route::middleware(['api', 'auth:api', 'role:owner,manager,inventory_manager'])
                ->prefix('api/manager')
                ->group(base_path('routes/apis/manager.php'));

            // Staff routes - All staff roles
            Route::middleware(['api', 'auth:api', 'role:waiter,chef,cashier,inventory_manager,delivery_rider'])
                ->prefix('api/staff')
                ->group(base_path('routes/apis/staff.php'));

            // Customer routes - Customer role
            Route::middleware(['api', 'auth:api', 'role:customer'])
                ->prefix('api/customer')
                ->group(base_path('routes/apis/customer.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

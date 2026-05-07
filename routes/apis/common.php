<?php

use App\Http\Controllers\Api\Common\CommonController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Common API — all authenticated roles
|--------------------------------------------------------------------------
|
| Prefix: /api/common
|
*/

Route::get('bootstrap', [CommonController::class, 'bootstrap']);

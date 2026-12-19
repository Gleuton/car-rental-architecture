<?php

declare(strict_types=1);

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\CarController;
use App\Http\Controllers\CarModelController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\RentalLifecycleController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::group(['middleware' => 'auth:api'], static function () {
    Route::apiResource('clients', ClientController::class);
    Route::apiResource('cars', CarController::class);
    Route::apiResource('rentals', RentalController::class);
    Route::post('rentals/{rental}/pick-up', [RentalLifecycleController::class, 'pickUp']);
    Route::post('rentals/{rental}/return', [RentalLifecycleController::class, 'returnCar']);
    Route::post('rentals/{rental}/cancel', [RentalLifecycleController::class, 'cancel']);
    Route::apiResource('brands', BrandController::class);
    Route::apiResource('car-models', CarModelController::class);

    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:token-refresh');

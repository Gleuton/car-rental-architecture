<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Web\BrandModelsPageController;
use App\Http\Controllers\Web\BrandPageController;
use App\Http\Controllers\Web\CarPageController;
use App\Http\Controllers\Web\ClientPageController;
use App\Http\Controllers\Web\RentalPageController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');
Route::get('/marcas', [BrandPageController::class, 'index'])->name('web.brands.index');
Route::get('/modelos', [BrandModelsPageController::class, 'index'])->name('web.car.models.index');
Route::get('/cars', [CarPageController::class, 'index'])->name('web.car.index');
Route::get('/clientes', [ClientPageController::class, 'index'])->name('web.clients.index');
Route::get('/locacoes', [RentalPageController::class, 'index'])->name('web.rentals.index');

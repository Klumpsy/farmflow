<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandPlotController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');
    Route::post('/landplots', [LandPlotController::class, 'store'])
        ->name('landplots.store');
    Route::get('/landplots', [LandPlotController::class, 'index'])
        ->name('landplots.index');
    Route::delete('/landplots/{id}', [LandPlotController::class, 'destroy'])
        ->name('landplots.destroy');
});

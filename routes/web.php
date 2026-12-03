<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProcessController;
use App\Http\Controllers\RunController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.attempt');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('processes', ProcessController::class);
    Route::post('/processes/{process}/runs', [RunController::class, 'store'])->name('runs.store');
    Route::get('/runs/{run}', [RunController::class, 'show'])->name('runs.show');
    Route::post('/runs/{run}/what-if', [RunController::class, 'whatIf'])->name('runs.what-if');
    Route::delete('/runs/{run}', [RunController::class, 'destroy'])->name('runs.destroy');
    Route::get('/compare', CompareController::class)->name('compare');
});

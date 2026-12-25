<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/karte');

Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/karte', [ReportController::class, 'map'])->name('map');
    Route::get('/karte/daten', [ReportController::class, 'data'])->name('reports.data');

    Route::get('/meine-meldungen', [ReportController::class, 'mine'])->name('reports.mine');
    Route::post('/meldungen', [ReportController::class, 'store'])->middleware('throttle:reports')->name('reports.store');
    Route::get('/meldungen/{report}', [ReportController::class, 'show'])->name('reports.show');
    Route::get('/meldungen/{report}/foto', [ReportController::class, 'photo'])->name('reports.photo');
    Route::patch('/meldungen/{report}/status', [ReportController::class, 'updateStatus'])->name('reports.status');

    // Nur für die Leitung
    Route::middleware('can:manage')->group(function () {
        Route::get('/leitung', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/leitung/export', [DashboardController::class, 'export'])->name('dashboard.export');
        Route::get('/benutzer', [UserController::class, 'index'])->name('users.index');
        Route::patch('/benutzer/{user}', [UserController::class, 'update'])->name('users.update');
    });
});

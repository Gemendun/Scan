<?php

use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [TrackingController::class, 'loginForm'])->name('login');
    Route::post('/login', [TrackingController::class, 'login'])->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [TrackingController::class, 'logout'])->name('logout');
    Route::get('/', [TrackingController::class, 'dashboard'])->name('dashboard');
    Route::get('/cartons', [TrackingController::class, 'cartons'])->name('cartons.index');
    Route::post('/cartons', [TrackingController::class, 'storeCarton'])->name('cartons.store');
    Route::get('/tracking', [TrackingController::class, 'tracking'])->name('tracking.index');
    Route::post('/tracking', [TrackingController::class, 'storeEvent'])->name('tracking.store');
    Route::get('/inspections', [TrackingController::class, 'inspections'])->name('inspections.index');
    Route::post('/inspections', [TrackingController::class, 'storeInspection'])->name('inspections.store');
    Route::get('/shipments', [TrackingController::class, 'shipments'])->name('shipments.index');
    Route::post('/shipments', [TrackingController::class, 'storeShipment'])->name('shipments.store');
    Route::post('/shipments/{shipment}/dispatch', [TrackingController::class, 'dispatchShipment'])->name('shipments.dispatch');
});

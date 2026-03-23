<?php

use App\Http\Controllers\Api\AvailabilityController;
use App\Http\Controllers\Api\DemoSettingsController;
use App\Http\Controllers\Api\ReservationController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::post('/reservations', [ReservationController::class, 'store']);
Route::get('/demo-settings', [DemoSettingsController::class, 'show']);
Route::put('/demo-settings', [DemoSettingsController::class, 'update']);
Route::get('/availability', [AvailabilityController::class, 'slots']);
Route::get('/occupancy', [AvailabilityController::class, 'occupancy']);

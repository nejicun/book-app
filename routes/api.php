<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\BookingController;

Route::get('/services', [ServiceController::class, 'index']);
Route::get('/slots', [BookingController::class, 'getSlots']);
Route::post('/bookings', [BookingController::class, 'store']);
Route::get('/slots-full', [BookingController::class, 'getFullSlots']);
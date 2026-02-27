<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\BookingController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);

    // ✅ ADMIN ONLY
    Route::middleware('role:admin')->group(function () {
        Route::apiResource('/users', UserController::class);
        Route::apiResource('/rooms', RoomController::class);
        Route::post('/rooms/{room}/image', [RoomController::class, 'uploadImage']);
        Route::delete('/rooms/{room}/image', [RoomController::class, 'deleteImage']);
        Route::post('/users/{user}/photo', [UserController::class, 'uploadPhoto']);
        Route::delete('/users/{user}/photo', [UserController::class, 'deletePhoto']);



        Route::post('/bookings/{id}/approve', [BookingController::class, 'approve']);
        Route::post('/bookings/{id}/decline', [BookingController::class, 'decline']);

        // admin juga boleh lihat semua booking
        Route::get('/bookings', [BookingController::class, 'index']);
    });

    // ✅ USER ONLY
    Route::middleware('role:user')->group(function () {
        // user list & detail rooms
        Route::get('/user/rooms', [RoomController::class, 'index']);
        Route::get('/user/rooms/{room}', [RoomController::class, 'show']);
        Route::get('/user/rooms/{room}/availability', [RoomController::class, 'availability']);

        // user booking ruangan
        Route::post('/bookings', [BookingController::class, 'store']);

        // user lihat booking miliknya sendiri
        Route::get('/my-bookings', [BookingController::class, 'myBookings']);

        // user profile
        Route::get('/me', function (Request $request) {
            return response()->json($request->user());
        });
    });
});


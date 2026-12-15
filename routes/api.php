<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\ExpenseController;
use Illuminate\Support\Facades\Route;


Route::middleware('throttle:10,1')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('api.register');
    Route::post('/login', [AuthController::class, 'login'])->name('api.login');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user'])->name('api.user');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::apiResource('groups', GroupController::class);
    Route::apiResource('members', MemberController::class);
    Route::delete('/members', [MemberController::class,'destroy']);
    Route::post('groups/{group}/expenses', [ExpenseController::class, 'store']);
});

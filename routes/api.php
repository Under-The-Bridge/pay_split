<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\MemberController;
use App\Http\Controllers\Api\ExpenseController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', [AuthController::class, 'user']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::apiResource('groups', GroupController::class);
    Route::post('/groups/{id}/members', [MemberController::class, 'store']);
    Route::delete('/groups/{id}/members/{userId}', [MemberController::class, 'destroy']);
    Route::get('/groups/{id}/expenses', [ExpenseController::class, 'index']);
    Route::post('/groups/{id}/expenses', [ExpenseController::class, 'store']);
    Route::get('/groups/{id}/expenses/{expenseId}', [ExpenseController::class, 'show']);
    Route::put('/groups/{id}/expenses/{expenseId}', [ExpenseController::class, 'update']);
    Route::delete('/groups/{id}/expenses/{expenseId}', [ExpenseController::class, 'destroy']);
    Route::get('/groups/{id}/debts', [GroupController::class, 'debts']);
    Route::get('/groups/{id}/summary', [GroupController::class, 'summary']);
});

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\BudgetController;
use App\Http\Controllers\Api\AdminUserController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::patch('/account', [AuthController::class, 'updateAccount']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::get('/admin/users', [AdminUserController::class, 'index']);

    Route::get('/categories', [CategoryController::class, 'index']);
    
    Route::apiResource('transactions', TransactionController::class);

    Route::patch('/settings', [SettingsController::class, 'update']);

    Route::get('/budgets/{weekStart}', [BudgetController::class, 'show']);
    Route::put('/budgets/{weekStart}', [BudgetController::class, 'update']);
});

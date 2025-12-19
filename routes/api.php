<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// Không có rate limit để test thoải mái
Route::apiResource('users', UserController::class);

Route::get('users-all', [UserController::class, 'indexAll']);
Route::get('users-count', [UserController::class, 'count']);

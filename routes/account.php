<?php

use App\Http\Controllers\Account\ForgotController;
use App\Http\Controllers\Account\LoginController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Account\RegisterController;
use Illuminate\Support\Facades\Route;

/* الحساب: دخول / تسجيل / نسيان كلمة المرور / خروج / حسابي */
Route::get('login', [LoginController::class, 'show']);
Route::post('login', [LoginController::class, 'submit']);
Route::match(['get', 'post'], 'logout', [LoginController::class, 'logout']);

Route::get('register', [RegisterController::class, 'show']);
Route::post('register', [RegisterController::class, 'submit']);

Route::match(['get', 'post'], 'forgot', [ForgotController::class, 'handle']);

Route::get('profile', [ProfileController::class, 'show'])->middleware('login');
Route::post('profile', [ProfileController::class, 'update'])->middleware('login');

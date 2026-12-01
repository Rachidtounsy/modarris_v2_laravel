<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\OnlineController;
use App\Http\Controllers\Admin\ResourceSpecialtyController;
use App\Http\Controllers\Admin\SpecCheckController;
use App\Http\Controllers\Admin\SpecialtyController;
use App\Http\Controllers\Admin\TrackingController;
use App\Http\Controllers\Admin\TrialController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserProgressController;
use Illuminate\Support\Facades\Route;

/* الإدارة: الإحصائيات والمستخدمون والعمليات (مجال C) */
Route::middleware(['login', 'admin'])->prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index']);
    Route::post('/', [DashboardController::class, 'password']);

    Route::get('users', [UserController::class, 'index']);
    Route::post('users', [UserController::class, 'act']);

    Route::get('online', [OnlineController::class, 'index']);

    Route::get('trial', [TrialController::class, 'index']);
    Route::post('trial', [TrialController::class, 'act']);

    Route::get('offer', [OfferController::class, 'index']);
    Route::post('offer', [OfferController::class, 'act']);

    Route::get('tracking', [TrackingController::class, 'index']);
    Route::post('tracking', [TrackingController::class, 'save']);

    Route::get('specialties', [SpecialtyController::class, 'index']);
    Route::post('specialties', [SpecialtyController::class, 'act']);

    Route::get('resources-specialty', [ResourceSpecialtyController::class, 'index']);
    Route::post('resources-specialty', [ResourceSpecialtyController::class, 'act']);

    Route::get('spec-check', [SpecCheckController::class, 'index']);
    Route::get('user-progress', [UserProgressController::class, 'index']);
});

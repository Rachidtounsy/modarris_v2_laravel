<?php

use App\Http\Controllers\Dashboard\DashboardController;
use App\Http\Controllers\Dashboard\ExamDatesController;
use Illuminate\Support\Facades\Route;

/* لوحة المستخدم + العد التنازلي للمباريات (مجال F) */
Route::get('dashboard', [DashboardController::class, 'index'])->middleware('login')->name('dashboard');

Route::middleware(['login', 'admin'])->prefix('admin')->group(function () {
    Route::get('exam-dates', [ExamDatesController::class, 'index']);
    Route::post('exam-dates', [ExamDatesController::class, 'act']);
});

<?php

use App\Http\Controllers\Admin\OffersReportController;
use Illuminate\Support\Facades\Route;

/* الإدارة — تحليل العروض المحدودة */
Route::middleware(['login', 'admin'])->prefix('admin')->group(function () {
    Route::get('offers-report', [OffersReportController::class, 'index']);
    Route::get('offers-report/{id}', [OffersReportController::class, 'show'])->whereNumber('id');
    Route::get('offers-report/{id}/export', [OffersReportController::class, 'export'])->whereNumber('id');
});

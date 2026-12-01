<?php

use App\Http\Controllers\Partner\PartnerController;
use Illuminate\Support\Facades\Route;

/* بوابة الشركاء / المؤثرين */
Route::get('partner/login', [PartnerController::class, 'loginForm']);
Route::post('partner/login', [PartnerController::class, 'login']);
Route::match(['get', 'post'], 'partner/logout', [PartnerController::class, 'logout']);
Route::middleware('partner')->group(function () {
    Route::get('partner', [PartnerController::class, 'dashboard']);
    Route::post('partner/password', [PartnerController::class, 'password']);
});

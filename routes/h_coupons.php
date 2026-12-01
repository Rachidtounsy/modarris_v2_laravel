<?php

use App\Http\Controllers\Admin\CouponsController;
use Illuminate\Support\Facades\Route;

/* الإدارة — كوبونات التخفيض العامة (حملات المنصة) */
Route::middleware(['login', 'admin'])->prefix('admin')->group(function () {
    Route::get('coupons', [CouponsController::class, 'index']);
    Route::get('coupons/export', [CouponsController::class, 'exportAll']);
    Route::post('coupons', [CouponsController::class, 'store']);
    Route::get('coupons/{id}/export', [CouponsController::class, 'export'])->whereNumber('id');
    Route::get('coupons/{id}', [CouponsController::class, 'show'])->whereNumber('id');
    Route::post('coupons/{id}', [CouponsController::class, 'update'])->whereNumber('id');
});

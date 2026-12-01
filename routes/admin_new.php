<?php

use App\Http\Controllers\Admin\Partners\PartnersController;
use App\Http\Controllers\Admin\Settings\SettingsController;
use Illuminate\Support\Facades\Route;

/* الإدارة — الإعدادات والشركاء (ميزات جديدة) */
Route::middleware(['login', 'admin'])->prefix('admin')->group(function () {
    Route::get('settings', [SettingsController::class, 'index']);
    Route::post('settings', [SettingsController::class, 'save']);

    Route::get('partners', [PartnersController::class, 'index']);
    Route::post('partners', [PartnersController::class, 'store']);
    Route::get('partners/{id}/export', [PartnersController::class, 'export'])->whereNumber('id');
    Route::get('partners/{id}', [PartnersController::class, 'show'])->whereNumber('id');
    Route::post('partners/{id}', [PartnersController::class, 'update'])->whereNumber('id');
});

<?php

use App\Http\Controllers\Content\LibraryController;
use Illuminate\Support\Facades\Route;

/* المكتبة + ملفات المكتبة + ملفات الأقسام المحمية (كانت download.php) */
Route::get('library', [LibraryController::class, 'index']);
Route::get('library/{id}', [LibraryController::class, 'view'])->whereNumber('id');
Route::get('library/{id}/file', [LibraryController::class, 'file'])->whereNumber('id');
Route::get('download/{id}', [LibraryController::class, 'sectionFile'])->whereNumber('id');          // ?dl=1 للتحميل
Route::get('download/{id}/view', [LibraryController::class, 'sectionView'])->whereNumber('id');     // عارض ملف قسم (كان libview.php?t=s)

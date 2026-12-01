<?php

use App\Http\Controllers\Content\ArticleController;
use Illuminate\Support\Facades\Route;

Route::get('articles', [ArticleController::class, 'index']);
Route::get('article/{slug}', [ArticleController::class, 'show'])->where('slug', '[0-9]+(-[^/]*)?');
// مرفقات المقالات (صور وملفات عامة) من مجلد الرفع العام
Route::get('uploads/{file}', [ArticleController::class, 'upload'])->where('file', '[^/\\\\]+');

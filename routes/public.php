<?php

use App\Http\Controllers\Site\AppController;
use App\Http\Controllers\Site\HomeController;
use App\Http\Controllers\Site\PageController;
use App\Http\Controllers\Site\PwaController;
use App\Http\Controllers\Site\SitemapController;
use Illuminate\Support\Facades\Route;

/* الصفحات العامة + ملفات SEO/PWA */
Route::get('/', [HomeController::class, 'index'])->name('site.home');
Route::get('about', [PageController::class, 'about'])->name('site.about');
Route::get('app', [AppController::class, 'show'])->name('site.app');
Route::get('app/download', [AppController::class, 'download'])->name('site.app.download');
Route::get('.well-known/assetlinks.json', [AppController::class, 'assetLinks'])->name('site.assetlinks');
Route::get('privacy', [PageController::class, 'privacy'])->name('site.privacy');
Route::get('terms', [PageController::class, 'terms'])->name('site.terms');
Route::get('offline', [PageController::class, 'offline'])->name('site.offline');
Route::get('sw.js', [PwaController::class, 'sw'])->name('site.sw');
Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('site.manifest');
Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('site.sitemap');

<?php

use App\Http\Controllers\Admin\Content\ArticlesController;
use App\Http\Controllers\Admin\Content\CategoriesController;
use App\Http\Controllers\Admin\Content\DownloadsController;
use App\Http\Controllers\Admin\Content\FreeTestController;
use App\Http\Controllers\Admin\Content\ImportController;
use App\Http\Controllers\Admin\Content\LibraryController;
use App\Http\Controllers\Admin\Content\QuestionsController;
use App\Http\Controllers\Admin\Content\ReportsController;
use App\Http\Controllers\Admin\Content\SectionDocsController;
use App\Http\Controllers\Admin\Content\SectionsController;
use Illuminate\Support\Facades\Route;

/* الإدارة — المحتوى: الأقسام، الأسئلة، الاستيراد، المكتبة، المقالات، التصنيفات، السجلات */
Route::middleware(['login', 'admin'])->prefix('admin')->group(function () {
    Route::get('sections', [SectionsController::class, 'index']);
    Route::post('sections', [SectionsController::class, 'save']);

    Route::get('questions', [QuestionsController::class, 'index']);
    Route::post('questions', [QuestionsController::class, 'save']);

    Route::get('import', [ImportController::class, 'index']);
    Route::post('import', [ImportController::class, 'handle']);
    Route::get('import-xlsx', [ImportController::class, 'xlsx']);
    Route::post('import-xlsx', [ImportController::class, 'xlsxHandle']);

    Route::get('section-docs', [SectionDocsController::class, 'index']);
    Route::post('section-docs', [SectionDocsController::class, 'save']);

    Route::get('library', [LibraryController::class, 'index']);
    Route::post('library', [LibraryController::class, 'save']);
    Route::get('library-bulk', [LibraryController::class, 'bulk']);
    Route::post('library-bulk', [LibraryController::class, 'bulkSave']);

    Route::get('articles', [ArticlesController::class, 'index']);
    Route::post('articles', [ArticlesController::class, 'save']);

    Route::get('categories', [CategoriesController::class, 'index']);
    Route::post('categories', [CategoriesController::class, 'save']);

    Route::get('downloads', [DownloadsController::class, 'index']);

    Route::get('free-test', [FreeTestController::class, 'index']);
    Route::post('free-test', [FreeTestController::class, 'act']);

    Route::get('reports', [ReportsController::class, 'index']);
    Route::post('reports', [ReportsController::class, 'update']);
});

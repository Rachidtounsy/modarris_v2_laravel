<?php

use App\Http\Controllers\Quiz\OpenExamsController;
use Illuminate\Support\Facades\Route;

/* امتحانات مفتوحة للجميع (المجال G) */
Route::get('open-exams', [OpenExamsController::class, 'index'])->name('quiz.open');
Route::get('open-exams/go/{id}', [OpenExamsController::class, 'go'])->whereNumber('id')->name('quiz.open.go');

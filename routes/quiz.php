<?php

use App\Http\Controllers\Quiz\DailyController;
use App\Http\Controllers\Quiz\ExamsController;
use App\Http\Controllers\Quiz\FreeTestController;
use App\Http\Controllers\Quiz\GenerateController;
use App\Http\Controllers\Quiz\PrepController;
use App\Http\Controllers\Quiz\QuizAccess;
use App\Http\Controllers\Quiz\QuizController;
use App\Http\Controllers\Quiz\ReportController;
use App\Http\Controllers\Quiz\ResultsController;
use App\Http\Controllers\Quiz\SectionController;
use App\Http\Controllers\Quiz\WeakController;
use Illuminate\Support\Facades\Route;

/* قسم الاستعداد والاختبارات. gate = حساب مفعّل أو فترة تجريبية/عرض؛ سؤال اليوم والاختبار المجاني والامتحانات (اللائحة) مفتوحة */
Route::middleware('gate')->group(function () {
    Route::get('prep', [PrepController::class, 'index'])->name('quiz.prep');
    Route::get('section/{id}', [SectionController::class, 'show'])->whereNumber('id')->name('quiz.section');
    Route::get('results', [ResultsController::class, 'index'])->name('quiz.results');
    Route::get('weak', [WeakController::class, 'index'])->name('quiz.weak');
    Route::get('generate', [GenerateController::class, 'index'])->name('quiz.generate');
});

// الاختبار: الاختبار المجاني يكفيه تسجيل الدخول، وغيره يمر عبر gate (انظر QuizAccess)
Route::middleware(QuizAccess::class)->group(function () {
    Route::get('quiz', [QuizController::class, 'show'])->name('quiz.show');
    Route::post('quiz', [QuizController::class, 'submit'])->name('quiz.submit');
});

Route::get('daily', [DailyController::class, 'show'])->name('quiz.daily');
Route::post('daily', [DailyController::class, 'answer'])->name('quiz.daily.answer');
Route::get('free-test', [FreeTestController::class, 'show'])->name('quiz.free');
Route::get('exams', [ExamsController::class, 'index'])->name('quiz.exams');
Route::post('report', [ReportController::class, 'store'])->middleware('throttle:30,1')->name('quiz.report');

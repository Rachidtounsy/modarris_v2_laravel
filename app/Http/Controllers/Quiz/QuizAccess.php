<?php

namespace App\Http\Controllers\Quiz;

use App\Http\Middleware\Gate;
use App\Http\Middleware\RequireLogin;
use App\Services\Quiz\QuizService;
use Closure;
use Illuminate\Http\Request;

/**
 * حارس صفحة الاختبار: الاختبار المجاني يكفي فيه حساب غير معطّل، وما عداه يمر عبر حارس الاستعداد (gate).
 * في POST يُحدَّد النوع من الاختبار المخزّن في الجلسة (لا من الرابط).
 */
class QuizAccess
{
    public function handle(Request $request, Closure $next)
    {
        QuizService::defineLegacyConstants();
        if ($this->isFree($request)) {
            if (($u = auth_user()) && $u['status'] === 'disabled') { flash('هذا الحساب معطّل، تواصل مع الإدارة.', 'err'); return redirect(url('free-test')); }
            return app(RequireLogin::class)->handle($request, $next);
        }
        if ($this->isOpen($request)) {   // امتحان مفتوح للجميع: يكفي حساب مسجّل غير معطّل
            if (($u = auth_user()) && $u['status'] === 'disabled') { flash('هذا الحساب معطّل، تواصل مع الإدارة.', 'err'); return redirect(url('open-exams')); }
            return app(RequireLogin::class)->handle($request, $next);
        }
        return app(Gate::class)->handle($request, $next);
    }

    /** امتحان رسمي في قسم open_access=1 (GET من الرابط، وPOST من الاختبار المخزّن في الجلسة) */
    private function isOpen(Request $request): bool
    {
        if ($request->isMethod('post')) {
            $p = QuizService::pending((string)$request->input('t'));
            return $p && ($p['mode'] ?? '') === 'official' && \App\Services\Quiz\OpenExams::is((int)($p['sid'] ?? 0));
        }
        return $request->query('mode') === 'official' && \App\Services\Quiz\OpenExams::is((int)$request->query('id', 0));
    }

    private function isFree(Request $request): bool
    {
        if ($request->isMethod('post')) return (QuizService::pending((string)$request->input('t'))['mode'] ?? '') === 'free';
        return $request->query('mode') === 'free';
    }
}

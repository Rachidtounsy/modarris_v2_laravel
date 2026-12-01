<?php

namespace App\Services\Quiz;

/** الامتحانات المفتوحة للجميع: أقسام لها exam_minutes و open_access=1 */
class OpenExams
{
    public static function is(int $sid): bool
    {
        $s = sections_map()[$sid] ?? null;
        return $s && !empty($s['exam_minutes']) && !empty($s['open_access']);
    }

    /** الامتحانات المفتوحة المرئية للمستخدم الحالي (تحترم التخصص) */
    public static function all(): array
    {
        return array_filter(official_exams(), fn($s) => !empty($s['open_access']));
    }
}

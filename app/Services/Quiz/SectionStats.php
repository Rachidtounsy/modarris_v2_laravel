<?php

namespace App\Services\Quiz;

use App\Support\Ctx;

/**
 * إحصاءات أقسام الأسئلة في مرور واحد (عدد الأسئلة والملفات والأقسام الفرعية لكل قسم وفروعه)
 * بدل استدعاء q_count()/docs_count()/children() لكل بطاقة. النتائج مطابقة لتلك الدوال (تراعي رؤية التخصص).
 */
class SectionStats
{
    /** @var array<int,int[]> القسم → أبناؤه المرئيون */
    private array $kids = [];
    /** @var array<int,int> أسئلة القسم نفسه */
    private array $ownQ = [];
    /** @var array<int,int> ملفات القسم نفسه (المرئية فقط) */
    private array $ownD = [];
    /** @var array<int,array{0:int,1:int}> */
    private array $memo = [];

    public static function get(): self
    {
        return Ctx::$cache['section_stats'] ??= new self();
    }

    private function __construct()
    {
        foreach (sections_map() as $id => $s) {
            if (section_visible($id)) $this->kids[(int)$s['parent_id']][] = (int)$id;
        }
        $this->ownQ = array_map('intval', q('SELECT section_id, COUNT(*) FROM questions GROUP BY section_id')->fetchAll(\PDO::FETCH_KEY_PAIR));
        foreach (qa('SELECT id, section_id FROM section_docs') as $r) {
            if (sdoc_visible($r)) $this->ownD[(int)$r['section_id']] = ($this->ownD[(int)$r['section_id']] ?? 0) + 1;
        }
    }

    /** @return array{0:int,1:int} [أسئلة القسم وفروعه، ملفاته وفروعه] */
    private function sum(int $id): array
    {
        if (isset($this->memo[$id])) return $this->memo[$id];
        if (!section_visible($id)) return $this->memo[$id] = [0, 0];
        $q = $this->ownQ[$id] ?? 0; $d = $this->ownD[$id] ?? 0;
        foreach ($this->kids[$id] ?? [] as $k) { [$kq, $kd] = $this->sum($k); $q += $kq; $d += $kd; }
        return $this->memo[$id] = [$q, $d];
    }

    public function questions(int $id): int { return $this->sum($id)[0]; }
    public function docs(int $id): int { return $this->sum($id)[1]; }
    public function childCount(int $id): int { return count($this->kids[$id] ?? []); }
}

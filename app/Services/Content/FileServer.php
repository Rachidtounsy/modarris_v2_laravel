<?php

namespace App\Services\Content;

use App\Http\Middleware\Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** خدمة الملفات الخاصة: التحقق من الحارس، البحث عن الملف، وبثّه (مع دعم Range لعارض PDF). */
class FileServer
{
    private const TYPES = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'doc' => 'application/msword', 'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];

    /** يطبّق حارس قسم الاستعداد (inc/gate.php القديم): يرجع Response عند المنع أو null عند السماح */
    public static function gate(Request $r): ?Response
    {
        $res = (new Gate())->handle($r, fn() => null);
        return $res instanceof Response ? $res : null;
    }

    public static function text(string $msg, int $code): Response
    {
        return response($msg, $code, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** مسار ملف خاص بأمان (basename فقط) */
    public static function privatePath(string $file): string
    {
        return private_dir() . basename($file);
    }

    /** يبثّ الملف: inline أو attachment (?dl)، مع Range عند العرض فقط */
    public static function stream(Request $r, string $path, string $title): Response
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $name = preg_replace('/[\\\\\/:*?"<>|]+/u', '-', $title) . '.' . $ext;
        $dl = $r->has('dl');
        $size = filesize($path); $start = 0; $end = $size - 1; $code = 200;
        $h = [
            'Content-Type' => self::TYPES[$ext] ?? 'application/octet-stream',
            // اسم لاتيني بديل لأن بعض المتصفحات/الوسطاء لا تفهم filename* وحده فتحمّل الملف بدل عرضه
            'Content-Disposition' => ($dl ? 'attachment' : 'inline') . '; filename="document.' . $ext . '"; filename*=UTF-8\'\'' . rawurlencode($name),
            'Cache-Control' => 'private, max-age=0, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
            'Accept-Ranges' => 'bytes',
        ];
        $range = (string)$r->header('Range', '');
        if (!$dl && $range !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') $start = max(0, $size - (int)$m[2]);
            else { $start = (int)$m[1]; if ($m[2] !== '') $end = min($end, (int)$m[2]); }
            if ($start > $end || $start >= $size) return response('', 416, ['Content-Range' => 'bytes */' . $size]);
            $code = 206;
            $h['Content-Range'] = "bytes $start-$end/$size";
        }
        $h['Content-Length'] = $end - $start + 1;
        return response()->stream(function () use ($path, $start, $end) {
            $fh = fopen($path, 'rb'); fseek($fh, $start); $left = $end - $start + 1;
            while ($left > 0 && !feof($fh)) {
                $buf = fread($fh, min(131072, $left)); if ($buf === false) break;
                echo $buf; $left -= strlen($buf); flush();
            }
            fclose($fh);
        }, $code, $h);
    }
}

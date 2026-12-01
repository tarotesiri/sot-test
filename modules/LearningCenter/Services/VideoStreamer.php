<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : VideoStreamer.php
 * Description  : Signs stream tokens and streams video files with HTTP range
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Services;

use App\Core\Env;

final class VideoStreamer
{
    public function __construct(private readonly string $appKey) {}

    /** สร้าง signed token (HMAC) */
    public function makeToken(int $userId, int $batchId, string $lessonUid, int $ttlSec = 3600): string
    {
        $exp = time() + $ttlSec;
        $payload = "{$userId}|{$batchId}|{$lessonUid}|{$exp}";
        $sig = hash_hmac('sha256', $payload, $this->appKey);
        return $sig . '.' . $exp;
    }

    /** ตรวจ token + คืน userId/batch/lesson */
    public function verifyToken(string $token, int $batchId, string $lessonUid): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2) return null;
        [$sig, $exp] = $parts;
        if ((int) $exp < time()) return null;

        // payload ต้องสร้างซ้ำจากผู้ใช้ปัจจุบัน (ต้อง login)
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) return null;

        $payload = "{$userId}|{$batchId}|{$lessonUid}|{$exp}";
        $expect  = hash_hmac('sha256', $payload, $this->appKey);
        if (!hash_equals($expect, $sig)) return null;

        return ['user_id' => $userId, 'batch_id' => $batchId, 'lesson_uid' => $lessonUid];
    }

    /** stream MP4 with HTTP Range */
    public function stream(string $filePath, string $mime = 'video/mp4'): void
    {
        if (!is_file($filePath)) {
            http_response_code(404);
            exit;
        }

        $size = filesize($filePath);
        $start = 0;
        $end = $size - 1;
        $length = $size;

        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
            $start = $m[1] === '' ? 0 : (int) $m[1];
            $end   = $m[2] === '' ? $size - 1 : min((int) $m[2], $size - 1);
            if ($start > $end || $start >= $size) {
                header('Content-Range: bytes */' . $size);
                http_response_code(416);
                exit;
            }
            $length = $end - $start + 1;
            http_response_code(206);
            header("Content-Range: bytes {$start}-{$end}/{$size}");
        } else {
            http_response_code(200);
        }

        header('Content-Type: ' . $mime);
        header('Accept-Ranges: bytes');
        header('Content-Length: ' . $length);
        header('Cache-Control: private, max-age=0, no-store');
        header('X-Content-Type-Options: nosniff');

        $fp = fopen($filePath, 'rb');
        fseek($fp, $start);
        $remaining = $length;
        while ($remaining > 0 && !feof($fp)) {
            $chunk = fread($fp, min(8192, $remaining));
            echo $chunk;
            $remaining -= strlen($chunk);
            flush();
        }
        fclose($fp);
        exit;
    }
}
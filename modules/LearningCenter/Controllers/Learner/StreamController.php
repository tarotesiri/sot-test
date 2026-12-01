<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : StreamController.php
 * Description  : Streams protected video and PDF lesson files for learners
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;
use App\Core\Env;
use Modules\LearningCenter\Models\AccessLogModel; // ★ แก้ไขเป็น Models แล้ว
use Modules\LearningCenter\Services\EnrollmentGate;
use Modules\LearningCenter\Services\TopicsParser;
use Modules\LearningCenter\Services\VideoStreamer;

final class StreamController extends Controller
{
    public function video(string $batchId, string $uid): never
    {
        $this->guardAndStream((int) $batchId, $uid, 'video', 'view_video');
    }

    public function pdf(string $batchId, string $uid): never
    {
        $this->guardAndStream((int) $batchId, $uid, 'pdf', 'download_pdf');
    }

    private function guardAndStream(int $batchId, string $uid, string $kind, string $action): never
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) { http_response_code(403); exit('Please login'); }

        $gate = (new EnrollmentGate($this->db(), $this->app->settings()))->check($userId, $batchId);
        if (!$gate['can_play']) { http_response_code(403); exit('Access Denied'); }

        $appKey = (string) Env::get('APP_KEY', 'sot-lms-default-key');
        $streamer = new VideoStreamer($appKey);
        $token = (string) ($this->request()->input('t') ?? '');
        
        if (!$streamer->verifyToken($token, $batchId, $uid)) {
            http_response_code(403); exit('Invalid Token');
        }

        $batch = $this->db()->fetch('SELECT topics_json FROM {prefix}course_batches WHERE id = ? LIMIT 1', [$batchId]);
        if (!$batch) { http_response_code(404); exit('Batch not found'); }

        $topics = TopicsParser::parse($batch['topics_json']);
        $lesson = TopicsParser::findLesson($topics, $uid);
        
        if (!$lesson || ($lesson['mapped_type'] ?? '') !== $kind) {
            http_response_code(404); exit('Lesson not found');
        }

        $cfg = $lesson['_config'] ?? [];
        $relPath = (string) ($cfg['file_path'] ?? '');
        
        if ($relPath === '') { http_response_code(404); exit('File path not found'); }

        $basePath = BASE_PATH . '/public/uploads/'; 
        $fullPath = $basePath . str_replace('\\', '/', $relPath);

        if (!is_file($fullPath)) {
            http_response_code(404); exit('File not found at: ' . $fullPath);
        }

        (new AccessLogModel($this->db()))->log($userId, $batchId, $uid, $action,
            $this->request()->ip(), (string) $this->request()->header('User-Agent'));

        if ($kind === 'video') {
            $streamer->stream($fullPath, 'video/mp4');
        } else {
            // PDF — stream แบบ inline (แสดงใน Browser)
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($fullPath) . '"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }
    }
}
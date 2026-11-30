<?php
declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;
use App\Core\Env;
use Modules\LearningCenter\Services\EnrollmentGate;
use Modules\LearningCenter\Services\ProgressCalculator;
use Modules\LearningCenter\Services\TopicsParser;
use Modules\LearningCenter\Services\VideoStreamer;

final class PlayerController extends Controller
{
    public function show(string $batchId): string
    {
        $batchId = (int) $batchId;
        $userId  = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            if (function_exists('redirect')) { redirect(url('auth/login')); exit; }
            header('Location: ' . url('auth/login')); exit;
        }

        $gate = (new EnrollmentGate($this->db(), $this->app->settings()))->check($userId, $batchId);

        $batch = $this->db()->fetch(
            'SELECT b.*, c.title AS course_title, c.type AS course_type
             FROM {prefix}course_batches b
             JOIN {prefix}courses c ON c.id = b.course_id
             WHERE b.id = ? LIMIT 1',
            [$batchId]
        );

        if (!$batch) { http_response_code(404); exit('Batch not found'); }

        $topics = TopicsParser::parse($batch['topics_json']);
        if (empty($topics)) {
            return $this->view('LearningCenter::learner/expired', [
                'title'  => 'ยังไม่มีเนื้อหา',
                'batch'  => $batch,
                'reason' => 'no_content',
            ]);
        }

        $progressCalc = new ProgressCalculator($this->db());
        $progressMap  = $progressCalc->forBatch($userId, $batchId);

        // ★ 1. ตรวจสอบว่าเรียนจบทุกบทหรือยัง (รวมถึง Quiz)
        $totalLessons = 0;
        $completedLessons = 0;
        $firstIncompleteUid = '';

        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $lesson) {
                // นับทุกอย่างเป็นบทเรียนที่ต้องทำ
                $totalLessons++;
                
                // ถ้ามีการบันทึก progress ว่า completed ถือว่าผ่าน
                if (($progressMap[$lesson['uid']]['status'] ?? '') === 'completed') {
                    $completedLessons++;
                } elseif ($firstIncompleteUid === '') {
                    // ชี้ไปที่บทแรกที่ยังไม่จบ (รวมถึง Quiz)
                    $firstIncompleteUid = $lesson['uid']; 
                }
            }
        }
        
        $allLessonsDone = ($totalLessons > 0 && $completedLessons >= $totalLessons);

        // 2. สร้าง Steps พื้นฐาน
        $steps = [];
        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $lesson) {
                $btnLabel = 'บทถัดไป';
                if ($lesson['mapped_type'] === 'quiz') $btnLabel = 'ไปทำแบบทดสอบ';
                
                $steps[] = [
                    'type' => $lesson['mapped_type'], 
                    'uid' => $lesson['uid'], 
                    'title' => $lesson['title'],
                    'url' => $lesson['mapped_type'] === 'quiz' ? url('learn/exam/' . $batchId . '/' . $lesson['uid']) : url('learn/' . $batchId) . '?lesson=' . $lesson['uid'],
                    'btn_label' => $btnLabel
                ];
            }
        }

        // 3. ตรวจสอบ "แบบประเมินผล" (Evaluation)
        $evaluationStep = null;
        if (!empty($batch['evaluation_id'])) {
            $eval = $this->db()->fetch(
                'SELECT id FROM {prefix}evaluations WHERE id = ? AND is_active = 1 LIMIT 1', 
                [$batch['evaluation_id']]
            );
            if ($eval) {
                $evaluationStep = [
                    'type' => 'evaluation', 
                    'uid' => 'evaluation_' . $eval['id'], 
                    'title' => 'แบบประเมินผล',
                    'url' => url('learn/evaluation/' . $eval['id']) . '?batch_id=' . $batchId, 
                    'btn_label' => 'ไปทำแบบประเมิน',
                    'is_locked' => !$allLessonsDone // ★ ล็อกถ้าเรียนไม่ครบทุกบท
                ];
                $steps[] = $evaluationStep;
            }
        }
        
        // 4. ตรวจสอบ "ใบเซอร์" (Certificate)
        $certificateStep = null;
        if (!empty($batch['cert_template'])) {
            $certPath = BASE_PATH . '/public/uploads/' . str_replace('\\', '/', $batch['cert_template']);
            if (is_file($certPath)) {
                $certificateStep = [
                    'type' => 'certificate', 
                    'uid' => 'certificate_' . $batch['id'], 
                    'title' => 'พิมพ์ใบเซอร์',
                    'url' => url('certificate/' . $batch['id']),
                    'btn_label' => 'พิมพ์ใบเซอร์',
                    'is_locked' => !$allLessonsDone // ★ ล็อกถ้าเรียนไม่ครบทุกบท
                ];
                $steps[] = $certificateStep;
            }
        }

        // 5. หา Index ปัจจุบัน
        $currentUid = (string) ($this->request()->input('lesson') ?? '');
        if ($currentUid === '') {
            $currentUid = $steps[0]['uid'] ?? '';
        }
        
        // ★ 6. ป้องกันการกดข้ามขั้นตอน (Backend Guard)
        $isTryingToSkip = false;
        foreach ($steps as $step) {
            if ($step['uid'] === $currentUid && isset($step['is_locked']) && $step['is_locked']) {
                $isTryingToSkip = true;
                break;
            }
        }
        
        if ($isTryingToSkip && $firstIncompleteUid !== '') {
            // ถ้าพยายามเข้าหน้าที่ล็อก ให้ Redirect กลับไปบทที่ยังไม่จบ (เช่น กลับไปทำ Quiz)
            if (function_exists('redirect')) { 
                \App\Core\Session::flash('error', '⚠️ กรุณาทำขั้นตอนก่อนหน้าให้เสร็จก่อนนะคะ');
                redirect(url('learn/' . $batchId) . '?lesson=' . $firstIncompleteUid); exit; 
            }
            header('Location: ' . url('learn/' . $batchId) . '?lesson=' . $firstIncompleteUid); exit;
        }

        $currentIndex = -1;
        foreach ($steps as $idx => $step) {
            if ($step['uid'] === $currentUid) {
                $currentIndex = $idx;
                break;
            }
        }

        $current = null;
        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $lesson) {
                if ($lesson['uid'] === $currentUid) {
                    $current = $lesson;
                    break 2;
                }
            }
        }

        if (!$current && $currentIndex >= 0) {
            $current = [
                'uid' => $steps[$currentIndex]['uid'],
                'title' => $steps[$currentIndex]['title'],
                'mapped_type' => $steps[$currentIndex]['type']
            ];
        }

        if (!$current) { http_response_code(404); exit('Lesson not found'); }
        
        $prevStep = $currentIndex > 0 ? $steps[$currentIndex - 1] : null;
        $nextStep = ($currentIndex >= 0 && $currentIndex < count($steps) - 1) ? $steps[$currentIndex + 1] : null;

        $token = null;
        $appKey = (string) Env::get('APP_KEY', 'sot-lms-default-key');
        if ($gate['can_play'] && in_array($current['mapped_type'] ?? '', ['video','pdf'], true)) {
            $token = (new VideoStreamer($appKey))->makeToken($userId, $batchId, $currentUid, 3600);
        }

        $minWatchPct = (int) ($current['_config']['min_watch_pct'] ?? 100);

        return $this->view('LearningCenter::learner/player', [
            'title'           => $batch['course_title'],
            'batch'           => $batch,
            'topics'          => $topics,
            'current'         => $current,
            'currentUid'      => $currentUid,
            'prevStep'        => $prevStep,
            'nextStep'        => $nextStep,
            'evaluationStep'  => $evaluationStep,
            'certificateStep' => $certificateStep,
            'allLessonsDone'  => $allLessonsDone, // ★ ส่งสถานะการเรียนจบไปที่ View
            'gate'            => $gate,
            'progressMap'     => $progressMap,
            'overall'         => $progressCalc->overall($progressMap, $topics),
            'token'           => $token,
            'minWatchPct'     => $minWatchPct
        ]);
    }
}
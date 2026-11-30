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
            'SELECT b.*, c.title AS course_title, c.type AS course_type, c.description AS course_description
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

        $counts = TopicsParser::countLessons($topics);
        $nonQuizCount = (int)($counts['video'] ?? 0) + (int)($counts['pdf'] ?? 0) + (int)($counts['text'] ?? 0);
        $quizCount    = (int)($counts['quiz'] ?? 0);

        // เงื่อนไข Zoom Live / ไม่มีบทเรียน มีแต่แบบทดสอบ -> เด้งไปหน้า Exam ทันที
        if ($nonQuizCount === 0 && $quizCount > 0) {
            $firstQuizUid = '';
            foreach ($topics as $topic) {
                foreach ($topic['lessons'] ?? [] as $lesson) {
                    if (($lesson['mapped_type'] ?? '') === 'quiz' && !empty($lesson['uid'])) {
                        $firstQuizUid = (string)$lesson['uid'];
                        break 2;
                    }
                }
            }
            if ($firstQuizUid !== '') {
                $examUrl = url('learn/exam/' . $batchId . '/' . $firstQuizUid);
                if (function_exists('redirect')) { redirect($examUrl); exit; }
                header('Location: ' . $examUrl); exit;
            }
        }

        $progressCalc = new ProgressCalculator($this->db());
        $progressMap  = $progressCalc->forBatch($userId, $batchId);

        // 1. ตรวจสอบว่าเรียนจบทุกบทหรือยัง (รวมถึง Quiz) และตรวจว่ามีการเรียนไปบ้างแล้วหรือยัง
        $totalLessons = 0;
        $completedLessons = 0;
        $anyProgressFound = false;
        $firstIncompleteUid = '';

        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $lesson) {
                $uid = (string)($lesson['uid'] ?? '');
                $totalLessons++;
                $pRow = $progressMap[$uid] ?? null;
                if ($pRow !== null) {
                    $anyProgressFound = true;
                }
                if (($pRow['status'] ?? '') === 'completed') {
                    $completedLessons++;
                } elseif ($firstIncompleteUid === '') {
                    $firstIncompleteUid = $uid;
                }
            }
        }

        $hasStarted = ($completedLessons > 0) || $anyProgressFound;
        $allLessonsDone = ($totalLessons > 0 && $completedLessons >= $totalLessons);

        // 2. สร้าง Steps พื้นฐาน
        $steps = [];
        $syllabusItems = [];
        $itemNo = 0;

        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $lesson) {
                $itemNo++;
                $uid = (string)($lesson['uid'] ?? '');
                $btnLabel = $lesson['mapped_type'] === 'quiz' ? 'ไปทำแบบทดสอบ' : 'บทถัดไป';
                $itemUrl  = $lesson['mapped_type'] === 'quiz'
                    ? url('learn/exam/' . $batchId . '/' . $uid)
                    : url('learn/' . $batchId) . '?lesson=' . $uid;

                $steps[] = [
                    'type'      => $lesson['mapped_type'],
                    'uid'       => $uid,
                    'title'     => $lesson['title'],
                    'url'       => $itemUrl,
                    'btn_label' => $btnLabel,
                ];

                $cfg = $lesson['_config'] ?? [];
                $syllabusItems[] = [
                    'no'           => $itemNo,
                    'topic_title'  => $topic['title'] ?? '',
                    'type'         => $lesson['mapped_type'],
                    'uid'          => $uid,
                    'title'        => $lesson['title'],
                    'url'          => $itemUrl,
                    'is_completed' => (($progressMap[$uid]['status'] ?? '') === 'completed'),
                    'duration_sec' => (int)($cfg['duration_sec'] ?? 0),
                    'questions_ct' => is_array($cfg['questions'] ?? null) ? count($cfg['questions']) : 0,
                ];
            }
        }

        $targetUid = $firstIncompleteUid !== '' ? $firstIncompleteUid : ($steps[0]['uid'] ?? '');
        $nextTargetUrl = url('learn/' . $batchId);
        foreach ($steps as $st) {
            if ($st['uid'] === $targetUid) {
                $nextTargetUrl = $st['url'];
                break;
            }
        }

        $hasLessonParam = $this->request()->input('lesson') !== null && (string)$this->request()->input('lesson') !== '';
        $forceOverview  = ((string)($this->request()->input('overview') ?? '') === '1');

        // หากมีการเรียนไปบ้างแล้วและเข้า /learn/{batchId} แบบไม่ระบุ ?lesson= และไม่ได้กดดู ?overview=1 ให้ไปบทต่อไปทันที
        if (!$hasLessonParam && !$forceOverview && $hasStarted && $nextTargetUrl !== '') {
            if (function_exists('redirect')) { redirect($nextTargetUrl); exit; }
            header('Location: ' . $nextTargetUrl); exit;
        }

        // แสดงหน้า Overview เมื่อยังไม่เริ่มเรียน หรือเมื่อกดเมนู Overview (?overview=1)
        if (!$hasLessonParam && (!$hasStarted || $forceOverview)) {
            return $this->view('LearningCenter::learner/overview', [
                'title'          => $batch['course_title'],
                'batch'          => $batch,
                'topics'         => $topics,
                'counts'         => $counts,
                'syllabusItems'  => $syllabusItems,
                'startUrl'       => $nextTargetUrl,
                'hasStarted'     => $hasStarted,
                'gate'           => $gate,
                'overall'        => $progressCalc->overall($progressMap, $topics),
                'hasCertificate' => !empty($batch['cert_template']),
                'progressMap'    => $progressMap,
                'currentUid'     => '',
                'isOverviewPage' => true,
            ]);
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
                    'type'      => 'evaluation',
                    'uid'       => 'evaluation_' . $eval['id'],
                    'title'     => 'แบบประเมินผล',
                    'url'       => url('learn/evaluation/' . $eval['id']) . '?batch_id=' . $batchId,
                    'btn_label' => 'ไปทำแบบประเมิน',
                    'is_locked' => !$allLessonsDone,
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
                    'type'      => 'certificate',
                    'uid'       => 'certificate_' . $batch['id'],
                    'title'     => 'พิมพ์ใบเซอร์',
                    'url'       => url('certificate/' . $batch['id']),
                    'btn_label' => 'พิมพ์ใบเซอร์',
                    'is_locked' => !$allLessonsDone,
                ];
                $steps[] = $certificateStep;
            }
        }

        // 5. หา Index ปัจจุบัน
        $currentUid = (string) ($this->request()->input('lesson') ?? '');
        if ($currentUid === '') {
            $currentUid = $steps[0]['uid'] ?? '';
        }

        // หากยังไม่เริ่มเรียนและพยายามเข้าบทอื่นที่ไม่ใช่บทแรก ให้กลับไปหน้า Overview เพื่อบังคับกด "เริ่มเรียน"
        $firstStepUid = (string)($steps[0]['uid'] ?? '');
        if (!$hasStarted && $firstStepUid !== '' && $currentUid !== $firstStepUid) {
            $overviewUrl = url('learn/' . $batchId);
            if (function_exists('redirect')) { redirect($overviewUrl); exit; }
            header('Location: ' . $overviewUrl); exit;
        }

        // กันการเข้าบทเรียนที่ยังไม่เรียนจบและไม่ใช่บทปัจจุบันที่ต้องเรียน
        $isCurrentCompleted = (($progressMap[$currentUid]['status'] ?? '') === 'completed');
        if (!$isCurrentCompleted && $currentUid !== $targetUid && $targetUid !== '') {
            $redirectUrl = url('learn/' . $batchId) . '?lesson=' . $targetUid;
            if (function_exists('redirect')) { redirect($redirectUrl); exit; }
            header('Location: ' . $redirectUrl); exit;
        }

        // 6. ป้องกันการกดข้ามขั้นตอน (Backend Guard)
        $isTryingToSkip = false;
        foreach ($steps as $step) {
            if ($step['uid'] === $currentUid && isset($step['is_locked']) && $step['is_locked']) {
                $isTryingToSkip = true;
                break;
            }
        }

        if ($isTryingToSkip && $firstIncompleteUid !== '') {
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
                'uid'         => $steps[$currentIndex]['uid'],
                'title'       => $steps[$currentIndex]['title'],
                'mapped_type' => $steps[$currentIndex]['type'],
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
            'allLessonsDone'  => $allLessonsDone,
            'gate'            => $gate,
            'progressMap'     => $progressMap,
            'overall'         => $progressCalc->overall($progressMap, $topics),
            'token'           => $token,
            'minWatchPct'     => $minWatchPct,
        ]);
    }
}
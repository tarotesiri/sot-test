<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : PlayerController.php
 * Description  : Controls course/batch checks, overview, player, and flow
 * ====================================================================
 */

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

        $batch = $this->db()->fetch(
            'SELECT b.*, c.title AS course_title, c.type AS course_type, c.description AS course_description, c.slug AS course_slug, c.status AS course_status
             FROM {prefix}course_batches b
             JOIN {prefix}courses c ON c.id = b.course_id
             WHERE b.id = ? LIMIT 1',
            [$batchId]
        );

        if (!$batch) {
            return $this->renderStatusPage([
                'course_title' => 'ไม่พบข้อมูลหลักสูตร',
            ], 'not_found', []);
        }

        // 1. ตรวจสอบสถานะหลักสูตรหลักและรุ่นนั้นๆ
        $courseStatus = strtolower(trim((string)($batch['course_status'] ?? 'open')));
        $batchStatus  = strtolower(trim((string)($batch['status'] ?? 'open')));
        if ($courseStatus !== 'open' || in_array($batchStatus, ['inactive', 'disabled', 'draft', 'closed', 'cancelled', '0', 'hidden'], true)) {
            return $this->renderStatusPage($batch, 'inactive', []);
        }

        // 2-4. ตรวจสอบการสั่งซื้อ (not_enrolled) / การอนุมัติ (not_approved) / หมดอายุ (expired)
        $gate = (new EnrollmentGate($this->db(), $this->app->settings()))->check($userId, $batchId);
        $gateReason = (string)($gate['reason'] ?? '');

        if (empty($gate['can_play'])) {
            $statusReason = match ($gateReason) {
                'not_enrolled'    => 'not_purchased',
                'not_approved'    => 'pending_approval',
                'expired'         => 'expired',
                'batch_not_found' => 'not_found',
                default           => 'not_purchased',
            };

            return $this->renderStatusPage($batch, $statusReason, [
                'gate' => $gate,
            ]);
        }

        // 5. ตรวจสอบว่ามีบทเรียนแล้วหรือยัง
        $topics = TopicsParser::parse($batch['topics_json']);
        if (empty($topics)) {
            return $this->renderStatusPage($batch, 'no_content', [
                'gate' => $gate,
            ]);
        }

        $counts = TopicsParser::countLessons($topics);
        $nonQuizCount = (int)($counts['video'] ?? 0) + (int)($counts['pdf'] ?? 0) + (int)($counts['text'] ?? 0);
        $quizCount    = (int)($counts['quiz'] ?? 0);

        if ($nonQuizCount === 0 && $quizCount > 0) {
            $firstQuizUid = '';
            $firstQuizAttempts = 0;
            foreach ($topics as $topic) {
                foreach ($topic['lessons'] ?? [] as $lesson) {
                    if (($lesson['mapped_type'] ?? '') === 'quiz' && !empty($lesson['uid'])) {
                        $firstQuizUid = (string)$lesson['uid'];
                        $firstQuizAttempts = (int)($lesson['_config']['attempts'] ?? 0);
                        break 2;
                    }
                }
            }
            if ($firstQuizAttempts <= 0) {
                return $this->renderStatusPage($batch, 'waiting_open', [
                    'gate' => $gate,
                ]);
            }
            if ($firstQuizUid !== '') {
                $examUrl = url('learn/exam/' . $batchId . '/' . $firstQuizUid);
                if (function_exists('redirect')) { redirect($examUrl); exit; }
                header('Location: ' . $examUrl); exit;
            }
        }

        $progressCalc = new ProgressCalculator($this->db());
        $progressMap  = $progressCalc->forBatch($userId, $batchId);

        // คำนวณความคืบหน้ารวมทุกรายการในหลักสูตร (รวม quiz / แบบสอบถาม)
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

        $overallWithQuiz = $totalLessons === 0 ? 0 : (int) round(($completedLessons / $totalLessons) * 100);
        $hasStarted = ($completedLessons > 0) || $anyProgressFound;
        $allLessonsDone = ($totalLessons > 0 && $completedLessons >= $totalLessons);

        $certRelPath = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, (string)($batch['cert_template'] ?? '')), '\\/');
        $certFullPath = ($certRelPath !== '' && defined('BASE_PATH'))
            ? BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $certRelPath
            : '';
        $hasCertificate = ($certRelPath !== '' && $certFullPath !== '' && is_file($certFullPath));

        $steps = [];
        $syllabusItems = [];
        $itemNo = 0;
        $prevLessonCompleted = true;

        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $lesson) {
                $itemNo++;
                $uid = (string)($lesson['uid'] ?? '');
                $isLessonDone = (($progressMap[$uid]['status'] ?? '') === 'completed');
                $isQuizItem = (($lesson['mapped_type'] ?? '') === 'quiz');

                // ล็อกแบบทดสอบหากบทเรียนก่อนหน้ายังไม่เสร็จ
                $isQuizLocked = $isQuizItem && !$prevLessonCompleted;

                $btnLabel = $isQuizItem ? 'ไปทำแบบทดสอบ' : 'บทถัดไป';
                $itemUrl  = $isQuizItem
                    ? url('learn/exam/' . $batchId . '/' . $uid)
                    : url('learn/' . $batchId) . '?lesson=' . $uid;

                $steps[] = [
                    'type'         => $lesson['mapped_type'],
                    'uid'          => $uid,
                    'title'        => $lesson['title'],
                    'url'          => $itemUrl,
                    'btn_label'    => $btnLabel,
                    'is_locked'    => $isQuizLocked,
                    'is_completed' => $isLessonDone,
                ];

                $cfg = $lesson['_config'] ?? [];
                $syllabusItems[] = [
                    'no'           => $itemNo,
                    'topic_title'  => $topic['title'] ?? '',
                    'type'         => $lesson['mapped_type'],
                    'uid'          => $uid,
                    'title'        => $lesson['title'],
                    'url'          => $itemUrl,
                    'is_completed' => $isLessonDone,
                    'is_locked'    => $isQuizLocked,
                    'duration_sec' => (int)($cfg['duration_sec'] ?? 0),
                    'questions_ct' => is_array($cfg['questions'] ?? null) ? count($cfg['questions']) : 0,
                ];

                $prevLessonCompleted = $isLessonDone;
            }
        }

        $targetUid = $firstIncompleteUid !== '' ? $firstIncompleteUid : ($steps[0]['uid'] ?? '');
        $nextTargetUrl = url('my-courses?role=learner');
        foreach ($steps as $st) {
            if ($st['uid'] === $targetUid) {
                $nextTargetUrl = $st['url'];
                break;
            }
        }

        $hasLessonParam = $this->request()->input('lesson') !== null && (string)$this->request()->input('lesson') !== '';
        $forceOverview  = ((string)($this->request()->input('overview') ?? '') === '1');

        if (!$hasLessonParam && !$forceOverview && $hasStarted && $nextTargetUrl !== '') {
            if (function_exists('redirect')) { redirect($nextTargetUrl); exit; }
            header('Location: ' . $nextTargetUrl); exit;
        }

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
                'overall'        => $overallWithQuiz,
                'hasCertificate' => $hasCertificate,
                'progressMap'    => $progressMap,
                'currentUid'     => '',
                'isOverviewPage' => true,
            ]);
        }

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

        $certificateStep = null;
        if ($hasCertificate) {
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

        $currentUid = (string) ($this->request()->input('lesson') ?? '');
        if ($currentUid === '') {
            $currentUid = $steps[0]['uid'] ?? '';
        }

        $firstStepUid = (string)($steps[0]['uid'] ?? '');
        if (!$hasStarted && $firstStepUid !== '' && $currentUid !== $firstStepUid) {
            $overviewUrl = url('my-courses?role=learner');
            if (function_exists('redirect')) { redirect($overviewUrl); exit; }
            header('Location: ' . $overviewUrl); exit;
        }

        $isCurrentCompleted = (($progressMap[$currentUid]['status'] ?? '') === 'completed');
        if (!$isCurrentCompleted && $currentUid !== $targetUid && $targetUid !== '') {
            $redirectUrl = url('my-courses?role=learner');
            if (function_exists('redirect')) { redirect($redirectUrl); exit; }
            header('Location: ' . $redirectUrl); exit;
        }

        $isTryingToSkip = false;
        foreach ($steps as $step) {
            if (($step['uid'] ?? '') === $currentUid && !empty($step['is_locked'])) {
                $isTryingToSkip = true;
                break;
            }
        }

        if ($isTryingToSkip && $targetUid !== '') {
            if (function_exists('redirect')) {
                \App\Core\Session::flash('error', '⚠️ กรุณาเรียนบทเรียนให้จบก่อนทำแบบทดสอบนะคะ');
                redirect(url('my-courses?role=learner')); exit;
            }
            header('Location: ' . url('my-courses?role=learner')); exit;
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
            'overall'         => $overallWithQuiz,
            'token'           => $token,
            'minWatchPct'     => $minWatchPct,
        ]);
    }

    private function renderStatusPage(array $batch, string $reason, array $extra = []): string
    {
        $titleMap = [
            'inactive'         => 'รุ่นเรียนยังไม่เปิดใช้งาน',
            'not_purchased'    => 'ยังไม่ได้สั่งซื้อหลักสูตรนี้',
            'pending_approval' => 'อยู่ระหว่างรอการอนุมัติ',
            'expired'          => 'หมดอายุการเข้าถึงหลักสูตร',
            'waiting_open'     => 'รอเวลาเปิดระบบ',
            'no_content'       => 'ยังไม่มีเนื้อหาบทเรียน',
            'not_found'        => 'ไม่พบข้อมูลหลักสูตร',
        ];

        $batchId = (int) ($batch['id'] ?? 0);
        $userId  = (int) ($_SESSION['user_id'] ?? 0);
        $sidebarData = [];

        if ($batchId > 0 && $userId > 0 && !empty($batch['topics_json'])) {
            $topics = TopicsParser::parse((string) $batch['topics_json']);
            if (!empty($topics)) {
                $gate = $extra['gate'] ?? (new EnrollmentGate($this->db(), $this->app->settings()))->check($userId, $batchId);
                $progressMap = (new ProgressCalculator($this->db()))->forBatch($userId, $batchId);

                $totalLessons = 0;
                $completedLessons = 0;
                foreach ($topics as $topic) {
                    foreach ($topic['lessons'] ?? [] as $lesson) {
                        $totalLessons++;
                        if ((($progressMap[$lesson['uid'] ?? '']['status'] ?? '') === 'completed')) {
                            $completedLessons++;
                        }
                    }
                }
                $overall = $totalLessons === 0 ? 0 : (int) round(($completedLessons / $totalLessons) * 100);
                $allLessonsDone = ($totalLessons > 0 && $completedLessons >= $totalLessons);

                $evaluationStep = null;
                if (!empty($batch['evaluation_id'])) {
                    $eval = $this->db()->fetch(
                        'SELECT id FROM {prefix}evaluations WHERE id = ? AND is_active = 1 LIMIT 1',
                        [$batch['evaluation_id']]
                    );
                    if ($eval) {
                        $evaluationStep = [
                            'uid'       => 'evaluation_' . $eval['id'],
                            'title'     => 'แบบประเมินผล',
                            'url'       => url('learn/evaluation/' . $eval['id']) . '?batch_id=' . $batchId,
                            'is_locked' => !$allLessonsDone,
                        ];
                    }
                }

                $certRelPath = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, (string) ($batch['cert_template'] ?? '')), '\\/');
                $certFullPath = ($certRelPath !== '' && defined('BASE_PATH'))
                    ? BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $certRelPath
                    : '';
                $hasCertificate = ($certRelPath !== '' && $certFullPath !== '' && is_file($certFullPath));

                $certificateStep = null;
                if ($hasCertificate) {
                    $certificateStep = [
                        'uid'       => 'certificate_' . $batchId,
                        'title'     => 'พิมพ์ใบเซอร์',
                        'url'       => url('certificate/' . $batchId),
                        'is_locked' => !$allLessonsDone,
                    ];
                }

                $sidebarData = [
                    'topics'          => $topics,
                    'gate'            => $gate,
                    'progressMap'     => $progressMap,
                    'overall'         => $overall,
                    'evaluationStep'  => $evaluationStep,
                    'certificateStep' => $certificateStep,
                    'allLessonsDone'  => $allLessonsDone,
                    'currentUid'      => (string) ($extra['currentUid'] ?? ''),
                    'isOverviewPage'  => false,
                ];
            }
        }

        $data = array_merge($sidebarData, [
            'title'  => $batch['course_title'] ?? ($titleMap[$reason] ?? 'สถานะการเข้าเรียน'),
            'batch'  => $batch,
            'reason' => $reason,
        ], $extra);

        return $this->view('LearningCenter::learner/expired', $data);
    }
}
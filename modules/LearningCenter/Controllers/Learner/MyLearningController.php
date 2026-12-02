<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : MyLearningController.php
 * Description  : Approved learner courses list aligned with DB enums & exam attempts
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;
use Modules\LearningCenter\Services\ProgressCalculator;
use Modules\LearningCenter\Services\TopicsParser;

final class MyLearningController extends Controller
{
    public function index(): string
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            if (function_exists('redirect')) { redirect(url('auth/login')); exit; }
            header('Location: ' . url('auth/login')); exit;
        }

        // ดึงเฉพาะรายการที่อนุมัติแล้ว พร้อม status ของหลักสูตรและรุ่นตามโครงสร้าง DB จริง
        $rows = $this->db()->fetchAll(
            'SELECT e.id AS enrollment_id, e.batch_id, e.course_id, e.order_id, e.learner_user_id, e.created_at,
                    b.batch_no, b.date_text, b.topics_json, b.evaluation_id, b.cert_template, b.status AS batch_status,
                    c.title AS course_title, c.type AS course_type, c.slug, c.status AS course_status,
                    oi.batch_approval_status, oi.batch_approved_at
             FROM {prefix}enrollments e
             JOIN {prefix}course_batches b ON b.id = e.batch_id
             JOIN {prefix}courses c ON c.id = e.course_id
             INNER JOIN {prefix}order_items oi
               ON oi.order_id  = e.order_id
              AND oi.course_id = e.course_id
              AND oi.batch_id  = e.batch_id
             WHERE e.learner_user_id = ?
               AND oi.batch_approval_status = ?
               AND oi.batch_approved_at IS NOT NULL
             ORDER BY e.created_at DESC',
            [$userId, 'approved']
        );

        $accessDays   = (int) $this->app->settings()->get('lms.video_access_days', 15);
        $progressCalc = new ProgressCalculator($this->db());
        $items        = [];

        foreach ($rows as $r) {
            $batchId  = (int) $r['batch_id'];
            $topics   = TopicsParser::parse($r['topics_json']);
            $progress = $progressCalc->forBatch($userId, $batchId);

            // 1) ตรวจสอบสถานะหลักสูตรหลักก่อน (ต้องเป็น open เท่านั้น) แล้วค่อยดูสถานะรุ่น
            $courseStatus = strtolower(trim((string) ($r['course_status'] ?? 'open')));
            $batchStatus  = strtolower(trim((string) ($r['batch_status'] ?? 'open')));

            $courseClosed = ($courseStatus !== 'open');
            $batchClosed  = in_array($batchStatus, ['draft', 'closed', 'cancelled'], true);

            // 2) นับรายการทั้งหมด (รวม quiz / แบบสอบถาม) และความคืบหน้า
            $totalItems     = 0;
            $completedItems = 0;
            $nonQuizCount   = 0;
            $quizLessons    = [];

            foreach ($topics as $topic) {
                foreach ($topic['lessons'] ?? [] as $lesson) {
                    $totalItems++;
                    $uid    = (string) ($lesson['uid'] ?? '');
                    $mType  = (string) ($lesson['mapped_type'] ?? '');
                    $isDone = ($uid !== '' && (($progress[$uid]['status'] ?? '') === 'completed'));

                    if ($mType === 'quiz') {
                        $quizLessons[] = [
                            'uid'    => $uid,
                            'config' => is_array($lesson['_config'] ?? null) ? $lesson['_config'] : [],
                            'done'   => $isDone,
                        ];
                    } else {
                        $nonQuizCount++;
                    }

                    if ($isDone) {
                        $completedItems++;
                    }
                }
            }

            $overallPercent = $totalItems === 0
                ? 0
                : (int) round(($completedItems / $totalItems) * 100);
            $allItemsDone = ($totalItems > 0 && $completedItems >= $totalItems);

            // 3) กรณีมีเฉพาะแบบทดสอบ และตั้งจำนวนครั้งทำซ้ำไว้เป็น 0 (รอ Live จบก่อนเปิดทำ)
            $isQuizOnly = ($nonQuizCount === 0 && count($quizLessons) > 0);
            $isExamClosedByZeroAttempt = false;
            if ($isQuizOnly) {
                $anyOpenQuiz = false;
                foreach ($quizLessons as $q) {
                    if ((int) ($q['config']['attempts'] ?? 0) > 0) {
                        $anyOpenQuiz = true;
                        break;
                    }
                }
                if (!$anyOpenQuiz) {
                    $isExamClosedByZeroAttempt = true;
                }
            }

            // 4) ตรวจสอบวันหมดอายุ (สำหรับคอร์สที่ไม่ใช่ live_online)
            $isExpired = false;
            if (($r['course_type'] ?? '') !== 'live_online' && !empty($r['batch_approved_at'])) {
                $approvedTs = strtotime((string) $r['batch_approved_at']);
                if ($approvedTs !== false) {
                    $expiresTs = $approvedTs + ($accessDays * 86400);
                    $isExpired = time() > $expiresTs;
                }
            }

            // 5) ตรวจสอบว่าทำครบตามจำนวนครั้งที่ตั้งไว้หลังบ้านแล้วยังไม่ผ่านหรือไม่
            $exhaustedAndFailed = false;
            foreach ($quizLessons as $q) {
                if ($q['done'] || $q['uid'] === '') {
                    continue;
                }
                $maxAttempts = (int) ($q['config']['attempts'] ?? 0);
                if ($maxAttempts > 0) {
                    $attemptCount = (int) $this->db()->value(
                        'SELECT COUNT(*) FROM {prefix}exam_attempts WHERE user_id = ? AND batch_id = ? AND lesson_uid = ?',
                        [$userId, $batchId, $q['uid']]
                    );
                    if ($attemptCount >= $maxAttempts) {
                        $passedCount = (int) $this->db()->value(
                            'SELECT COUNT(*) FROM {prefix}exam_attempts WHERE user_id = ? AND batch_id = ? AND lesson_uid = ? AND is_passed = 1',
                            [$userId, $batchId, $q['uid']]
                        );
                        if ($passedCount === 0) {
                            $exhaustedAndFailed = true;
                            break;
                        }
                    }
                }
            }

            // 6) ลำดับต่อจากทำข้อสอบ: ตรวจสอบแบบประเมินผลก่อน แล้วค่อยใบเซอร์
            $hasEvaluation  = false;
            $evaluationDone = true;
            $activeEvalId   = 0;
            if (!empty($r['evaluation_id'])) {
                $evalRow = $this->db()->fetch(
                    'SELECT id FROM {prefix}evaluations WHERE id = ? AND is_active = 1 LIMIT 1',
                    [(int) $r['evaluation_id']]
                );
                if ($evalRow) {
                    $hasEvaluation  = true;
                    $activeEvalId   = (int) $evalRow['id'];
                    $evaluationDone = $this->hasSubmittedEvaluation($userId, $batchId, $activeEvalId);
                }
            }

            $hasCertTemplate = $this->hasCertificateTemplate($r);
            $evalUrl         = $activeEvalId > 0 ? (url('learn/evaluation/' . $activeEvalId) . '?batch_id=' . $batchId) : '';
            $certUrl         = url('certificate/' . $batchId);

            // กำหนดสถานะและปุ่มตามลำดับ
            if ($courseClosed || $batchClosed) {
                $statusKey   = 'closed';
                $statusLabel = $courseClosed ? 'หลักสูตรปิดใช้งาน' : 'รุ่นเรียนปิดใช้งาน';
                $canEnter    = false;
                $btnLabel    = 'ไม่สามารถเข้าเรียนได้';
                $btnUrl      = null;
            } elseif ($isExpired) {
                $statusKey   = 'expired';
                $statusLabel = 'หมดเวลาเรียน';
                $canEnter    = false;
                $btnLabel    = 'หมดเวลาเรียน';
                $btnUrl      = null;
            } elseif ($isExamClosedByZeroAttempt) {
                $statusKey   = 'waiting_open';
                $statusLabel = 'รอเวลาเปิดระบบ';
                $canEnter    = false;
                $btnLabel    = 'รอเปิดทำแบบทดสอบ';
                $btnUrl      = null;
            } elseif ($exhaustedAndFailed) {
                $statusKey   = 'exam_failed';
                $statusLabel = 'ทำข้อสอบไม่ผ่าน';
                $canEnter    = false;
                $btnLabel    = 'ทำข้อสอบครบจำนวนครั้งแล้ว';
                $btnUrl      = null;
            } elseif ($allItemsDone && $hasEvaluation && !$evaluationDone) {
                $statusKey   = 'waiting_evaluation';
                $statusLabel = 'รอทำแบบประเมิน';
                $canEnter    = true;
                $btnLabel    = $hasCertTemplate ? 'พิมพ์ใบเซอร์' : 'ทำแบบประเมิน';
                $btnUrl      = $evalUrl !== '' ? $evalUrl : url('my-courses?role=learner');
            } elseif ($allItemsDone && (!$hasEvaluation || $evaluationDone)) {
                $statusKey   = 'completed';
                $statusLabel = 'เรียนจบแล้ว';
                $canEnter    = true;
                if ($hasCertTemplate) {
                    $btnLabel = 'พิมพ์ใบเซอร์';
                    $btnUrl   = $certUrl;
                } else {
                    $btnLabel = 'เข้าเรียน';
                    $btnUrl   = url('learn/' . $batchId) . '?overview=1';
                }
            } else {
                $statusKey   = 'ready';
                $statusLabel = 'พร้อมเข้าเรียน';
                $canEnter    = true;
                $btnLabel    = 'เข้าเรียน';
                $btnUrl      = url('learn/' . $batchId);
            }

            $r['overall_percent']   = $overallPercent;
            $r['lesson_count']      = $totalItems;
            $r['status_key']        = $statusKey;
            $r['status_label']      = $statusLabel;
            $r['can_enter']         = $canEnter;
            $r['btn_label']         = $btnLabel;
            $r['btn_url']           = $btnUrl;
            $r['has_cert_template'] = $hasCertTemplate;
            $r['evaluation_done']   = $evaluationDone;
            $r['evaluation_url']    = $evalUrl;
            $r['certificate_url']   = $certUrl;
            $items[] = $r;
        }

        return $this->view('LearningCenter::learner/my-learning', [
            'title' => 'การเรียนรู้ของฉัน',
            'items' => $items,
        ]);
    }

    private function hasCertificateTemplate(array $batch): bool
    {
        $raw = trim((string) ($batch['cert_template'] ?? ''));
        if ($raw === '') {
            return false;
        }
        $rel = ltrim(str_replace(['..', '\\'], ['', '/'], $raw), '/');
        foreach (['public/uploads/', 'public/', 'storage/uploads/', 'uploads/'] as $pfx) {
            if (str_starts_with($rel, $pfx)) {
                $rel = substr($rel, strlen($pfx));
                break;
            }
        }
        $rel = ltrim($rel, '/');
        if ($rel === '') {
            return false;
        }
        $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 4);
        return is_file($baseDir . '/public/uploads/' . $rel);
    }

    private function hasSubmittedEvaluation(int $userId, int $batchId, int $evaluationId): bool
    {
        $candidates = [
            ['table' => 'evaluation_submissions', 'eval_col' => 'evaluation_id'],
            ['table' => 'evaluation_responses',   'eval_col' => 'evaluation_id'],
            ['table' => 'evaluation_results',     'eval_col' => 'evaluation_id'],
        ];

        foreach ($candidates as $c) {
            try {
                $cnt = (int) $this->db()->value(
                    "SELECT COUNT(*) FROM {prefix}{$c['table']} WHERE user_id = ? AND batch_id = ? AND {$c['eval_col']} = ?",
                    [$userId, $batchId, $evaluationId]
                );
                if ($cnt > 0) {
                    return true;
                }
            } catch (\Throwable) {
                // ลองตารางถัดไป
            }
        }

        return false;
    }
}
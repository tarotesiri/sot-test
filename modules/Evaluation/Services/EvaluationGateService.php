<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : EvaluationGateService.php
 * Description  : Gatekeeper Service for Module 10 (Lesson -> Evaluation -> Quiz/Cert)
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
**/
declare(strict_types=1);

namespace App\Services;

use PDO;

final class EvaluationGateService
{
    private readonly string $prefix;

    public function __construct(
        private readonly PDO $pdo,
        ?string $prefix = null
    ) {
        if ($prefix !== null && $prefix !== '') {
            $this->prefix = $prefix;
        } elseif (defined('DB_PREFIX') && is_string(DB_PREFIX) && DB_PREFIX !== '') {
            $this->prefix = DB_PREFIX;
        } else {
            $this->prefix = 'sot_';
        }
    }

    private function tbl(string $name): string
    {
        return $this->prefix . ltrim($name, '_');
    }

    /**
     * @return array{
     *   all_lessons_completed: bool,
     *   evaluation_required: bool,
     *   evaluation_completed: bool,
     *   can_access_quiz: bool,
     *   can_download_cert: bool,
     *   blocking_reason: string
     * }
     */
    public function evaluateAccessState(
        int $batchId,
        int $userId,
        int $totalLessonsInBatch,
        int $completedLessonsCount
    ): array {
        $tBind = $this->tbl('batch_evaluations');
        $tSub  = $this->tbl('evaluation_submissions');

        $stmt = $this->pdo->prepare(
            "SELECT id, evaluation_id, is_required_before_quiz_cert, require_all_lessons_done
             FROM `{$tBind}`
             WHERE batch_id = :batch_id AND is_active = 1
             ORDER BY id ASC
             LIMIT 1"
        );
        $stmt->execute([':batch_id' => $batchId]);
        $binding = $stmt->fetch(PDO::FETCH_ASSOC);

        $allLessonsDone = $totalLessonsInBatch === 0 || $completedLessonsCount >= $totalLessonsInBatch;

        if (!$binding) {
            return [
                'all_lessons_completed' => $allLessonsDone,
                'evaluation_required' => false,
                'evaluation_completed' => true,
                'can_access_quiz' => $allLessonsDone,
                'can_download_cert' => $allLessonsDone,
                'blocking_reason' => $allLessonsDone ? '' : 'กรุณาเรียนให้ครบทุกบทเรียนก่อน',
            ];
        }

        $evalRequired   = ((int)$binding['is_required_before_quiz_cert']) === 1;
        $requireLessons = ((int)$binding['require_all_lessons_done']) === 1;

        $subStmt = $this->pdo->prepare(
            "SELECT COUNT(*)
             FROM `{$tSub}`
             WHERE batch_evaluation_id = :be_id
               AND user_id = :user_id
               AND submission_scope = :scope"
        );
        $subStmt->execute([
            ':be_id' => (int)$binding['id'],
            ':user_id' => $userId,
            ':scope' => 'individual',
        ]);
        $evalDone = ((int)$subStmt->fetchColumn()) > 0;

        $lessonsOk = !$requireLessons || $allLessonsDone;
        $evalOk    = !$evalRequired || $evalDone;
        $unlocked  = $lessonsOk && $evalOk;

        $reason = '';
        if (!$lessonsOk) {
            $reason = 'ต้องเรียนจบทุกบทเรียนก่อนจึงจะทำแบบประเมินและปลดล็อกแบบทดสอบ/ใบเซอร์ได้';
        } elseif (!$evalOk) {
            $reason = 'กรุณาทำแบบประเมินความพึงพอใจหลักสูตรและวิทยากรก่อนทำแบบทดสอบและรับใบเซอร์';
        }

        return [
            'all_lessons_completed' => $allLessonsDone,
            'evaluation_required' => $evalRequired,
            'evaluation_completed' => $evalDone,
            'can_access_quiz' => $unlocked,
            'can_download_cert' => $unlocked,
            'blocking_reason' => $reason,
        ];
    }
}
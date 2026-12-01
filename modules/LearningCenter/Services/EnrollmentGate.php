<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : EnrollmentGate.php
 * Description  : Checks learner enrollment, approval status, and access window
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Services;

use App\Core\Database;
use App\Core\Settings;

final class EnrollmentGate
{
    public function __construct(
        private readonly Database $db,
        private readonly Settings $settings,
    ) {}

    /**
     * @return array{can_play:bool, teaser:bool, reason:string, expires_at:?string, enrollment:?array, batch:?array}
     */
    public function check(int $userId, int $batchId): array
    {
        // 1) Enrollment + approval จาก order_items (join ผ่าน order_id + course_id + batch_id)
        $enrollment = $this->db->fetch(
            'SELECT e.*,
                    oi.batch_approval_status,
                    oi.batch_approved_at
             FROM {prefix}enrollments e
             LEFT JOIN {prefix}order_items oi
               ON oi.order_id  = e.order_id
              AND oi.course_id = e.course_id
              AND oi.batch_id  = e.batch_id
             WHERE e.learner_user_id = ? AND e.batch_id = ?
             LIMIT 1',
            [$userId, $batchId]
        );

        if (!$enrollment) {
            return $this->deny('not_enrolled');
        }

        // 2) Batch + Course type
        $batch = $this->db->fetch(
            'SELECT b.*, c.type AS course_type, c.title AS course_title
             FROM {prefix}course_batches b
             JOIN {prefix}courses c ON c.id = b.course_id
             WHERE b.id = ? LIMIT 1',
            [$batchId]
        );
        if (!$batch) {
            return $this->deny('batch_not_found');
        }

        $approved = ($enrollment['batch_approval_status'] ?? '') === 'approved'
                 && !empty($enrollment['batch_approved_at']);

        // 3) Live → ต้อง approved เท่านั้น แต่ไม่มีวันหมดอายุ
        if ($batch['course_type'] === 'live_online') {
            if (!$approved) {
                return [
                    'can_play'   => false,
                    'teaser'     => true,
                    'reason'     => 'not_approved',
                    'expires_at' => null,
                    'enrollment' => $enrollment,
                    'batch'      => $batch,
                ];
            }
            return [
                'can_play'   => true,
                'teaser'     => false,
                'reason'     => 'ok',
                'expires_at' => null,
                'enrollment' => $enrollment,
                'batch'      => $batch,
            ];
        }

        // 4) Clip VDO — นับวันจาก batch_approved_at
        if (!$approved) {
            return [
                'can_play'   => false,
                'teaser'     => true,
                'reason'     => 'not_approved',
                'expires_at' => null,
                'enrollment' => $enrollment,
                'batch'      => $batch,
            ];
        }

        $days      = (int) $this->settings->get('lms.video_access_days', 15);
        $approvedTs = strtotime((string) $enrollment['batch_approved_at']);
        $expiresTs  = $approvedTs + ($days * 86400);

        if (time() > $expiresTs) {
            return [
                'can_play'   => false,
                'teaser'     => true,
                'reason'     => 'expired',
                'expires_at' => date('Y-m-d H:i:s', $expiresTs),
                'enrollment' => $enrollment,
                'batch'      => $batch,
            ];
        }

        return [
            'can_play'   => true,
            'teaser'     => false,
            'reason'     => 'ok',
            'expires_at' => date('Y-m-d H:i:s', $expiresTs),
            'enrollment' => $enrollment,
            'batch'      => $batch,
        ];
    }

    private function deny(string $reason): array
    {
        return [
            'can_play'   => false,
            'teaser'     => false,
            'reason'     => $reason,
            'expires_at' => null,
            'enrollment' => null,
            'batch'      => null,
        ];
    }
}
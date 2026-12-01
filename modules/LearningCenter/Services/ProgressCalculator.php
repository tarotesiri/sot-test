<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : ProgressCalculator.php
 * Description  : Calculates and persists learner lesson completion progress
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Services;

use App\Core\Database;

final class ProgressCalculator
{
    public function __construct(private readonly Database $db) {}

    public function update(
        int $userId, int $batchId, string $lessonUid, string $lessonType,
        int $currentSec, int $durationSec, int $minWatchPct = 100
    ): array {
        if ($durationSec <= 0) $durationSec = 1;
        $percent = min(100, (int) round(($currentSec / $durationSec) * 100));

        // ใช้เกณฑ์จาก min_watch_pct (เช่น 99%)
        $status = $percent >= $minWatchPct ? 'completed' : ($percent > 0 ? 'in_progress' : 'not_started');

        $existing = $this->db->fetch(
            'SELECT id, status, completed_at FROM {prefix}lms_progress
             WHERE user_id = ? AND batch_id = ? AND lesson_uid = ? LIMIT 1',
            [$userId, $batchId, $lessonUid]
        );

        $now = date('Y-m-d H:i:s');
        $data = [
            'user_id'           => $userId,
            'batch_id'          => $batchId,
            'lesson_uid'        => $lessonUid,
            'lesson_type'       => $lessonType,
            'progress_percent'  => $percent,
            'last_position_sec' => $currentSec,
            'duration_sec'      => $durationSec,
            'status'            => $status,
        ];

        if (!$existing) {
            $data['started_at']   = $now;
            $data['completed_at'] = $status === 'completed' ? $now : null;
            $this->db->insert('lms_progress', $data);
        } else {
            if ($existing['status'] !== 'completed' && $status === 'completed') {
                $data['completed_at'] = $now;
            }
            $this->db->update('lms_progress', $data, 'user_id = ? AND batch_id = ? AND lesson_uid = ?', [$userId, $batchId, $lessonUid]);
        }

        return ['percent' => $percent, 'status' => $status];
    }

    public function forBatch(int $userId, int $batchId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT lesson_uid, status, progress_percent, last_position_sec, completed_at
             FROM {prefix}lms_progress WHERE user_id = ? AND batch_id = ?',
            [$userId, $batchId]
        );
        $out = [];
        foreach ($rows as $r) { $out[$r['lesson_uid']] = $r; }
        return $out;
    }

    public function overall(array $progressMap, array $topics): int
    {
        $total = 0; $done = 0;
        foreach ($topics as $topic) {
            foreach ($topic['lessons'] ?? [] as $lesson) {
                if (($lesson['mapped_type'] ?? '') === 'quiz') continue;
                $total++;
                $uid = $lesson['uid'] ?? '';
                if (($progressMap[$uid]['status'] ?? '') === 'completed') { $done++; }
            }
        }
        return $total === 0 ? 0 : (int) round(($done / $total) * 100);
    }
}
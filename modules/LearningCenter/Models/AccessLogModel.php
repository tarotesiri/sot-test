<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : AccessLogModel.php
 * Description  : Records learner access logs per batch and lesson
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Models;

use App\Core\Model;

final class AccessLogModel extends Model
{
    protected static string $table = 'lms_access_log';

    public function log(int $userId, int $batchId, ?string $lessonUid, string $action, string $ip, string $ua): void
    {
        $this->create([
            'user_id'     => $userId,
            'batch_id'    => $batchId,
            'lesson_uid'  => $lessonUid,
            'action'      => $action,
            'ip'          => $ip,
            'user_agent'  => $ua,
            'created_at'  => date('Y-m-d H:i:s')
        ]);
    }
}
<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : ProgressController.php
 * Description  : Handles learner lesson progress updates and access logs
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;
use Modules\LearningCenter\Models\AccessLogModel;
use Modules\LearningCenter\Services\EnrollmentGate;
use Modules\LearningCenter\Services\ProgressCalculator;

final class ProgressController extends Controller
{
    public function update(): never
    {
        try {
            $userId  = (int) ($_SESSION['user_id'] ?? 0);
            $batchId = (int) $this->request()->input('batch_id', 0);
            $uid     = (string) $this->request()->input('lesson_uid', '');
            $type    = (string) $this->request()->input('lesson_type', 'video');

            $current = (int) $this->request()->input('current', 0);
            $dur     = (int) $this->request()->input('duration', 0);
            $minWatchPct = (int) $this->request()->input('min_pct', 100);

            if ($userId <= 0 || $batchId <= 0 || $uid === '') {
                $this->json(['ok' => false, 'error' => 'invalid_params'], 400);
            }

            $gate = (new EnrollmentGate($this->db(), $this->app->settings()))->check($userId, $batchId);
            if (!$gate['can_play']) {
                $this->json(['ok' => false, 'error' => 'forbidden'], 403);
            }

            $calc = new ProgressCalculator($this->db());
            $result = $calc->update($userId, $batchId, $uid, $type, $current, $dur, $minWatchPct);

            if ($result['status'] === 'completed') {
                (new AccessLogModel($this->db()))->log($userId, $batchId, $uid, 'complete_lesson',
                    $this->request()->ip(), (string) $this->request()->header('User-Agent'));
            }

            $this->json(['ok' => true, 'percent' => $result['percent'], 'status' => $result['status']]);
        } catch (\Throwable $e) {
            $this->json(['ok' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : RequireEnrollment.php
 * Description  : Middleware verifying learner enrollment and gating access
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Middleware;

use App\Core\App;
use App\Core\Request;
use Modules\LearningCenter\Services\EnrollmentGate;

final class RequireEnrollment
{
    public function __invoke(Request $request): mixed
    {
        $userId  = (int) ($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) {
            return redirect(url('auth/login'));
        }

        $batchId = (int) ($request->routeParam('batchId') ?? 0);
        if ($batchId <= 0) {
            abort(404);
        }

        $gate = new EnrollmentGate(
            App::instance()->db(),
            App::instance()->settings()
        );
        $result = $gate->check($userId, $batchId);

        // ไม่อยู่ในระบบเลย → 403
        if ($result['reason'] === 'not_enrolled' || $result['reason'] === 'batch_not_found') {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงหลักสูตรนี้');
        }

        // Q4=B: teaser mode — อนุญาตให้เข้าหน้า player แต่ view จะ block การเล่น
        $request->setAttribute('lms_gate', $result);
        return null;
    }
}
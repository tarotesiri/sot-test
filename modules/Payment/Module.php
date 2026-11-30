<?php
/**
 * ============================================================================
 *   Project Name : SIAM Online Training (SOT LMS)
 *   File Name    : Module.php
 *   Module       : Payment Module Registration
 *   Description  : ลงทะเบียน Route และ Service ของระบบแจ้งชำระเงินและอนุมัติ (M7)
 * ============================================================================
**/


declare(strict_types=1);

namespace Modules\Payment;

use App\Core\App;
use App\Core\ModuleInterface;
use Modules\Payment\Controllers\AdminPaymentController;
use Modules\Payment\Controllers\PaymentSubmissionController;

final class Module implements ModuleInterface
{
    public function register(App $app): void
    {
        $router = $app->router;

        // ฝั่งหน้าบ้าน: ฟอร์มแจ้งชำระเงินสำหรับลูกค้า
        $router->get('/payment', [PaymentSubmissionController::class, 'showStandaloneForm'], 'payment.form');
        $router->post('/payment/submit', [PaymentSubmissionController::class, 'submitStandaloneSlip'], 'payment.submit');
    }
}
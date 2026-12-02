<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : Module.php
 *    Description : จัดการ Route และลงทะเบียนระบบ Module 11 (Certificate)
 * ============================================================================
 *    Author : TaRote SiRi
 *    Email : *******.***@*****.***
 *    Created Date : 2026-12-01
 *    Version : 1.0.0
 *    License : Proprietary (ใช้ภายในองค์กร ********* เท่านั้น)
 * ============================================================================
**/
declare(strict_types=1);

namespace Modules\Certificate;

use App\Core\App;
use App\Core\ModuleInterface;
use Modules\Certificate\Controllers\CertificateController;

final class Module implements ModuleInterface
{
    public function register(App $app): void
    {
        $router = $app->router;

        // Routes สำหรับผู้เรียน
        $router->get('/certificate/{enrollment_id:\d+}', [CertificateController::class, 'index'], 'certificate.index');
        $router->post('/certificate/{enrollment_id:\d+}/print', [CertificateController::class, 'generate'], 'certificate.generate');
        
        // ★ เพิ่ม Route สำหรับปริ้นด่วน (ข้ามหน้าปุ่มเขียว)
        $router->get('/certificate/{enrollment_id:\d+}/quick-print', [CertificateController::class, 'quickPrint'], 'certificate.quick_print');
        
        $router->get('/certificate/view/{id:\d+}', [CertificateController::class, 'show'], 'certificate.view');
        $router->get('/certificate/download/{id:\d+}', [CertificateController::class, 'download'], 'certificate.download');

        // Routes สำหรับ Admin
        $router->get('/admin/certificates', [CertificateController::class, 'adminIndex'], 'admin.certificate.index');
        $router->post('/admin/certificates/{id:\d+}/delete', [CertificateController::class, 'adminDelete'], 'admin.certificate.delete');
    }
}
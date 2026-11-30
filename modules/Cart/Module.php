<?php
/**
 * ============================================================================
 *   Project Name : SIAM Online Training (SOT LMS)
 *   File Name    : Module.php
 *   Module       : Cart Module Registration
 *   Description  : ลงทะเบียน Route และ Service ของระบบตะกร้าสินค้า การสั่งซื้อ และชำระเงิน
 * ============================================================================
 *   Author       : TaRote SiRi
 *   Created Date : 2026-11-10
 *   Version      : 1.0.2
 *   License      : Proprietary (ใช้ภายในองค์กร Siridev.Com เท่านั้น)
 * ============================================================================
**/

declare(strict_types=1);

namespace Modules\Cart;

use App\Core\App;
use App\Core\ModuleInterface;
// [สำคัญ] ต้อง Use Class ให้ถูก Namespace
use Modules\Cart\Controllers\CartController;
use Modules\Cart\Controllers\CheckoutController;
use Modules\Cart\Services\OrderCheckoutService;

final class Module implements ModuleInterface
{
    public function register(App $app): void
    {
        $router = $app->router;

        // --------------------------------------------------------------------
        // 1. Cart Routes (ระบบตะกร้าสินค้า)
        // --------------------------------------------------------------------
        $router->get('/cart', [CartController::class, 'index'], 'cart.index');
        $router->post('/cart/add', [CartController::class, 'add'], 'cart.add');
        $router->post('/cart/update', [CartController::class, 'update'], 'cart.update');
        $router->get('/cart/remove', [CartController::class, 'remove'], 'cart.remove');
        $router->get('/cart/clear', [CartController::class, 'clear'], 'cart.clear');

        $router->post('/cart/sync-attendees', [CartController::class, 'syncAttendees'], 'cart.syncAttendees');
        $router->get('/cart/my-profile', [CartController::class, 'getMyProfileAjax'], 'cart.getMyProfileAjax');
        $router->get('/cart/document', [CartController::class, 'document'], 'cart.document');

        // --------------------------------------------------------------------
        // 2. Checkout Routes (ข้อมูลบริษัทและภาษี)
        // --------------------------------------------------------------------
        // [แก้ไข] ใช้ 'index' ไม่ใช่ 'checkout'
        $router->get('/checkout', [CheckoutController::class, 'index'], 'checkout.index');

        // เชื่อมกับ CheckoutController::placeOrder ซึ่งเรียกใช้ Modules\Cart\Services\OrderCheckoutService
        $router->post('/checkout/place-order', [CheckoutController::class, 'placeOrder'], 'checkout.placeOrder');
        $router->get('/checkout/success', [CheckoutController::class, 'success'], 'checkout.success');
    }
}
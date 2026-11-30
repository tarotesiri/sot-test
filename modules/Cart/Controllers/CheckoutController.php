<?php
/**
* ====================================================================
* Project Name : SIAM Online Training (SOT LMS)
* File Name    : CheckoutController.php
* Module       : Checkout Controller
* Description  : จัดการหน้าชำระเงิน ข้อมูลบริษัท สร้าง Order ออกเอกสาร และส่งเมล
* ====================================================================
**/

declare(strict_types=1);

namespace Modules\Cart\Controllers;

use App\Core\Controller;
use App\Core\Env;
use Modules\Cart\Services\CartService;
use Modules\Cart\Services\DocumentService;
use Modules\Cart\Services\OrderCheckoutService;
use PDO;
use Throwable;

class CheckoutController extends Controller
{
    private CartService $cartService;
    private ?string $tablePrefix = null;
    /** @var array<string, string>|null */
    private ?array $dotEnvCache = null;

    public function __construct($app = null)
    {
        parent::__construct($app);
        $this->cartService = new CartService();
    }

    private function resolvePdo($db): PDO
    {
        if ($db instanceof PDO) {
            return $db;
        }
        if (is_object($db)) {
            foreach (['pdo', 'getPdo', 'getConnection', 'connection'] as $method) {
                if (method_exists($db, $method)) {
                    $conn = $db->{$method}();
                    if ($conn instanceof PDO) {
                        return $conn;
                    }
                }
            }
            if (isset($db->pdo) && $db->pdo instanceof PDO) {
                return $db->pdo;
            }
        }
        throw new \RuntimeException('ไม่สามารถดึงออบเจกต์ PDO จากฐานข้อมูลได้');
    }

    /**
     * อ่านค่า Configuration โดยให้ App\Core\Env เป็นลำดับแรก
     */
    private function readEnvValue(string $key, string $default = ''): string
    {
        if ($key === '') {
            return $default;
        }

        if (class_exists(Env::class)) {
            try {
                $coreVal = trim((string)Env::get($key, ''));
                if ($coreVal !== '') {
                    return $coreVal;
                }
            } catch (Throwable $e) {
                // ข้ามหาก Env::get มีปัญหาและลองลำดับถัดไป
            }
        }

        if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
            return trim((string)$_ENV[$key]);
        }

        if (isset($_SERVER[$key]) && trim((string)$_SERVER[$key]) !== '') {
            return trim((string)$_SERVER[$key]);
        }

        $envVal = getenv($key);
        if ($envVal !== false && trim((string)$envVal) !== '') {
            return trim((string)$envVal);
        }

        if (defined($key)) {
            $cVal = trim((string)constant($key));
            if ($cVal !== '') {
                return $cVal;
            }
        }

        $dotEnv = $this->loadDotEnvValues();
        if (isset($dotEnv[$key]) && trim((string)$dotEnv[$key]) !== '') {
            return trim((string)$dotEnv[$key]);
        }

        return $default;
    }

    /**
     * @return array<string, string>
     */
    private function loadDotEnvValues(): array
    {
        if ($this->dotEnvCache !== null) {
            return $this->dotEnvCache;
        }

        $this->dotEnvCache = [];
        $candidates = [
            dirname(__DIR__, 3) . '/.env',
            dirname(__DIR__, 2) . '/.env',
        ];

        foreach ($candidates as $envFile) {
            if (!is_file($envFile) || !is_readable($envFile)) {
                continue;
            }

            $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                continue;
            }

            foreach ($lines as $line) {
                $line = ltrim((string)$line, "\xEF\xBB\xBF \t\r\n");
                if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                    continue;
                }
                if (str_starts_with($line, 'export ')) {
                    $line = trim(substr($line, 7));
                }
                $eqPos = strpos($line, '=');
                if ($eqPos === false) {
                    continue;
                }

                $key = trim(substr($line, 0, $eqPos));
                $val = trim(substr($line, $eqPos + 1));

                if ($key === '') {
                    continue;
                }

                $len = strlen($val);
                if ($len >= 2) {
                    $first = $val[0];
                    $last  = $val[$len - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $val = substr($val, 1, -1);
                    }
                }

                $this->dotEnvCache[$key] = $val;
            }

            break;
        }

        return $this->dotEnvCache;
    }

    private function resolveTablePrefix(?PDO $pdo = null): string
    {
        if ($this->tablePrefix !== null) {
            return $this->tablePrefix;
        }

        foreach (['DB_PREFIX', 'TABLE_PREFIX', 'SOT_DB_PREFIX'] as $key) {
            $val = $this->readEnvValue($key, '');
            if ($val !== '') {
                return $this->tablePrefix = $val;
            }
        }

        if (!empty($GLOBALS['db_prefix']) && is_string($GLOBALS['db_prefix'])) {
            return $this->tablePrefix = $GLOBALS['db_prefix'];
        }
        if (!empty($GLOBALS['config']['db']['prefix']) && is_string($GLOBALS['config']['db']['prefix'])) {
            return $this->tablePrefix = $GLOBALS['config']['db']['prefix'];
        }
        if (!empty($GLOBALS['config']['prefix']) && is_string($GLOBALS['config']['prefix'])) {
            return $this->tablePrefix = $GLOBALS['config']['prefix'];
        }

        if ($pdo instanceof PDO) {
            try {
                $stmt = $pdo->query("SHOW TABLES LIKE '%\\_orders'");
                if ($stmt) {
                    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
                    foreach ($tables as $tbl) {
                        $tblName = (string)$tbl;
                        if (preg_match('/^(.*_)orders$/', $tblName, $m)) {
                            return $this->tablePrefix = $m[1];
                        }
                    }
                }
            } catch (Throwable $e) {
                // ข้ามหากไม่สามารถคิวรี SHOW TABLES ได้
            }
        }

        return $this->tablePrefix = 'sot_';
    }

    private function table(string $baseName, ?PDO $pdo = null): string
    {
        $cleanBase = ltrim($baseName, '_');
        $prefix = $this->resolveTablePrefix($pdo);

        if ($prefix !== '' && str_starts_with($cleanBase, $prefix)) {
            return $cleanBase;
        }

        return $prefix . $cleanBase;
    }

    /**
     * ดึงข้อมูลบริษัทเริ่มต้นของผู้ใช้ที่ Login อยู่จาก <prefix>company_users + <prefix>companies
     * (หากยังไม่เคยผูกใน <prefix>company_users ให้ fallback จาก <prefix>order_invoices ของออเดอร์ล่าสุดของผู้ใช้นี้)
     *
     * @return array<string, mixed>
     */
    private function loadDefaultCompanyForUser(PDO $pdo, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $companyUsersTable = $this->table('company_users', $pdo);
        $companiesTable    = $this->table('companies', $pdo);
        $orderInvTable     = $this->table('order_invoices', $pdo);
        $ordersTable       = $this->table('orders', $pdo);

        try {
            $stmt = $pdo->prepare("
                SELECT c.*
                FROM `{$companyUsersTable}` cu
                INNER JOIN `{$companiesTable}` c ON c.`id` = cu.`company_id`
                WHERE cu.`user_id` = :user_id
                ORDER BY cu.`is_default` DESC, cu.`id` DESC
                LIMIT 1
            ");
            $stmt->execute([':user_id' => $userId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row) && !empty($row)) {
                return $row;
            }
        } catch (Throwable $e) {
            error_log('[SOT loadDefaultCompanyForUser company_users error] ' . $e->getMessage());
        }

        try {
            $stmtInv = $pdo->prepare("
                SELECT oi.`tax_type`, oi.`tax_id`, oi.`company_name`, oi.`branch`, oi.`address`
                FROM `{$orderInvTable}` oi
                INNER JOIN `{$ordersTable}` o ON o.`id` = oi.`order_id`
                WHERE o.`user_id` = :user_id
                ORDER BY o.`id` DESC
                LIMIT 1
            ");
            $stmtInv->execute([':user_id' => $userId]);
            $inv = $stmtInv->fetch(PDO::FETCH_ASSOC);
            if (is_array($inv) && !empty($inv)) {
                return $inv;
            }
        } catch (Throwable $e) {
            error_log('[SOT loadDefaultCompanyForUser order_invoices fallback error] ' . $e->getMessage());
        }

        return [];
    }

    public function index(): string
    {
        $items = $this->cartService->getItems();

        if (empty($items)) {
            redirect('/cart');
        }

        $db = $this->db();
        $pdo = $this->resolvePdo($db);
        $settingsTable = $this->table('settings', $pdo);
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM `{$settingsTable}` WHERE setting_key IN ('vat_rate', 'wht_rate', 'payment_terms')");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $user = [];
        $company = [];
        $buyerUserId = (int)($_SESSION['user_id'] ?? 0);
        if ($buyerUserId > 0) {
            $userModel = new \Modules\Auth\Models\UserModel($db);
            $dbUser = $userModel->findById($buyerUserId);
            if ($dbUser) {
                $user = $dbUser;
            }
            $company = $this->loadDefaultCompanyForUser($pdo, $buyerUserId);
        }

        $totalSubtotal = 0;
        $totalAttendeesCount = 0;
        foreach ($items as $item) {
            $qty = isset($item['attendees']) && is_array($item['attendees'])
                ? count($item['attendees'])
                : (int)($item['quantity'] ?? 1);
            $price = (float)($item['unit_price'] ?? 0);

            $totalAttendeesCount += $qty;
            $totalSubtotal += ($price * $qty);
        }

        $bankAccounts = [
            ['bank' => 'ธนาคารกสิกรไทย', 'branch' => 'สีลม', 'type' => 'ออมทรัพย์', 'number' => '123-4-56789-0'],
            ['bank' => 'ธนาคารไทยพาณิชย์', 'branch' => 'สาทร', 'type' => 'กระแสรายวัน', 'number' => '987-6-54321-0']
        ];

        return view('Cart::checkout', [
            'items'               => $items,
            'totalSubtotal'       => $totalSubtotal,
            'totalAttendeesCount' => $totalAttendeesCount,
            'user'                => $user,
            'company'             => $company,
            'vatRate'             => (float)($settings['vat_rate'] ?? 7),
            'whtRate'             => (float)($settings['wht_rate'] ?? 3),
            'bankAccounts'        => $bankAccounts,
            'paymentTerms'        => $settings['payment_terms'] ?? "กรณีมีการยกเลิกหรือเปลี่ยนแปลงอบรม โปรดแจ้งล่วงหน้าอย่างน้อย 7 วันทำการ...",
            'breadcrumbs'         => ['หน้าแรก' => '/', 'ตะกร้าสินค้า' => '/cart', 'ข้อมูลชำระเงิน' => '']
        ]);
    }

    public function placeOrder(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect('/checkout');
        }

        $buyerUserId = (int)($_SESSION['user_id'] ?? 0);
        if ($buyerUserId <= 0) {
            $_SESSION['flash_error'] = 'กรุณาเข้าสู่ระบบก่อนยืนยันคำสั่งซื้อค่ะ';
            redirect('/checkout');
        }

        $items = $this->cartService->getItems();
        if (empty($items)) {
            $_SESSION['flash_error'] = 'ไม่มีรายการอบรมในตะกร้า';
            redirect('/cart');
        }

        try {
            if (!class_exists(OrderCheckoutService::class)) {
                $orderServiceFile = dirname(__DIR__) . '/Services/OrderCheckoutService.php';
                if (is_file($orderServiceFile)) {
                    require_once $orderServiceFile;
                }
            }

            if (!class_exists(DocumentService::class)) {
                $docServiceFile = dirname(__DIR__) . '/Services/DocumentService.php';
                if (is_file($docServiceFile)) {
                    require_once $docServiceFile;
                }
            }

            $db = $this->db();
            $pdo = $this->resolvePdo($db);
            $settingsTable = $this->table('settings', $pdo);

            $stmt = $pdo->query("SELECT setting_key, setting_value FROM `{$settingsTable}` WHERE setting_key IN ('vat_rate')");
            $settings = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
            $vatRate = (float)($settings['vat_rate'] ?? 7);

            $isLocalhost = in_array((string)($_SERVER['HTTP_HOST'] ?? ''), ['localhost', '127.0.0.1'], true)
                || str_starts_with((string)($_SERVER['HTTP_HOST'] ?? ''), 'localhost:');

            $orderService = new OrderCheckoutService($db, [
                'is_localhost' => $isLocalhost,
            ]);

            $createdOrder = $orderService->createOrderFromCheckout(
                $buyerUserId,
                $_POST,
                $items,
                $vatRate
            );

            $orderId = (int)($createdOrder['id'] ?? $createdOrder['order_id'] ?? 0);

            if (empty($createdOrder['customer_name']) && !empty($_POST['buyer_name'])) {
                $createdOrder['customer_name'] = trim((string)$_POST['buyer_name']);
            }
            if (empty($createdOrder['customer_email']) && !empty($_POST['buyer_email'])) {
                $createdOrder['customer_email'] = trim((string)$_POST['buyer_email']);
            }
            if (empty($createdOrder['customer_phone']) && !empty($_POST['buyer_phone'])) {
                $createdOrder['customer_phone'] = trim((string)$_POST['buyer_phone']);
            }

            try {
                $docService = new DocumentService($pdo);
                $docResult  = $docService->processOrderDocumentsAndEmail($orderId, $createdOrder, $items);

                if (!empty($docResult['quotation_no'])) {
                    $createdOrder['quotation_no'] = $docResult['quotation_no'];
                }
                if (!empty($docResult['invoice_no'])) {
                    $createdOrder['invoice_no'] = $docResult['invoice_no'];
                }

                $loaded = $docService->loadOrderWithItems($orderId);
                if (!empty($loaded['order'])) {
                    $createdOrder = array_merge($loaded['order'], array_filter(
                        $createdOrder,
                        static fn($v) => $v !== null && $v !== '' && $v !== []
                    ));
                }
                if (!empty($loaded['items'])) {
                    $items = $loaded['items'];
                }
            } catch (Throwable $mailErr) {
                error_log('[SOT Checkout Document/Email Error] orderId=' . $orderId . ' err=' . $mailErr->getMessage());
            }

            $this->cartService->clear();
            unset($_SESSION['cart_items']);

            $_SESSION['last_created_order'] = $createdOrder;
            $_SESSION['last_created_items'] = $items;
            $_SESSION['flash_success'] = 'สร้างคำสั่งซื้อเรียบร้อยแล้ว เลขที่คำสั่งซื้อ ' . ($createdOrder['order_no'] ?? '');
            redirect('/checkout/success');
        } catch (Throwable $e) {
            error_log('Place Order Error: ' . $e->getMessage());
            $_SESSION['flash_error'] = $e->getMessage() ?: 'ไม่สามารถสร้างคำสั่งซื้อได้ กรุณาลองใหม่อีกครั้ง';
            redirect('/checkout');
        }
    }

    public function success(): string
    {
        $order = is_array($_SESSION['last_created_order'] ?? null) ? $_SESSION['last_created_order'] : [];
        $items = is_array($_SESSION['last_created_items'] ?? null) ? $_SESSION['last_created_items'] : [];

        if (empty($items) && !empty($order['id'])) {
            if (!class_exists(DocumentService::class)) {
                $docServiceFile = dirname(__DIR__) . '/Services/DocumentService.php';
                if (is_file($docServiceFile)) {
                    require_once $docServiceFile;
                }
            }
            try {
                $docService = new DocumentService($this->resolvePdo($this->db()));
                $loaded = $docService->loadOrderWithItems((int)$order['id']);
                if (!empty($loaded['items'])) {
                    $items = $loaded['items'];
                }
            } catch (Throwable $e) {
                error_log('[SOT Checkout Success Load Items Error] ' . $e->getMessage());
            }
        }

        return view('Cart::checkout-success', [
            'order'       => $order,
            'items'       => $items,
            'breadcrumbs' => ['หน้าแรก' => '/', 'ตะกร้าสินค้า' => '/cart', 'สั่งซื้อสำเร็จ' => ''],
        ]);
    }
}
<?php
/**
 * ==============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : OrderCheckoutService.php
 * Module       : Module 5 - Order Creation, Snapshot, Learner & Mailer
 * Description  : แปลงตะกร้าเป็นคำสั่งซื้อ ออกเลขที่เอกสารตาม prefix ใน DB
 *                (order / invoice / quotation) รองรับ DB Prefix ทุกตาราง
 *                Snapshot ราคา/ใบกำกับภาษี (โครงสร้างเดียวกับ companies)/
 *                อัตรา VAT & WHT ผูกบริษัทผ่าน <prefix>company_users
 *                บันทึก Log การสร้างคำสั่งซื้อ สร้างบัญชี Learner แบบไม่ซ้ำซ้อน
 *                บันทึกความต้องการอื่นๆ รายบุคคลลง sot_order_attendees
 *                และบันทึกความต้องการพิเศษภาพรวมลง sot_orders
 *                กำหนดสถานะเริ่มต้นตามยอดชำระ และเตรียมส่งอีเมลด้วย PHPMailer
 * ==============================================================================
 */

declare(strict_types=1);

namespace Modules\Cart\Services;

use App\Core\Env;
use InvalidArgumentException;
use PDO;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;
use Throwable;

final class OrderCheckoutService
{
    public const STATUS_PENDING               = 'pending';               // รอการชำระ
    public const STATUS_AWAITING_VERIFICATION = 'awaiting_verification'; // กำลังตรวจสอบ
    public const STATUS_PENDING_APPROVAL      = 'pending_approval';      // รออนุมัติ
    public const STATUS_PAID                  = 'paid';                  // อนุมัติ
    public const STATUS_CANCELLED             = 'cancelled';             // ยกเลิก
    public const STATUS_REFUNDED              = 'refunded';              // คืนเงิน

    private PDO $pdo;
    private array $mailConfig;
    private ?string $tablePrefix = null;
    /** @var array<string, string>|null */
    private ?array $dotEnvCache = null;

    /**
     * @param PDO|object $db รองรับทั้ง PDO โดยตรงและ App\Core\Database
     */
    public function __construct($db, array $mailConfig = [])
    {
        $this->pdo = $this->resolvePdo($db);
        $this->mailConfig = array_merge([
            'is_localhost' => true, // บน localhost ยังไม่ต้องส่งอีเมลจริง
            'from_email'   => 'noreply@sot.local',
            'from_name'    => 'SIAM Online Training (SOT)',
            'smtp_host'    => '127.0.0.1',
            'smtp_port'    => 587,
            'smtp_user'    => '',
            'smtp_pass'    => '',
            'log_dir'      => dirname(__DIR__, 3) . '/storage/logs/mails',
        ], $mailConfig);
    }

    private function resolvePdo($db): PDO
    {
        if ($db instanceof PDO) {
            return $db;
        }

        if (is_object($db)) {
            if (method_exists($db, 'getPdo')) {
                $pdo = $db->getPdo();
                if ($pdo instanceof PDO) {
                    return $pdo;
                }
            }
            if (method_exists($db, 'pdo')) {
                $pdo = $db->pdo();
                if ($pdo instanceof PDO) {
                    return $pdo;
                }
            }
            if (isset($db->pdo) && $db->pdo instanceof PDO) {
                return $db->pdo;
            }

            $ref = new \ReflectionObject($db);
            foreach ($ref->getProperties() as $prop) {
                $prop->setAccessible(true);
                $val = $prop->getValue($db);
                if ($val instanceof PDO) {
                    return $val;
                }
            }
        }

        throw new InvalidArgumentException('ไม่สามารถดึง PDO instance จากฐานข้อมูลได้');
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

    private function resolveTablePrefix(): string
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

        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE '%\\_orders'");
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

        return $this->tablePrefix = 'sot_';
    }

    private function table(string $baseName): string
    {
        $cleanBase = ltrim($baseName, '_');
        $prefix = $this->resolveTablePrefix();

        if ($prefix !== '' && str_starts_with($cleanBase, $prefix)) {
            return $cleanBase;
        }

        return $prefix . $cleanBase;
    }

    /**
     * @return array<string, bool>
     */
    private function getTableColumnsSafe(string $fullTableName): array
    {
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM `{$fullTableName}`");
            $cols = [];
            foreach ($stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $r) {
                if (!empty($r['Field'])) {
                    $cols[(string)$r['Field']] = true;
                }
            }
            return $cols;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param string[] $keys
     */
    private function pickStringFromKeys(array $row, array $keys): string
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $row) && $row[$k] !== null) {
                $v = $row[$k];
                if (is_array($v)) {
                    $flat = [];
                    foreach ($v as $sub) {
                        $s = trim((string)$sub);
                        if ($s !== '') {
                            $flat[] = $s;
                        }
                    }
                    if (!empty($flat)) {
                        return implode(', ', $flat);
                    }
                } else {
                    $s = trim((string)$v);
                    if ($s !== '') {
                        return $s;
                    }
                }
            }
        }
        return '';
    }

    /**
     * @return array<string, bool>
     */
    private function getOrderInvoiceColumnsSafe(): array
    {
        $cols = $this->getTableColumnsSafe($this->table('order_invoices'));
        if (!empty($cols)) {
            return $cols;
        }
        return [
            'tax_type'     => true,
            'tax_id'       => true,
            'company_name' => true,
            'branch'       => true,
            'address'      => true,
        ];
    }

    private function insertOrderCreationLog(
        int $orderId,
        int $buyerUserId,
        string $orderNo,
        string $invoiceNo,
        string $quotationNo,
        string $initialStatus,
        float $grandTotal
    ): void {
        $logsTable = $this->table('order_status_logs');
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO `{$logsTable}` (
                    `order_id`,
                    `action_type`,
                    `from_status`,
                    `to_status`,
                    `new_value`,
                    `reason`,
                    `actor_id`,
                    `actor_role`,
                    `created_at`
                ) VALUES (
                    :order_id,
                    'order_created',
                    NULL,
                    :to_status,
                    :new_value,
                    :reason,
                    :actor_id,
                    'customer',
                    NOW()
                )
            ");
            $stmt->execute([
                ':order_id'  => $orderId,
                ':to_status' => $initialStatus,
                ':new_value' => json_encode([
                    'order_no'     => $orderNo,
                    'invoice_no'   => $invoiceNo,
                    'quotation_no' => $quotationNo,
                    'grand_total'  => $grandTotal,
                ], JSON_UNESCAPED_UNICODE),
                ':reason'    => "ยืนยันคำสั่งซื้อเลขที่ {$orderNo} (ใบแจ้งหนี้ {$invoiceNo}, ใบเสนอราคา {$quotationNo})",
                ':actor_id'  => $buyerUserId,
            ]);
        } catch (Throwable $e) {
            error_log('[SOT insertOrderCreationLog error] ' . $e->getMessage());
        }
    }

    /**
     * แปลงข้อมูลตะกร้า + ฟอร์ม Step 2 เป็นคำสั่งซื้อแบบ Atomic Transaction
     *
     * @param int $buyerUserId รหัสผู้สั่งซื้อที่ Login อยู่
     * @param array $postData ข้อมูลจากฟอร์ม checkout.php
     * @param array $cartItems รายการในตะกร้า แต่ละ item มี course_id, batch_id, rate_tier, unit_price, quantity, attendees[]
     * @param float $vatRate อัตรา VAT (%) เช่น 7.0
     * @return array ข้อมูลคำสั่งซื้อที่สร้างสำเร็จ
     */
    public function createOrderFromCheckout(
        int $buyerUserId,
        array $postData,
        array $cartItems,
        float $vatRate = 7.0
    ): array {
        if ($buyerUserId <= 0) {
            throw new RuntimeException('กรุณาเข้าสู่ระบบก่อนยืนยันคำสั่งซื้อ');
        }
        if (empty($cartItems)) {
            throw new RuntimeException('ไม่มีรายการอบรมในตะกร้า');
        }

        $vatRate = max(0.0, min(100.0, round($vatRate, 2)));
        $sendAttendeeDirectEmail = isset($postData['send_attendee_direct_email']) && (string)$postData['send_attendee_direct_email'] === '1' ? 1 : 0;
        $buyerName  = trim((string)($postData['buyer_name'] ?? ''));
        $buyerEmail = trim((string)($postData['buyer_email'] ?? ''));
        $buyerPhone = trim((string)($postData['buyer_phone'] ?? ''));
        $specialReq = $this->pickStringFromKeys($postData, [
            'special_requirements',
            'special_requirement',
            'other_requirements',
            'other_requirement',
            'requirements',
            'note',
            'remark',
        ]);

        if ($buyerName === '' || $buyerEmail === '' || $buyerPhone === '') {
            throw new InvalidArgumentException('กรุณากรอกข้อมูลผู้ประสานงานให้ครบถ้วน');
        }

        $taxType  = (($postData['tax_type'] ?? 'corporate') === 'personal') ? 'personal' : 'corporate';
        $branch   = trim((string)($postData['branch'] ?? 'สำนักงานใหญ่'));
        $poNumber = trim((string)($postData['po_number'] ?? ''));

        if ($taxType === 'corporate') {
            $docName = trim((string)($postData['company_name'] ?? ''));
            $taxId   = preg_replace('/\D+/', '', (string)($postData['tax_id'] ?? ''));
        } else {
            $docName = trim((string)($postData['personal_name'] ?? $buyerName));
            $taxId   = preg_replace('/\D+/', '', (string)($postData['personal_id_card'] ?? ''));
            $branch  = '';
        }

        $addressLine = trim((string)($postData['address'] ?? ''));
        $province    = trim((string)($postData['province'] ?? ''));
        $amphoe      = trim((string)($postData['amphoe'] ?? ''));
        $district    = trim((string)($postData['district'] ?? ''));
        $zipcode     = trim((string)($postData['zipcode'] ?? ''));

        $fullAddress = $this->composeFullAddress($addressLine, $district, $amphoe, $province, $zipcode);

        $whtRate = max(0.0, min(100.0, round((float)($postData['wht_rate'] ?? 0), 2)));

        $ordersTable        = $this->table('orders');
        $orderInvoicesTable = $this->table('order_invoices');
        $orderItemsTable    = $this->table('order_items');
        $orderAttTable      = $this->table('order_attendees');

        $ordersCols     = $this->getTableColumnsSafe($ordersTable);
        $orderItemsCols = $this->getTableColumnsSafe($orderItemsTable);
        $orderAttCols   = $this->getTableColumnsSafe($orderAttTable);

        $this->pdo->beginTransaction();

        try {
            $yearYY      = date('y');
            $orderNo     = $this->generateSequenceNumber('order', '', $yearYY);
            $invoiceNo   = $this->generateSequenceNumber('invoice', 'IVE-', $yearYY);
            $quotationNo = $this->generateSequenceNumber('quotation', 'QUO-', $yearYY);

            $companyId = $this->upsertCompanyAndLinkUser($buyerUserId, [
                'tax_type'      => $taxType,
                'company_name'  => $docName,
                'branch'        => $branch !== '' ? $branch : 'สำนักงานใหญ่',
                'tax_id'        => $taxId,
                'address'       => $addressLine,
                'province'      => $province,
                'amphoe'        => $amphoe,
                'district'      => $district,
                'zipcode'       => $zipcode,
                'phone'         => $buyerPhone,
                'billing_email' => $buyerEmail,
            ]);

            $totalSubtotal = 0.0;
            $preparedItems = [];

            foreach ($cartItems as $item) {
                $itemArr  = is_array($item) ? $item : [];
                $courseId = (int)($itemArr['course_id'] ?? 0);
                $batchId  = (int)($itemArr['batch_id'] ?? 0);
                $rateTier = (string)($itemArr['rate_tier'] ?? 'normal');
                $attsArr  = is_array($itemArr['attendees'] ?? null) ? $itemArr['attendees'] : [];
                $qty      = !empty($attsArr) ? count($attsArr) : max(1, (int)($itemArr['quantity'] ?? 1));

                $snapshotPrice = $this->resolveCurrentCoursePrice($courseId, $batchId, $rateTier, (float)($itemArr['unit_price'] ?? 0));
                $itemSubtotal  = round($snapshotPrice * $qty, 2);
                $totalSubtotal = round($totalSubtotal + $itemSubtotal, 2);

                $scheduleText = $this->pickStringFromKeys($itemArr, [
                    'schedule_text',
                    'date_text',
                    'schedule_label',
                    'training_schedule',
                    'date_start',
                ]);

                $preparedItems[] = [
                    'course_id'     => $courseId,
                    'batch_id'      => $batchId,
                    'rate_tier'     => $rateTier,
                    'unit_price'    => $snapshotPrice,
                    'quantity'      => $qty,
                    'subtotal'      => $itemSubtotal,
                    'schedule_text' => $scheduleText,
                    'attendees'     => $attsArr,
                ];
            }

            $totalVat   = round($totalSubtotal * ($vatRate / 100.0), 2);
            $totalWht   = round($totalSubtotal * ($whtRate / 100.0), 2);
            $grandTotal = round($totalSubtotal + $totalVat - $totalWht, 2);

            $initialStatus = round($grandTotal, 2) > 0.0
                ? self::STATUS_PENDING
                : self::STATUS_AWAITING_VERIFICATION;

            $orderInsertMap = [
                'order_no'                     => $orderNo,
                'invoice_no'                   => $invoiceNo,
                'quotation_no'                 => $quotationNo,
                'user_id'                      => $buyerUserId,
                'company_id'                   => $companyId,
                'customer_name'                => $buyerName,
                'customer_email'               => $buyerEmail,
                'customer_phone'               => $buyerPhone,
                'send_attendee_direct_email' => $sendAttendeeDirectEmail,
                'total_subtotal'               => $totalSubtotal,
                'vat_rate'                     => $vatRate,
                'total_vat'                    => $totalVat,
                'wht_rate'                     => $whtRate,
                'total_wht'                    => $totalWht,
                'grand_total'                  => $grandTotal,
                'special_requirements'         => $specialReq !== '' ? $specialReq : null,
                'payment_status'               => $initialStatus,
            ];

            $ordColsSql   = [];
            $ordValsSql   = [];
            $ordParamsSql = [];
            foreach ($orderInsertMap as $col => $val) {
                if (empty($ordersCols) || isset($ordersCols[$col])) {
                    $ordColsSql[] = "`{$col}`";
                    $ordValsSql[] = ":{$col}";
                    $ordParamsSql[":{$col}"] = $val;
                }
            }
            $ordColsSql[] = '`created_at`';
            $ordValsSql[] = 'NOW()';

            $stmtOrder = $this->pdo->prepare(
                "INSERT INTO `{$ordersTable}` (" . implode(', ', $ordColsSql) . ") VALUES (" . implode(', ', $ordValsSql) . ")"
            );
            $stmtOrder->execute($ordParamsSql);

            $orderId = (int)$this->pdo->lastInsertId();

            $invCols = $this->getOrderInvoiceColumnsSafe();
            $invPayload = [
                'order_id'      => $orderId,
                'tax_type'      => $taxType,
                'tax_id'        => $taxId !== '' ? $taxId : '',
                'company_name'  => $docName !== '' ? $docName : null,
                'branch'        => $branch !== '' ? $branch : null,
                'po_number'     => $poNumber !== '' ? $poNumber : null,
                'address'       => $addressLine !== '' ? $addressLine : null,
                'province'      => $province !== '' ? $province : null,
                'amphoe'        => $amphoe !== '' ? $amphoe : null,
                'district'      => $district !== '' ? $district : null,
                'zipcode'       => $zipcode !== '' ? $zipcode : null,
                'phone'         => $buyerPhone !== '' ? $buyerPhone : null,
                'billing_email' => $buyerEmail !== '' ? $buyerEmail : null,
            ];
            $insertCols   = ['`order_id`'];
            $insertVals   = [':order_id'];
            $insertParams = [':order_id' => $orderId];
            foreach ($invPayload as $col => $val) {
                if ($col === 'order_id') {
                    continue;
                }
                if (isset($invCols[$col])) {
                    $insertCols[] = "`{$col}`";
                    $insertVals[] = ":{$col}";
                    $insertParams[":{$col}"] = $val;
                }
            }
            $insertCols[] = '`created_at`';
            $insertVals[] = 'NOW()';

            $stmtInvoice = $this->pdo->prepare(
                "INSERT INTO `{$orderInvoicesTable}` (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $insertVals) . ")"
            );
            $stmtInvoice->execute($insertParams);

            $createdLearnerCredentials = [];
            $savedItemsSummary = [];

            foreach ($preparedItems as $pItem) {
                $itemInsertMap = [
                    'order_id'      => $orderId,
                    'course_id'     => $pItem['course_id'],
                    'batch_id'      => $pItem['batch_id'],
                    'rate_tier'     => $pItem['rate_tier'],
                    'unit_price'    => $pItem['unit_price'],
                    'quantity'      => $pItem['quantity'],
                    'subtotal'      => $pItem['subtotal'],
                    'schedule_text' => $pItem['schedule_text'] !== '' ? $pItem['schedule_text'] : null,
                    'date_text'     => $pItem['schedule_text'] !== '' ? $pItem['schedule_text'] : null,
                ];

                $oiColsSql   = [];
                $oiValsSql   = [];
                $oiParamsSql = [];
                foreach ($itemInsertMap as $col => $val) {
                    if (empty($orderItemsCols) || isset($orderItemsCols[$col])) {
                        $oiColsSql[] = "`{$col}`";
                        $oiValsSql[] = ":{$col}";
                        $oiParamsSql[":{$col}"] = $val;
                    }
                }
                $oiColsSql[] = '`created_at`';
                $oiValsSql[] = 'NOW()';

                $stmtItem = $this->pdo->prepare(
                    "INSERT INTO `{$orderItemsTable}` (" . implode(', ', $oiColsSql) . ") VALUES (" . implode(', ', $oiValsSql) . ")"
                );
                $stmtItem->execute($oiParamsSql);
                $orderItemId = (int)$this->pdo->lastInsertId();

                $attendees = $pItem['attendees'];
                if (empty($attendees)) {
                    $attendees = [[
                        'prefix'             => '',
                        'first_name'         => $buyerName,
                        'last_name'          => '',
                        'email'              => $buyerEmail,
                        'phone'              => $buyerPhone,
                        'other_requirements' => '',
                        'is_self'            => 1,
                    ]];
                }

                $savedAttendeesSummary = [];
                foreach ($attendees as $att) {
                    $attArr = is_array($att) ? $att : [];
                    $learnerResult = $this->resolveOrCreateLearnerAndParticipant(
                        $buyerUserId,
                        $companyId,
                        $attArr
                    );

                    $learnerUserId = $learnerResult['user_id'];
                    $participantId = $learnerResult['participant_id'];
                    $pinCode       = $learnerResult['pin_code'];

                    if (!empty($learnerResult['generated_password'])) {
                        $createdLearnerCredentials[] = [
                            'email'         => $learnerResult['email'],
                            'pin_code'      => $pinCode,
                            'first_name'    => $learnerResult['first_name'],
                            'last_name'     => $learnerResult['last_name'],
                            'temp_password' => $learnerResult['generated_password'],
                            'course_id'     => $pItem['course_id'],
                            'batch_id'      => $pItem['batch_id'],
                        ];
                    }

                    $firstName = trim((string)($attArr['first_name'] ?? $learnerResult['first_name']));
                    $lastName  = trim((string)($attArr['last_name'] ?? $learnerResult['last_name']));
                    $attEmail  = trim((string)($attArr['email'] ?? ''));
                    $attPhone  = trim((string)($attArr['phone'] ?? ''));
                    $prefix    = trim((string)($attArr['prefix'] ?? ''));
                    $attOtherReq = $this->pickStringFromKeys($attArr, [
                        'other_requirements',
                        'other_requirement',
                        'other_req',
                        'special_requirements',
                        'special_requirement',
                        'requirements',
                        'requirement',
                        'other_request',
                        'special_request',
                        'note',
                        'remark',
                    ]);
                    $isSelf = !empty($attArr['is_self']) || ($learnerUserId !== null && $learnerUserId === $buyerUserId) ? 1 : 0;

                    $attInsertMap = [
                        'order_item_id'      => $orderItemId,
                        'participant_id'     => $participantId,
                        'user_id'            => $learnerUserId,
                        'prefix'             => $prefix !== '' ? $prefix : null,
                        'first_name'         => $firstName !== '' ? $firstName : $buyerName,
                        'last_name'          => $lastName,
                        'email'              => $attEmail !== '' ? $attEmail : null,
                        'phone'              => $attPhone !== '' ? $attPhone : null,
                        'other_requirements' => $attOtherReq !== '' ? $attOtherReq : null,
                        'is_self_enrollment' => $isSelf,
                        'attendance_status'  => 'pending',
                        'certificate_status' => 'pending',
                    ];

                    $oaColsSql   = [];
                    $oaValsSql   = [];
                    $oaParamsSql = [];
                    foreach ($attInsertMap as $col => $val) {
                        if (empty($orderAttCols) || isset($orderAttCols[$col])) {
                            $oaColsSql[] = "`{$col}`";
                            $oaValsSql[] = ":{$col}";
                            $oaParamsSql[":{$col}"] = $val;
                        }
                    }
                    $oaColsSql[] = '`created_at`';
                    $oaValsSql[] = 'NOW()';

                    $stmtAtt = $this->pdo->prepare(
                        "INSERT INTO `{$orderAttTable}` (" . implode(', ', $oaColsSql) . ") VALUES (" . implode(', ', $oaValsSql) . ")"
                    );
                    $stmtAtt->execute($oaParamsSql);

                    $savedAttendeesSummary[] = [
                        'prefix'             => $prefix,
                        'first_name'         => $firstName !== '' ? $firstName : $buyerName,
                        'last_name'          => $lastName,
                        'email'              => $attEmail,
                        'phone'              => $attPhone,
                        'other_requirements' => $attOtherReq,
                        'pin_code'           => $pinCode,
                    ];
                }

                $savedItemsSummary[] = [
                    'id'            => $orderItemId,
                    'course_id'     => $pItem['course_id'],
                    'batch_id'      => $pItem['batch_id'],
                    'rate_tier'     => $pItem['rate_tier'],
                    'unit_price'    => $pItem['unit_price'],
                    'quantity'      => $pItem['quantity'],
                    'subtotal'      => $pItem['subtotal'],
                    'schedule_text' => $pItem['schedule_text'],
                    'attendees'     => $savedAttendeesSummary,
                ];
            }

            $this->insertOrderCreationLog(
                $orderId,
                $buyerUserId,
                $orderNo,
                $invoiceNo,
                $quotationNo,
                $initialStatus,
                $grandTotal
            );

            $this->pdo->commit();

            foreach ($createdLearnerCredentials as $cred) {
                if (!empty($cred['email'])) {
                    $this->sendLearnerAccountEmail($orderNo, $cred);
                }
            }

            return [
                'order_id'             => $orderId,
                'order_no'             => $orderNo,
                'invoice_no'           => $invoiceNo,
                'quotation_no'         => $quotationNo,
                'payment_status'       => $initialStatus,
                'total_subtotal'       => $totalSubtotal,
                'vat_rate'             => $vatRate,
                'total_vat'            => $totalVat,
                'wht_rate'             => $whtRate,
                'total_wht'            => $totalWht,
                'grand_total'          => $grandTotal,
                'full_address'         => $fullAddress,
                'special_requirements' => $specialReq,
                'items'                => $savedItemsSummary,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    private function generateSequenceNumber(string $docType, string $defaultPrefix, string $yearYY): string
    {
        $seqTable = $this->table('doc_sequences');

        $stmt = $this->pdo->prepare("
            SELECT `id`, `prefix`, `last_number`
            FROM `{$seqTable}`
            WHERE `doc_type` = :doc_type AND `year_yy` = :year_yy
            FOR UPDATE
        ");
        $stmt->execute([
            ':doc_type' => $docType,
            ':year_yy'  => $yearYY,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $nextNum = (int)$row['last_number'] + 1;
            $usePrefix = array_key_exists('prefix', $row) && $row['prefix'] !== null
                ? (string)$row['prefix']
                : $defaultPrefix;

            $upd = $this->pdo->prepare("
                UPDATE `{$seqTable}`
                SET `last_number` = :last_number,
                    `updated_at`  = NOW()
                WHERE `id` = :id
            ");
            $upd->execute([
                ':last_number' => $nextNum,
                ':id'          => (int)$row['id'],
            ]);
        } else {
            $prevStmt = $this->pdo->prepare("
                SELECT `prefix`
                FROM `{$seqTable}`
                WHERE `doc_type` = :doc_type
                ORDER BY `id` DESC
                LIMIT 1
            ");
            $prevStmt->execute([':doc_type' => $docType]);
            $prevPrefix = $prevStmt->fetchColumn();
            $usePrefix = ($prevPrefix !== false && $prevPrefix !== null)
                ? (string)$prevPrefix
                : $defaultPrefix;

            $nextNum = 1;
            $ins = $this->pdo->prepare("
                INSERT INTO `{$seqTable}` (`doc_type`, `prefix`, `year_yy`, `last_number`, `updated_at`)
                VALUES (:doc_type, :prefix, :year_yy, :last_number, NOW())
            ");
            $ins->execute([
                ':doc_type'    => $docType,
                ':prefix'      => $usePrefix,
                ':year_yy'     => $yearYY,
                ':last_number' => $nextNum,
            ]);
        }

        $auto4 = str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
        return $usePrefix . $yearYY . $auto4;
    }

    private function upsertCompanyAndLinkUser(int $buyerUserId, array $compData): ?int
    {
        if ($compData['tax_type'] !== 'corporate' || $compData['company_name'] === '') {
            return null;
        }

        $companiesTable    = $this->table('companies');
        $companyUsersTable = $this->table('company_users');
        $companyId = null;

        if ($compData['tax_id'] !== '') {
            $stmt = $this->pdo->prepare("
                SELECT `id`
                FROM `{$companiesTable}`
                WHERE `tax_id` = :tax_id AND COALESCE(`branch`, '') = :branch
                LIMIT 1
            ");
            $stmt->execute([
                ':tax_id' => $compData['tax_id'],
                ':branch' => $compData['branch'],
            ]);
            $foundId = $stmt->fetchColumn();
            if ($foundId !== false) {
                $companyId = (int)$foundId;
            }
        }

        if ($companyId === null) {
            $stmt = $this->pdo->prepare("
                SELECT `id`
                FROM `{$companiesTable}`
                WHERE `company_name` = :company_name AND COALESCE(`branch`, '') = :branch
                LIMIT 1
            ");
            $stmt->execute([
                ':company_name' => $compData['company_name'],
                ':branch'       => $compData['branch'],
            ]);
            $foundId = $stmt->fetchColumn();
            if ($foundId !== false) {
                $companyId = (int)$foundId;
            }
        }

        if ($companyId !== null) {
            $upd = $this->pdo->prepare("
                UPDATE `{$companiesTable}`
                SET `tax_type`      = :tax_type,
                    `company_name`  = :company_name,
                    `branch`        = :branch,
                    `tax_id`        = COALESCE(NULLIF(:tax_id, ''), `tax_id`),
                    `address`       = COALESCE(NULLIF(:address, ''), `address`),
                    `province`      = COALESCE(NULLIF(:province, ''), `province`),
                    `amphoe`        = COALESCE(NULLIF(:amphoe, ''), `amphoe`),
                    `district`      = COALESCE(NULLIF(:district, ''), `district`),
                    `zipcode`       = COALESCE(NULLIF(:zipcode, ''), `zipcode`),
                    `phone`         = COALESCE(NULLIF(:phone, ''), `phone`),
                    `billing_email` = COALESCE(NULLIF(:billing_email, ''), `billing_email`)
                WHERE `id` = :id
            ");
            $upd->execute([
                ':tax_type'      => $compData['tax_type'],
                ':company_name'  => $compData['company_name'],
                ':branch'        => $compData['branch'],
                ':tax_id'        => $compData['tax_id'],
                ':address'       => $compData['address'],
                ':province'      => $compData['province'],
                ':amphoe'        => $compData['amphoe'],
                ':district'      => $compData['district'],
                ':zipcode'       => $compData['zipcode'],
                ':phone'         => $compData['phone'],
                ':billing_email' => $compData['billing_email'],
                ':id'            => $companyId,
            ]);
        } else {
            $ins = $this->pdo->prepare("
                INSERT INTO `{$companiesTable}` (
                    `tax_type`, `company_name`, `branch`, `tax_id`,
                    `address`, `province`, `amphoe`, `district`, `zipcode`,
                    `phone`, `billing_email`, `created_at`
                ) VALUES (
                    :tax_type, :company_name, :branch, :tax_id,
                    :address, :province, :amphoe, :district, :zipcode,
                    :phone, :billing_email, NOW()
                )
            ");
            $ins->execute([
                ':tax_type'      => $compData['tax_type'],
                ':company_name'  => $compData['company_name'],
                ':branch'        => $compData['branch'],
                ':tax_id'        => $compData['tax_id'] !== '' ? $compData['tax_id'] : null,
                ':address'       => $compData['address'] !== '' ? $compData['address'] : null,
                ':province'      => $compData['province'] !== '' ? $compData['province'] : null,
                ':amphoe'        => $compData['amphoe'] !== '' ? $compData['amphoe'] : null,
                ':district'      => $compData['district'] !== '' ? $compData['district'] : null,
                ':zipcode'       => $compData['zipcode'] !== '' ? $compData['zipcode'] : null,
                ':phone'         => $compData['phone'] !== '' ? $compData['phone'] : null,
                ':billing_email' => $compData['billing_email'] !== '' ? $compData['billing_email'] : null,
            ]);
            $companyId = (int)$this->pdo->lastInsertId();
        }

        $link = $this->pdo->prepare("
            INSERT IGNORE INTO `{$companyUsersTable}` (`company_id`, `user_id`, `is_default`, `created_at`)
            VALUES (:company_id, :user_id, 1, NOW())
        ");
        $link->execute([
            ':company_id' => $companyId,
            ':user_id'    => $buyerUserId,
        ]);

        return $companyId;
    }

    private function resolveOrCreateLearnerAndParticipant(
        int $payerUserId,
        ?int $companyId,
        array $att
    ): array {
        $usersTable        = $this->table('users');
        $participantsTable = $this->table('participants');
        $partCols          = $this->getTableColumnsSafe($participantsTable);

        $email     = strtolower(trim((string)($att['email'] ?? '')));
        $firstName = trim((string)($att['first_name'] ?? ''));
        $lastName  = trim((string)($att['last_name'] ?? ''));
        $phone     = trim((string)($att['phone'] ?? ''));
        $prefix    = trim((string)($att['prefix'] ?? ''));
        $idCard    = preg_replace('/\D+/', '', $this->pickStringFromKeys($att, ['id_card', 'citizen_id', 'national_id']));

        $learnerUserId     = null;
        $generatedPassword = null;

        if ($email !== '') {
            $stmtUser = $this->pdo->prepare("
                SELECT `id`, `firstname`, `lastname`, `password_locked`
                FROM `{$usersTable}`
                WHERE LOWER(`email`) = :email
                LIMIT 1
            ");
            $stmtUser->execute([':email' => $email]);
            $existingUser = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if ($existingUser) {
                $learnerUserId = (int)$existingUser['id'];
                if ($firstName === '') {
                    $firstName = (string)$existingUser['firstname'];
                }
                if ($lastName === '') {
                    $lastName = (string)$existingUser['lastname'];
                }
            } else {
                $generatedPassword = $this->generateRandomPassword(10);
                $passwordHash      = password_hash($generatedPassword, PASSWORD_DEFAULT);

                $insUser = $this->pdo->prepare("
                    INSERT INTO `{$usersTable}` (
                        `prefix`, `firstname`, `lastname`, `email`, `phone`,
                        `id_card`, `password`, `password_locked`, `created_by_order`, `role`, `created_at`
                    ) VALUES (
                        :prefix, :firstname, :lastname, :email, :phone,
                        :id_card, :password, 0, 1, 'learner', NOW()
                    )
                ");
                $insUser->execute([
                    ':prefix'    => $prefix !== '' ? $prefix : null,
                    ':firstname' => $firstName !== '' ? $firstName : 'ผู้เข้าอบรม',
                    ':lastname'  => $lastName,
                    ':email'     => $email,
                    ':phone'     => $phone !== '' ? $phone : null,
                    ':id_card'   => $idCard !== '' ? $idCard : null,
                    ':password'  => $passwordHash,
                ]);
                $learnerUserId = (int)$this->pdo->lastInsertId();
            }
        }

        $participantId = null;
        $pinCode       = null;

        if ($learnerUserId !== null) {
            $stmtPart = $this->pdo->prepare("
                SELECT `id`, `pin_code`
                FROM `{$participantsTable}`
                WHERE `learner_user_id` = :learner_user_id
                LIMIT 1
            ");
            $stmtPart->execute([':learner_user_id' => $learnerUserId]);
            $partRow = $stmtPart->fetch(PDO::FETCH_ASSOC);
            if ($partRow) {
                $participantId = (int)$partRow['id'];
                $pinCode       = (string)$partRow['pin_code'];
            }
        }

        if ($participantId === null && $email !== '') {
            $stmtPart = $this->pdo->prepare("
                SELECT `id`, `pin_code`
                FROM `{$participantsTable}`
                WHERE LOWER(`email`) = :email
                LIMIT 1
            ");
            $stmtPart->execute([':email' => $email]);
            $partRow = $stmtPart->fetch(PDO::FETCH_ASSOC);
            if ($partRow) {
                $participantId = (int)$partRow['id'];
                $pinCode       = (string)$partRow['pin_code'];
                if ($learnerUserId !== null) {
                    $this->pdo->prepare("UPDATE `{$participantsTable}` SET `learner_user_id` = :uid WHERE `id` = :id")
                        ->execute([':uid' => $learnerUserId, ':id' => $participantId]);
                }
            }
        }

        if ($participantId === null && $firstName !== '') {
            $stmtPart = $this->pdo->prepare("
                SELECT `id`, `pin_code`
                FROM `{$participantsTable}`
                WHERE `first_name` = :first_name
                  AND `last_name` = :last_name
                  AND COALESCE(`company_id`, 0) = COALESCE(:company_id, 0)
                LIMIT 1
            ");
            $stmtPart->execute([
                ':first_name' => $firstName,
                ':last_name'  => $lastName,
                ':company_id' => $companyId,
            ]);
            $partRow = $stmtPart->fetch(PDO::FETCH_ASSOC);
            if ($partRow) {
                $participantId = (int)$partRow['id'];
                $pinCode       = (string)$partRow['pin_code'];
            }
        }

        if ($participantId === null) {
            $pinCode = $this->generateUniquePinCode7();
            $partInsertMap = [
                'company_id'      => $companyId,
                'user_id'         => $payerUserId,
                'learner_user_id' => $learnerUserId,
                'prefix_name'     => $prefix !== '' ? $prefix : null,
                'first_name'      => $firstName !== '' ? $firstName : 'ผู้เข้าอบรม',
                'last_name'       => $lastName,
                'id_card'         => $idCard !== '' ? $idCard : null,
                'email'           => $email !== '' ? $email : null,
                'phone'           => $phone !== '' ? $phone : null,
                'pin_code'        => $pinCode,
            ];

            $pColsSql   = [];
            $pValsSql   = [];
            $pParamsSql = [];
            foreach ($partInsertMap as $col => $val) {
                if (empty($partCols) || isset($partCols[$col])) {
                    $pColsSql[] = "`{$col}`";
                    $pValsSql[] = ":{$col}";
                    $pParamsSql[":{$col}"] = $val;
                }
            }
            $pColsSql[] = '`created_at`';
            $pValsSql[] = 'NOW()';

            $insPart = $this->pdo->prepare(
                "INSERT INTO `{$participantsTable}` (" . implode(', ', $pColsSql) . ") VALUES (" . implode(', ', $pValsSql) . ")"
            );
            $insPart->execute($pParamsSql);
            $participantId = (int)$this->pdo->lastInsertId();
        } elseif (!empty($partCols) && $idCard !== '' && isset($partCols['id_card'])) {
            $this->pdo->prepare("UPDATE `{$participantsTable}` SET `id_card` = :id_card WHERE `id` = :id")
                ->execute([':id_card' => $idCard, ':id' => $participantId]);
        }

        return [
            'user_id'            => $learnerUserId,
            'participant_id'     => $participantId,
            'pin_code'           => $pinCode,
            'email'              => $email,
            'first_name'         => $firstName,
            'last_name'          => $lastName,
            'generated_password' => $generatedPassword,
        ];
    }

    private function upsertEnrollmentRecord(
        int $orderId,
        int $courseId,
        int $batchId,
        int $participantId,
        ?int $learnerUserId,
        int $payerUserId,
        string $orderStatus
    ): void {
        $enrollmentsTable = $this->table('enrollments');

        $stmt = $this->pdo->prepare("
            SELECT `id`
            FROM `{$enrollmentsTable}`
            WHERE `course_id` = :course_id
              AND `batch_id` = :batch_id
              AND `participant_id` = :participant_id
            LIMIT 1
        ");
        $stmt->execute([
            ':course_id'      => $courseId,
            ':batch_id'       => $batchId,
            ':participant_id' => $participantId,
        ]);
        $existingId = $stmt->fetchColumn();

        if ($existingId !== false) {
            $upd = $this->pdo->prepare("
                UPDATE `{$enrollmentsTable}`
                SET `order_id`        = :order_id,
                    `learner_user_id` = COALESCE(:learner_user_id, `learner_user_id`),
                    `payer_user_id`   = :payer_user_id,
                    `payment_status`  = :payment_status
                WHERE `id` = :id
            ");
            $upd->execute([
                ':order_id'        => $orderId,
                ':learner_user_id' => $learnerUserId,
                ':payer_user_id'   => $payerUserId,
                ':payment_status'  => $orderStatus,
                ':id'              => (int)$existingId,
            ]);
        } else {
            $ins = $this->pdo->prepare("
                INSERT INTO `{$enrollmentsTable}` (
                    `order_id`, `course_id`, `batch_id`, `participant_id`,
                    `learner_user_id`, `payer_user_id`, `payment_status`,
                    `attendance_status`, `participation_status`, `created_at`
                ) VALUES (
                    :order_id, :course_id, :batch_id, :participant_id,
                    :learner_user_id, :payer_user_id, :payment_status,
                    'enrolled', 'pending', NOW()
                )
            ");
            $ins->execute([
                ':order_id'        => $orderId,
                ':course_id'       => $courseId,
                ':batch_id'        => $batchId,
                ':participant_id'  => $participantId,
                ':learner_user_id' => $learnerUserId,
                ':payer_user_id'   => $payerUserId,
                ':payment_status'  => $orderStatus,
            ]);
        }
    }

    private function sendLearnerAccountEmail(string $orderNo, array $cred): void
    {
        $displayOrderNo = trim($orderNo);
        $subject = "บัญชีผู้เข้าอบรมระบบ SOT สำหรับคำสั่งซื้อ {$displayOrderNo}";
        $body    = "สวัสดีคุณ {$cred['first_name']} {$cred['last_name']}\n"
                 . "เลขที่คำสั่งซื้อ: {$displayOrderNo}\n"
                 . "อีเมลเข้าสู่ระบบ: {$cred['email']}\n"
                 . "รหัสผ่านชั่วคราว: {$cred['temp_password']}\n"
                 . "รหัส PIN ผู้เข้าอบรม: {$cred['pin_code']}\n";

        if (!empty($this->mailConfig['is_localhost'])) {
            $logDir = (string)$this->mailConfig['log_dir'];
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0775, true);
            }
            $entry = "[" . date('Y-m-d H:i:s') . "] TO: {$cred['email']} | SUBJECT: {$subject}\n{$body}\n----------------------------------------\n";
            @file_put_contents($logDir . '/phpmailer_localhost.log', $entry, FILE_APPEND);
            return;
        }

        if (!class_exists(PHPMailer::class)) {
            return;
        }

        try {
            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = (string)$this->mailConfig['smtp_host'];
            $mail->Port       = (int)$this->mailConfig['smtp_port'];
            $mail->CharSet    = 'UTF-8';
            $mail->SMTPAuth   = !empty($this->mailConfig['smtp_user']);
            $mail->Username   = (string)$this->mailConfig['smtp_user'];
            $mail->Password   = (string)$this->mailConfig['smtp_pass'];
            $mail->setFrom((string)$this->mailConfig['from_email'], (string)$this->mailConfig['from_name']);
            $mail->addAddress((string)$cred['email'], trim($cred['first_name'] . ' ' . $cred['last_name']));
            $mail->Subject    = $subject;
            $mail->Body       = $body;
            $mail->send();
        } catch (Exception $e) {
            // ข้ามหากส่งอีเมลไม่สำเร็จ
        }
    }

    private function resolveCurrentCoursePrice(int $courseId, int $batchId, string $rateTier, float $fallbackPrice): float
    {
        return max(0.0, round($fallbackPrice, 2));
    }

    private function generateRandomPassword(int $length = 10): string
    {
        $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
        $max   = strlen($chars) - 1;
        $pass  = '';
        for ($i = 0; $i < $length; $i++) {
            $pass .= $chars[random_int(0, $max)];
        }
        return $pass;
    }

    private function generateUniquePinCode7(): string
    {
        $participantsTable = $this->table('participants');

        do {
            $pin = str_pad((string)random_int(0, 9999999), 7, '0', STR_PAD_LEFT);
            $stmt = $this->pdo->prepare("SELECT 1 FROM `{$participantsTable}` WHERE `pin_code` = :pin LIMIT 1");
            $stmt->execute([':pin' => $pin]);
        } while ($stmt->fetchColumn() !== false);

        return $pin;
    }

    public static function isBangkokProvince(string $province): bool
    {
        $p = trim($province);
        if ($p === '') {
            return false;
        }
        return str_contains($p, 'กรุงเทพ') || mb_strtolower($p, 'UTF-8') === 'bangkok';
    }

    public static function formatThaiAddress(
        string $address,
        string $district,
        string $amphoe,
        string $province,
        string $zipcode = ''
    ): string {
        $isBkk = self::isBangkokProvince($province);
        $parts = [];

        $addr = trim($address);
        if ($addr !== '') {
            $parts[] = $addr;
        }

        $dist = trim($district);
        if ($dist !== '') {
            $parts[] = $isBkk ? ('แขวง' . $dist) : ('ต.' . $dist);
        }

        $amp = trim($amphoe);
        if ($amp !== '') {
            $parts[] = $isBkk ? ('เขต' . $amp) : ('อ.' . $amp);
        }

        $prov = trim($province);
        if ($prov !== '') {
            $parts[] = $isBkk ? $prov : ('จ.' . $prov);
        }

        $zip = trim($zipcode);
        if ($zip !== '') {
            $parts[] = $zip;
        }

        return implode(' ', $parts);
    }

    private function composeFullAddress(
        string $address,
        string $district,
        string $amphoe,
        string $province,
        string $zipcode
    ): string {
        return self::formatThaiAddress($address, $district, $amphoe, $province, $zipcode);
    }
}
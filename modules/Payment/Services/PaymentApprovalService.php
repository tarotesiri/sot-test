<?php
/**
 * ==============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : PaymentApprovalService.php
 * Module       : Module 7 - Payment & Approval Workflow (Phase 1)
 * Description  : State Machine สถานะ Order / Enrollment (6 ค่ามาตรฐาน)
 *                อัปโหลดสลิปแจ้งชำระโดยไม่ติดเงื่อนไขวันครบกำหนด
 *                ยืนยันสถานะการชำระเงิน ("ชำระเงินแล้ว") แยกจากการอนุมัติรายรุ่น
 *                อนุมัติรุ่นได้ทั้งสถานะ pending_approval และ paid พร้อมเปิดสิทธิ์เรียน
 *                บันทึกประวัติการเปลี่ยนสถานะทุกครั้ง
 *                และตรวจสิทธิ์การเข้าเรียน ทำข้อสอบ และออกใบเซอร์
 * ==============================================================================
 */

declare(strict_types=1);

namespace Modules\Payment\Services;

use App\Core\Env;
use InvalidArgumentException;
use PDO;
use RuntimeException;
use Throwable;

final class PaymentApprovalService
{
    public const STATUS_PENDING               = 'pending';               // รอการชำระ
    public const STATUS_AWAITING_VERIFICATION = 'awaiting_verification'; // กำลังตรวจสอบ
    public const STATUS_PENDING_APPROVAL      = 'pending_approval';      // รออนุมัติ
    public const STATUS_PAID                  = 'paid';                  // ชำระเงินแล้ว / อนุมัติ
    public const STATUS_CANCELLED             = 'cancelled';             // ยกเลิก
    public const STATUS_REFUNDED              = 'refunded';              // คืนเงิน

    public const ALL_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_AWAITING_VERIFICATION,
        self::STATUS_PENDING_APPROVAL,
        self::STATUS_PAID,
        self::STATUS_CANCELLED,
        self::STATUS_REFUNDED,
    ];

    public const STATUS_LABELS = [
        self::STATUS_PENDING               => 'รอการชำระ',
        self::STATUS_AWAITING_VERIFICATION => 'กำลังตรวจสอบ',
        self::STATUS_PENDING_APPROVAL      => 'รออนุมัติ',
        self::STATUS_PAID                  => 'อนุมัติ',
        self::STATUS_CANCELLED             => 'ยกเลิก',
        self::STATUS_REFUNDED              => 'คืนเงิน',
    ];

    public const PAYMENT_STATUS_LABELS = [
        self::STATUS_PENDING               => 'รอการชำระ',
        self::STATUS_AWAITING_VERIFICATION => 'กำลังตรวจสอบ',
        self::STATUS_PENDING_APPROVAL      => 'รออนุมัติ',
        self::STATUS_PAID                  => 'ชำระเงินแล้ว',
        self::STATUS_CANCELLED             => 'ยกเลิก',
        self::STATUS_REFUNDED              => 'คืนเงิน',
    ];

    private PDO $pdo;
    private ?string $tablePrefix = null;
    /** @var array<string, string>|null */
    private ?array $dotEnvCache = null;

    /**
     * @param PDO|object $db รองรับทั้ง PDO โดยตรงและ App\Core\Database
     */
    public function __construct($db)
    {
        $this->pdo = $this->resolvePdo($db);
    }

    public static function isValidStatus(string $status): bool
    {
        return in_array(trim($status), self::ALL_STATUSES, true);
    }

    public static function statusLabel(string $status): string
    {
        $key = trim($status);
        return self::STATUS_LABELS[$key] ?? $key;
    }

    public static function paymentStatusLabel(string $status): string
    {
        $key = trim($status);
        return self::PAYMENT_STATUS_LABELS[$key] ?? self::statusLabel($key);
    }

    /**
     * อนุมัติรุ่นได้ทั้งเมื่อคำสั่งซื้ออยู่ในสถานะ 'pending_approval' (รออนุมัติ) และ 'paid' (ชำระเงินแล้ว)
     */
    public static function canApproveBatchForOrder(string $orderPaymentStatus, float $grandTotal): bool
    {
        $st = trim($orderPaymentStatus);
        if (in_array($st, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true)) {
            return false;
        }
        return in_array($st, [self::STATUS_PAID, self::STATUS_PENDING_APPROVAL], true);
    }

    private function beginTx(): bool
    {
        if ($this->pdo->inTransaction()) {
            return false;
        }
        $this->pdo->beginTransaction();
        return true;
    }

    private function commitTx(bool $ownsTx): void
    {
        if ($ownsTx && $this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    private function rollbackTx(bool $ownsTx): void
    {
        if ($ownsTx && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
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

    private function getTableColumns(string $tableName): array
    {
        static $cache = [];
        if (isset($cache[$tableName])) {
            return $cache[$tableName];
        }
        $cols = [];
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM `{$tableName}`");
            if ($stmt) {
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
                    if (!empty($col['Field'])) {
                        $cols[(string)$col['Field']] = true;
                    }
                }
            }
        } catch (Throwable $e) {
            // ข้ามหากคิวรีคอลัมน์ไม่ได้
        }
        return $cache[$tableName] = $cols;
    }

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
                // ข้าม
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
            // ข้าม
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

    public function isApprovedStatus(?string $status): bool
    {
        return trim((string)$status) === self::STATUS_PAID;
    }

    public function evaluateAccessPermissions(array $enrollmentData, array $extraOptions = []): array
    {
        $status         = trim((string)($enrollmentData['payment_status'] ?? $enrollmentData['order_payment_status'] ?? self::STATUS_PENDING));
        $enrStatus      = strtolower(trim((string)($enrollmentData['status'] ?? '')));
        $batchAppStatus = strtolower(trim((string)($enrollmentData['batch_approval_status'] ?? '')));
        $label          = self::statusLabel($status);

        $isRevoked = in_array($status, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true)
            || in_array($enrStatus, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true);

        // เปิดสิทธิ์เมื่อสถานะชำระเงินเป็น paid หรือรุ่นได้รับอนุมัติแล้ว (รองรับทั้ง pending_approval และ paid)
        $isApproved = !$isRevoked && (
            $this->isApprovedStatus($status)
            || ($batchAppStatus === 'approved' && ($enrStatus === '' || $enrStatus === 'active'))
        );

        if (!$isApproved) {
            $reasonMap = [
                self::STATUS_PENDING               => ['pending_payment', 'กรุณาชำระเงินและแจ้งโอนเงินเพื่อรอการตรวจสอบก่อนเข้าเรียน ทำข้อสอบ และรับใบประกาศนียบัตร'],
                self::STATUS_AWAITING_VERIFICATION => ['awaiting_verification', 'รายการอยู่ระหว่างการตรวจสอบข้อมูล/หลักฐานการชำระเงิน ยังไม่สามารถเข้าเรียน ทำข้อสอบ หรือรับใบประกาศนียบัตรได้'],
                self::STATUS_PENDING_APPROVAL      => ['pending_approval', 'รายการอยู่ระหว่างรออนุมัติจากเจ้าหน้าที่ ยังไม่สามารถเข้าเรียน ทำข้อสอบ หรือรับใบประกาศนียบัตรได้'],
                self::STATUS_CANCELLED             => ['cancelled', 'รายการนี้ถูกยกเลิกแล้ว สิทธิ์การเข้าเรียน ทำข้อสอบ และรับใบประกาศนียบัตรถูกระงับ'],
                self::STATUS_REFUNDED              => ['refunded', 'รายการนี้ดำเนินการคืนเงินแล้ว สิทธิ์การเข้าเรียน ทำข้อสอบ และรับใบประกาศนียบัตรถูกระงับ'],
            ];
            [$code, $msg] = $reasonMap[$status] ?? ['status_not_approved', 'สถานะปัจจุบัน (' . $label . ') ยังไม่ได้รับการอนุมัติ'];

            return [
                'status'                => $status,
                'status_label'          => $label,
                'is_approved'           => false,
                'can_access_course'     => false,
                'can_take_exam'         => false,
                'can_issue_certificate' => false,
                'reason_code'           => $code,
                'reason_message'        => $msg,
            ];
        }

        $examUnlocked        = array_key_exists('exam_unlocked', $extraOptions) ? (bool)$extraOptions['exam_unlocked'] : true;
        $certificateEligible = array_key_exists('certificate_eligible', $extraOptions) ? (bool)$extraOptions['certificate_eligible'] : true;

        return [
            'status'                => $status,
            'status_label'          => $label,
            'is_approved'           => true,
            'can_access_course'     => true,
            'can_take_exam'         => $examUnlocked,
            'can_issue_certificate' => $certificateEligible,
            'reason_code'           => 'approved',
            'reason_message'        => 'อนุมัติสิทธิ์เรียบร้อยแล้ว สามารถเข้าใช้งานได้ตามเงื่อนไขหลักสูตร',
        ];
    }

    public function getEnrollmentAccessById(int $enrollmentId, array $extraOptions = []): array
    {
        if ($enrollmentId <= 0) {
            return $this->evaluateAccessPermissions(['payment_status' => self::STATUS_CANCELLED], $extraOptions);
        }

        $enrollmentsTable = $this->table('enrollments');
        $ordersTable      = $this->table('orders');
        $orderItemsTable  = $this->table('order_items');

        $stmt = $this->pdo->prepare("
            SELECT e.*,
                   o.`payment_status` AS `order_payment_status`,
                   oi.`batch_approval_status`
            FROM `{$enrollmentsTable}` e
            LEFT JOIN `{$ordersTable}` o ON o.`id` = e.`order_id`
            LEFT JOIN `{$orderItemsTable}` oi
              ON oi.`order_id`  = e.`order_id`
             AND oi.`course_id` = e.`course_id`
             AND oi.`batch_id`  = e.`batch_id`
            WHERE e.`id` = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $enrollmentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return $this->evaluateAccessPermissions(['payment_status' => self::STATUS_CANCELLED], $extraOptions);
        }

        $effectiveStatus = trim((string)($row['payment_status'] ?? ''));
        if ($effectiveStatus === '') {
            $effectiveStatus = trim((string)($row['order_payment_status'] ?? self::STATUS_PENDING));
        }

        $row['payment_status'] = $effectiveStatus;
        return $this->evaluateAccessPermissions($row, $extraOptions);
    }

    /**
     * ผูก/ซิงก์สิทธิ์ผู้เข้าอบรมในรุ่นที่อนุมัติลงตาราง enrollments แบบไม่ซ้ำซ้อน (idempotent)
     *
     * @param array<int, array<string, mixed>> $attendees
     */
    private function syncBatchEnrollments(
        int $orderId,
        int $orderItemId,
        int $courseId,
        int $batchId,
        string $orderPaymentStatus,
        ?int $payerUserId,
        array $attendees
    ): int {
        $enrollmentsTable = $this->table('enrollments');
        $enrCols = $this->getTableColumns($enrollmentsTable);
        if ($enrCols === [] || $courseId <= 0) {
            return 0;
        }

        $syncedCount = 0;
        $targetEnrPayStatus = $this->isApprovedStatus($orderPaymentStatus)
            ? self::STATUS_PAID
            : (self::isValidStatus($orderPaymentStatus) ? $orderPaymentStatus : self::STATUS_PENDING_APPROVAL);

        $whereExisting = ["`order_id` = :oid"];
        $paramsExisting = [':oid' => $orderId];
        if (isset($enrCols['order_item_id']) && $orderItemId > 0) {
            $whereExisting[] = "(`order_item_id` = :oiid OR (:bid > 0 AND `batch_id` = :bid))";
            $paramsExisting[':oiid'] = $orderItemId;
            $paramsExisting[':bid']  = $batchId;
        } elseif ($batchId > 0 && isset($enrCols['batch_id'])) {
            $whereExisting[] = "`batch_id` = :bid";
            $paramsExisting[':bid'] = $batchId;
        }

        $setParts = [];
        $updParams = $paramsExisting;
        if (isset($enrCols['payment_status'])) {
            $setParts[] = "`payment_status` = :target_st";
            $updParams[':target_st'] = $targetEnrPayStatus;
        }
        if (isset($enrCols['status'])) {
            $setParts[] = "`status` = 'active'";
        }
        if (isset($enrCols['attendance_status'])) {
            $setParts[] = "`attendance_status` = CASE WHEN COALESCE(`attendance_status`, '') = '' THEN 'enrolled' ELSE `attendance_status` END";
        }
        if (isset($enrCols['participation_status'])) {
            $setParts[] = "`participation_status` = CASE WHEN COALESCE(`participation_status`, '') = '' THEN 'pending' ELSE `participation_status` END";
        }
        if (isset($enrCols['updated_at'])) {
            $setParts[] = "`updated_at` = NOW()";
        }
        if ($setParts !== []) {
            $updSql = "UPDATE `{$enrollmentsTable}` SET " . implode(', ', $setParts)
                . " WHERE " . implode(' AND ', $whereExisting);
            $stmtUpd = $this->pdo->prepare($updSql);
            $stmtUpd->execute($updParams);
            $syncedCount += $stmtUpd->rowCount();
        }

        foreach ($attendees as $att) {
            $participantId = isset($att['participant_id']) && (int)$att['participant_id'] > 0 ? (int)$att['participant_id'] : 0;
            $learnerUserId = isset($att['user_id']) && (int)$att['user_id'] > 0 ? (int)$att['user_id'] : 0;

            if ($participantId <= 0) {
                continue;
            }

            $dupConds = ["`course_id` = :cid", "`participant_id` = :pid"];
            $dupParams = [':cid' => $courseId, ':pid' => $participantId];
            if ($batchId > 0 && isset($enrCols['batch_id'])) {
                $dupConds[] = "`batch_id` = :bid";
                $dupParams[':bid'] = $batchId;
            }

            $stmtChk = $this->pdo->prepare(
                "SELECT `id` FROM `{$enrollmentsTable}` WHERE " . implode(' AND ', $dupConds) . " LIMIT 1"
            );
            $stmtChk->execute($dupParams);
            $existingId = $stmtChk->fetchColumn();

            if ($existingId !== false) {
                $reSet = [];
                $reParams = [':eid' => (int)$existingId];
                if (isset($enrCols['order_id'])) {
                    $reSet[] = "`order_id` = :oid";
                    $reParams[':oid'] = $orderId;
                }
                if (isset($enrCols['order_item_id']) && $orderItemId > 0) {
                    $reSet[] = "`order_item_id` = :oiid";
                    $reParams[':oiid'] = $orderItemId;
                }
                if ($learnerUserId > 0 && isset($enrCols['learner_user_id'])) {
                    $reSet[] = "`learner_user_id` = :luid";
                    $reParams[':luid'] = $learnerUserId;
                }
                if (($payerUserId ?? 0) > 0 && isset($enrCols['payer_user_id'])) {
                    $reSet[] = "`payer_user_id` = :puid";
                    $reParams[':puid'] = $payerUserId;
                }
                if (isset($enrCols['payment_status'])) {
                    $reSet[] = "`payment_status` = :pay_st";
                    $reParams[':pay_st'] = $targetEnrPayStatus;
                }
                if (isset($enrCols['status'])) {
                    $reSet[] = "`status` = 'active'";
                }
                if (isset($enrCols['updated_at'])) {
                    $reSet[] = "`updated_at` = NOW()";
                }
                if ($reSet !== []) {
                    $this->pdo->prepare(
                        "UPDATE `{$enrollmentsTable}` SET " . implode(', ', $reSet) . " WHERE `id` = :eid"
                    )->execute($reParams);
                    $syncedCount++;
                }
                continue;
            }

            $insCols = [];
            $insVals = [];
            $insParams = [];

            $candidateData = [
                'order_id'             => $orderId,
                'order_item_id'        => $orderItemId > 0 ? $orderItemId : null,
                'course_id'            => $courseId,
                'batch_id'             => $batchId,
                'participant_id'       => $participantId,
                'learner_user_id'      => $learnerUserId > 0 ? $learnerUserId : null,
                'payer_user_id'        => ($payerUserId ?? 0) > 0 ? $payerUserId : null,
                'payment_status'       => $targetEnrPayStatus,
                'attendance_status'    => 'enrolled',
                'participation_status' => 'pending',
                'status'               => 'active',
            ];

            foreach ($candidateData as $col => $val) {
                if (isset($enrCols[$col])) {
                    $insCols[] = "`{$col}`";
                    $ph = ':' . $col;
                    $insVals[] = $ph;
                    $insParams[$ph] = $val;
                }
            }

            if ($insCols !== []) {
                if (isset($enrCols['created_at'])) {
                    $insCols[] = '`created_at`';
                    $insVals[] = 'NOW()';
                }
                if (isset($enrCols['updated_at'])) {
                    $insCols[] = '`updated_at`';
                    $insVals[] = 'NOW()';
                }
                $this->pdo->prepare(
                    "INSERT INTO `{$enrollmentsTable}` (" . implode(', ', $insCols) . ") VALUES (" . implode(', ', $insVals) . ")"
                )->execute($insParams);
                $syncedCount++;
            }
        }

        return $syncedCount;
    }

    /**
     * ระงับสิทธิ์ผู้เข้าอบรมในรุ่นที่ถูกยกเลิกอนุมัติ (ไม่ลบแถวและไม่ส่งอีเมล)
     */
    private function revokeBatchEnrollments(int $orderId, int $orderItemId, int $batchId): int
    {
        $enrollmentsTable = $this->table('enrollments');
        $enrCols = $this->getTableColumns($enrollmentsTable);
        if ($enrCols === []) {
            return 0;
        }

        $where = ["`order_id` = :oid"];
        $params = [':oid' => $orderId];
        if (isset($enrCols['order_item_id']) && $orderItemId > 0) {
            $where[] = "(`order_item_id` = :oiid OR (:bid > 0 AND `batch_id` = :bid))";
            $params[':oiid'] = $orderItemId;
            $params[':bid']  = $batchId;
        } elseif ($batchId > 0 && isset($enrCols['batch_id'])) {
            $where[] = "`batch_id` = :bid";
            $params[':bid'] = $batchId;
        }

        $sets = [];
        if (isset($enrCols['payment_status'])) {
            $sets[] = "`payment_status` = 'pending'";
        }
        if (isset($enrCols['status'])) {
            $sets[] = "`status` = 'pending'";
        }
        if (isset($enrCols['attendance_status'])) {
            $sets[] = "`attendance_status` = CASE WHEN `attendance_status` = 'approved' THEN 'enrolled' ELSE `attendance_status` END";
        }
        if (isset($enrCols['updated_at'])) {
            $sets[] = "`updated_at` = NOW()";
        }
        if ($sets === []) {
            return 0;
        }

        $stmt = $this->pdo->prepare(
            "UPDATE `{$enrollmentsTable}` SET " . implode(', ', $sets) . " WHERE " . implode(' AND ', $where)
        );
        $stmt->execute($params);
        return $stmt->rowCount();
    }

    public function submitPaymentSlip(
        int $orderId,
        int $payerUserId,
        array $paymentData,
        string $slipStoredPath,
        array $slipMeta = []
    ): array {
        if ($orderId <= 0) {
            throw new InvalidArgumentException('รหัสคำสั่งซื้อไม่ถูกต้อง');
        }
        if ($payerUserId <= 0) {
            throw new RuntimeException('กรุณาเข้าสู่ระบบก่อนแจ้งชำระเงิน');
        }

        $slipPath = trim($slipStoredPath !== '' ? $slipStoredPath : (string)($paymentData['slip_path'] ?? ''));
        if ($slipPath === '') {
            throw new InvalidArgumentException('กรุณาแนบไฟล์หลักฐานการชำระเงิน (สลิป)');
        }

        $bankName       = trim((string)($paymentData['bank_name'] ?? ''));
        $accountLast4   = preg_replace('/\D+/', '', (string)($paymentData['account_no_last4'] ?? ''));
        $transferAmount = round((float)($paymentData['transfer_amount'] ?? 0), 2);
        $transferDate   = trim((string)($paymentData['transfer_date'] ?? ''));
        $transferTime   = trim((string)($paymentData['transfer_time'] ?? ''));
        $note           = trim((string)($paymentData['note'] ?? ''));

        if ($transferAmount < 0) {
            throw new InvalidArgumentException('ยอดเงินที่โอนไม่ถูกต้อง');
        }

        $ordersTable      = $this->table('orders');
        $enrollmentsTable = $this->table('enrollments');
        $paymentsTable    = $this->table('order_payments');

        $ownsTx = $this->beginTx();

        try {
            $stmtOrder = $this->pdo->prepare("
                SELECT `id`, `order_no`, `payment_status`, `grand_total`
                FROM `{$ordersTable}`
                WHERE `id` = :order_id
                FOR UPDATE
            ");
            $stmtOrder->execute([':order_id' => $orderId]);
            $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new RuntimeException('ไม่พบข้อมูลคำสั่งซื้อที่ต้องการแจ้งชำระ');
            }

            $oldOrderStatus = trim((string)($order['payment_status'] ?? self::STATUS_PENDING));
            if ($transferAmount <= 0 && (float)($order['grand_total'] ?? 0) > 0) {
                $transferAmount = round((float)$order['grand_total'], 2);
            }

            $insPay = $this->pdo->prepare("
                INSERT INTO `{$paymentsTable}` (
                    `order_id`,
                    `payer_user_id`,
                    `bank_name`,
                    `account_no_last4`,
                    `transfer_amount`,
                    `transfer_date`,
                    `transfer_time`,
                    `slip_path`,
                    `slip_original_name`,
                    `slip_mime`,
                    `slip_size`,
                    `note`,
                    `review_status`,
                    `created_at`
                ) VALUES (
                    :order_id,
                    :payer_user_id,
                    :bank_name,
                    :account_no_last4,
                    :transfer_amount,
                    :transfer_date,
                    :transfer_time,
                    :slip_path,
                    :slip_original_name,
                    :slip_mime,
                    :slip_size,
                    :note,
                    'pending',
                    NOW()
                )
            ");
            $insPay->execute([
                ':order_id'           => $orderId,
                ':payer_user_id'      => $payerUserId,
                ':bank_name'          => $bankName !== '' ? $bankName : null,
                ':account_no_last4'   => $accountLast4 !== '' ? substr($accountLast4, -4) : null,
                ':transfer_amount'    => $transferAmount,
                ':transfer_date'      => $transferDate !== '' ? $transferDate : null,
                ':transfer_time'      => $transferTime !== '' ? $transferTime : null,
                ':slip_path'          => $slipPath,
                ':slip_original_name' => (string)($slipMeta['original_name'] ?? basename($slipPath)),
                ':slip_mime'          => (string)($slipMeta['mime'] ?? ''),
                ':slip_size'          => max(0, (int)($slipMeta['size'] ?? 0)),
                ':note'               => $note !== '' ? $note : null,
            ]);
            $paymentId = (int)$this->pdo->lastInsertId();

            $newStatus = self::STATUS_AWAITING_VERIFICATION;

            $updOrder = $this->pdo->prepare("
                UPDATE `{$ordersTable}`
                SET `payment_status` = :new_status,
                    `updated_at`     = NOW()
                WHERE `id` = :order_id
            ");
            $updOrder->execute([
                ':new_status' => $newStatus,
                ':order_id'   => $orderId,
            ]);

            $stmtEnr = $this->pdo->prepare("
                SELECT `id`, `payment_status`
                FROM `{$enrollmentsTable}`
                WHERE `order_id` = :order_id
                FOR UPDATE
            ");
            $stmtEnr->execute([':order_id' => $orderId]);
            $enrollments = $stmtEnr->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $updEnr = $this->pdo->prepare("
                UPDATE `{$enrollmentsTable}`
                SET `payment_status` = :new_status
                WHERE `id` = :id
            ");

            foreach ($enrollments as $enr) {
                $enrId    = (int)$enr['id'];
                $oldEnrSt = trim((string)($enr['payment_status'] ?? $oldOrderStatus));
                $updEnr->execute([
                    ':new_status' => $newStatus,
                    ':id'         => $enrId,
                ]);

                $this->insertStatusLog([
                    'order_id'      => $orderId,
                    'enrollment_id' => $enrId,
                    'payment_id'    => $paymentId,
                    'action_type'   => 'payment_slip_submitted',
                    'from_status'   => $oldEnrSt,
                    'to_status'     => $newStatus,
                    'old_value'     => json_encode(['payment_status' => $oldEnrSt], JSON_UNESCAPED_UNICODE),
                    'new_value'     => json_encode(['payment_status' => $newStatus, 'payment_id' => $paymentId], JSON_UNESCAPED_UNICODE),
                    'reason'        => $note !== '' ? $note : 'ผู้ประสานงานแจ้งชำระเงินพร้อมอัปโหลดสลิป',
                    'actor_id'      => $payerUserId,
                    'actor_role'    => 'user',
                ]);
            }

            $this->insertStatusLog([
                'order_id'      => $orderId,
                'enrollment_id' => null,
                'payment_id'    => $paymentId,
                'action_type'   => 'payment_slip_submitted',
                'from_status'   => $oldOrderStatus,
                'to_status'     => $newStatus,
                'old_value'     => json_encode(['payment_status' => $oldOrderStatus], JSON_UNESCAPED_UNICODE),
                'new_value'     => json_encode([
                    'payment_status'  => $newStatus,
                    'payment_id'      => $paymentId,
                    'transfer_amount' => $transferAmount,
                    'bank_name'       => $bankName,
                    'slip_path'       => $slipPath,
                ], JSON_UNESCAPED_UNICODE),
                'reason'        => $note !== '' ? $note : 'แจ้งชำระเงินและอัปโหลดสลิป (เปลี่ยนเป็นกำลังตรวจสอบ)',
                'actor_id'      => $payerUserId,
                'actor_role'    => 'user',
            ]);

            $this->commitTx($ownsTx);

            return [
                'order_id'       => $orderId,
                'payment_id'     => $paymentId,
                'from_status'    => $oldOrderStatus,
                'payment_status' => $newStatus,
                'status_label'   => self::paymentStatusLabel($newStatus),
            ];
        } catch (Throwable $e) {
            $this->rollbackTx($ownsTx);
            throw $e;
        }
    }

    public function updateOrderPaymentStatus(
        int $orderId,
        string $targetStatus,
        ?int $adminUserId,
        string $reason = '',
        ?int $paymentId = null
    ): array {
        $newStatus = trim($targetStatus);
        if (!self::isValidStatus($newStatus)) {
            throw new InvalidArgumentException('สถานะการชำระเงินไม่ถูกต้อง: ' . $newStatus);
        }
        if ($orderId <= 0) {
            throw new InvalidArgumentException('รหัสคำสั่งซื้อไม่ถูกต้อง');
        }

        $ordersTable      = $this->table('orders');
        $paymentsTable    = $this->table('order_payments');
        $enrollmentsTable = $this->table('enrollments');

        $ownsTx = $this->beginTx();
        try {
            $stmtOrder = $this->pdo->prepare("
                SELECT `id`, `payment_status`
                FROM `{$ordersTable}`
                WHERE `id` = :order_id
                FOR UPDATE
            ");
            $stmtOrder->execute([':order_id' => $orderId]);
            $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ ID #' . $orderId);
            }

            $oldStatus = trim((string)($order['payment_status'] ?? self::STATUS_PENDING));
            $labelText = self::paymentStatusLabel($newStatus);

            $this->pdo->prepare("
                UPDATE `{$ordersTable}`
                SET `payment_status` = :new_status,
                    `updated_at`     = NOW()
                WHERE `id` = :order_id
            ")->execute([
                ':new_status' => $newStatus,
                ':order_id'   => $orderId,
            ]);

            // ซิงก์สถานะของ sot_enrollments ในคำสั่งซื้อนี้ให้สอดคล้องกันทันที
            $enrCols = $this->getTableColumns($enrollmentsTable);
            if ($enrCols !== []) {
                $enrSets = [];
                $enrParams = [':order_id' => $orderId];
                if (isset($enrCols['payment_status'])) {
                    $enrSets[] = "`payment_status` = :new_status";
                    $enrParams[':new_status'] = $newStatus;
                }
                if (isset($enrCols['status'])) {
                    $targetEnrSt = in_array($newStatus, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true)
                        ? $newStatus
                        : 'active';
                    $enrSets[] = "`status` = :enr_status";
                    $enrParams[':enr_status'] = $targetEnrSt;
                }
                if (isset($enrCols['updated_at'])) {
                    $enrSets[] = "`updated_at` = NOW()";
                }
                if ($enrSets !== []) {
                    $this->pdo->prepare(
                        "UPDATE `{$enrollmentsTable}` SET " . implode(', ', $enrSets) . " WHERE `order_id` = :order_id"
                    )->execute($enrParams);
                }
            }

            if ($paymentId !== null && $paymentId > 0) {
                $reviewStatus = match ($newStatus) {
                    self::STATUS_PAID => 'approved',
                    self::STATUS_CANCELLED,
                    self::STATUS_REFUNDED => 'rejected',
                    default => 'pending',
                };
                $this->pdo->prepare("
                    UPDATE `{$paymentsTable}`
                    SET `review_status` = :review_status,
                        `reject_reason` = :reject_reason,
                        `reviewed_by`   = :reviewed_by,
                        `reviewed_at`   = NOW()
                    WHERE `id` = :payment_id AND `order_id` = :order_id
                ")->execute([
                    ':review_status' => $reviewStatus,
                    ':reject_reason' => ($reviewStatus === 'rejected' && $reason !== '') ? $reason : null,
                    ':reviewed_by'   => $adminUserId,
                    ':payment_id'    => $paymentId,
                    ':order_id'      => $orderId,
                ]);
            }

            $this->insertStatusLog([
                'order_id'    => $orderId,
                'payment_id'  => $paymentId,
                'action_type' => 'order_payment_status_change',
                'from_status' => $oldStatus,
                'to_status'   => $newStatus,
                'old_value'   => json_encode(['payment_status' => $oldStatus], JSON_UNESCAPED_UNICODE),
                'new_value'   => json_encode(['payment_status' => $newStatus], JSON_UNESCAPED_UNICODE),
                'reason'      => $reason !== '' ? $reason : ('อัปเดตสถานะการชำระเงินเป็น "' . $labelText . '"'),
                'actor_id'    => $adminUserId,
                'actor_role'  => 'admin',
            ]);

            $this->commitTx($ownsTx);

            return [
                'order_id'       => $orderId,
                'from_status'    => $oldStatus,
                'payment_status' => $newStatus,
                'status_label'   => $labelText,
            ];
        } catch (Throwable $e) {
            $this->rollbackTx($ownsTx);
            throw $e;
        }
    }

    /**
     * อนุมัติทั้งกลุ่มตาม "รุ่น (batch)" ในคำสั่งซื้อนั้นๆ (รองรับทั้ง pending_approval และ paid)
     *
     * @return array<string, mixed>
     */
    public function approveBatchInOrder(
        int $orderId,
        int $orderItemId,
        ?int $adminUserId,
        string $note = ''
    ): array {
        if ($orderId <= 0 || $orderItemId <= 0) {
            throw new InvalidArgumentException('ข้อมูลคำสั่งซื้อหรือรุ่นไม่ถูกต้อง');
        }

        $ordersTable     = $this->table('orders');
        $orderItemsTable = $this->table('order_items');
        $orderAttTable   = $this->table('order_attendees');
        $coursesTable    = $this->table('courses');
        $batchesTable    = $this->table('course_batches');

        $ownsTx = $this->beginTx();
        try {
            $stmtOrder = $this->pdo->prepare("SELECT * FROM `{$ordersTable}` WHERE `id` = :oid FOR UPDATE");
            $stmtOrder->execute([':oid' => $orderId]);
            $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ #' . $orderId);
            }

            $orderPayStatus = trim((string)($order['payment_status'] ?? self::STATUS_PENDING));
            $grandTotal     = round((float)($order['grand_total'] ?? 0.0), 2);

            if (!self::canApproveBatchForOrder($orderPayStatus, $grandTotal)) {
                if (in_array($orderPayStatus, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true)) {
                    throw new RuntimeException('ไม่สามารถอนุมัติรุ่นได้เนื่องจากคำสั่งซื้ออยู่ในสถานะ "' . self::paymentStatusLabel($orderPayStatus) . '"');
                }
                throw new RuntimeException('คำสั่งซื้อจะต้องมีสถานะ "รออนุมัติ" หรือ "ชำระเงินแล้ว" จึงจะอนุมัติรุ่นได้');
            }

            $stmtItem = $this->pdo->prepare("
                SELECT
                    oi.*,
                    c.`title` AS `course_title`,
                    b.`batch_no`,
                    b.`date_text` AS `batch_date_text`,
                    b.`time_text` AS `batch_time_text`,
                    b.`document_file`,
                    b.`document_title`
                FROM `{$orderItemsTable}` oi
                LEFT JOIN `{$coursesTable}` c ON c.`id` = oi.`course_id`
                LEFT JOIN `{$batchesTable}` b ON b.`id` = oi.`batch_id`
                WHERE oi.`id` = :oiid AND oi.`order_id` = :oid
                FOR UPDATE
            ");
            $stmtItem->execute([
                ':oiid' => $orderItemId,
                ':oid'  => $orderId,
            ]);
            $item = $stmtItem->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                throw new RuntimeException('ไม่พบรายการรุ่นในคำสั่งซื้อนี้');
            }

            $courseId = (int)($item['course_id'] ?? 0);
            $batchId  = (int)($item['batch_id'] ?? 0);
            $prevBatchStatus = trim((string)($item['batch_approval_status'] ?? 'pending'));

            $itemCols = $this->getTableColumns($orderItemsTable);
            $itemSets = [];
            $itemParams = [':oiid' => $orderItemId, ':oid' => $orderId];

            if (isset($itemCols['batch_approval_status'])) {
                $itemSets[] = "`batch_approval_status` = 'approved'";
            }
            if (isset($itemCols['batch_approved_at'])) {
                $itemSets[] = "`batch_approved_at` = NOW()";
            }
            if (isset($itemCols['batch_approved_by'])) {
                $itemSets[] = "`batch_approved_by` = :admin_id";
                $itemParams[':admin_id'] = $adminUserId;
            }
            if (isset($itemCols['batch_mail_sent_at'])) {
                $itemSets[] = "`batch_mail_sent_at` = NOW()";
            }
            if ($itemSets !== []) {
                $this->pdo->prepare(
                    "UPDATE `{$orderItemsTable}` SET " . implode(', ', $itemSets) . " WHERE `id` = :oiid AND `order_id` = :oid"
                )->execute($itemParams);
            }

            $attCols = $this->getTableColumns($orderAttTable);
            if (isset($attCols['attendance_status'])) {
                $this->pdo->prepare("
                    UPDATE `{$orderAttTable}`
                    SET `attendance_status` = CASE WHEN `attendance_status` IN ('pending', 'cancelled') THEN 'approved' ELSE `attendance_status` END
                    WHERE `order_item_id` = :oiid
                ")->execute([':oiid' => $orderItemId]);
            }

            $stmtAtt = $this->pdo->prepare("
                SELECT *
                FROM `{$orderAttTable}`
                WHERE `order_item_id` = :oiid
                ORDER BY `id` ASC
            ");
            $stmtAtt->execute([':oiid' => $orderItemId]);
            $attendees = $stmtAtt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $payerUserId = isset($order['user_id']) && (int)$order['user_id'] > 0 ? (int)$order['user_id'] : null;
            $syncedEnrollments = $this->syncBatchEnrollments(
                $orderId,
                $orderItemId,
                $courseId,
                $batchId,
                $orderPayStatus,
                $payerUserId,
                $attendees
            );

            $attachments = [];
            $docRel = trim((string)($item['document_file'] ?? ''));
            if ($docRel !== '') {
                $baseRoot = defined('BASE_PATH') ? rtrim((string)BASE_PATH, "/\\") : dirname(__DIR__, 3);
                $cleanRel = ltrim(str_replace(['..', '\\'], ['', '/'], $docRel), '/');
                $candidates = [
                    $baseRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel),
                    $baseRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel),
                ];
                foreach ($candidates as $absCandidate) {
                    if (is_file($absCandidate) && is_readable($absCandidate) && filesize($absCandidate) > 0) {
                        $ext = pathinfo($absCandidate, PATHINFO_EXTENSION);
                        $titleBase = trim((string)($item['document_title'] ?? ''));
                        $attachName = $titleBase !== ''
                            ? ($titleBase . ($ext !== '' ? '.' . $ext : ''))
                            : basename($absCandidate);
                        $attachments[] = [
                            'path' => $absCandidate,
                            'name' => $attachName,
                        ];
                        break;
                    }
                }
            }

            $batchLabel = trim((string)($item['course_title'] ?? 'หลักสูตร'))
                . (!empty($item['batch_no']) ? (' - ' . (string)$item['batch_no']) : '');

            $baseReason = "อนุมัติรุ่น \"{$batchLabel}\" (ผู้เข้าอบรม " . count($attendees) . " คน, ซิงก์สิทธิ์เรียน {$syncedEnrollments} รายการ, แนบไฟล์ " . count($attachments) . " ไฟล์)";

            $this->insertStatusLog([
                'order_id'    => $orderId,
                'action_type' => 'batch_approved_and_mailed',
                'from_status' => $orderPayStatus,
                'to_status'   => $orderPayStatus,
                'old_value'   => json_encode(['batch_approval_status' => $prevBatchStatus], JSON_UNESCAPED_UNICODE),
                'new_value'   => json_encode([
                    'order_item_id'         => $orderItemId,
                    'course_id'             => $courseId,
                    'batch_id'              => $batchId,
                    'batch_approval_status' => 'approved',
                    'attendees'             => count($attendees),
                    'synced_enrollments'    => $syncedEnrollments,
                    'attachments'           => count($attachments),
                ], JSON_UNESCAPED_UNICODE),
                'reason'      => $note !== '' ? ($baseReason . " — {$note}") : $baseReason,
                'actor_id'    => $adminUserId,
                'actor_role'  => 'admin',
            ]);

            $this->commitTx($ownsTx);

            return [
                'order'                => $order,
                'item'                 => $item,
                'attendees'            => $attendees,
                'attachments'          => $attachments,
                'batch_label'          => $batchLabel,
                'attachment_count'     => count($attachments),
                'synced_enrollments'   => $syncedEnrollments,
                'was_already_approved' => ($prevBatchStatus === 'approved'),
            ];
        } catch (Throwable $e) {
            $this->rollbackTx($ownsTx);
            throw $e;
        }
    }

    /**
     * ยกเลิกการอนุมัติรายรุ่น (ไม่ส่งอีเมลแจ้งเตือน)
     *
     * @return array<string, mixed>
     */
    public function unapproveBatchInOrder(
        int $orderId,
        int $orderItemId,
        ?int $adminUserId,
        string $note = ''
    ): array {
        if ($orderId <= 0 || $orderItemId <= 0) {
            throw new InvalidArgumentException('ข้อมูลคำสั่งซื้อหรือรุ่นไม่ถูกต้อง');
        }

        $ordersTable     = $this->table('orders');
        $orderItemsTable = $this->table('order_items');
        $orderAttTable   = $this->table('order_attendees');
        $coursesTable    = $this->table('courses');
        $batchesTable    = $this->table('course_batches');

        $ownsTx = $this->beginTx();
        try {
            $stmtOrder = $this->pdo->prepare("SELECT * FROM `{$ordersTable}` WHERE `id` = :oid FOR UPDATE");
            $stmtOrder->execute([':oid' => $orderId]);
            $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ #' . $orderId);
            }

            $stmtItem = $this->pdo->prepare("
                SELECT
                    oi.*,
                    c.`title` AS `course_title`,
                    b.`batch_no`
                FROM `{$orderItemsTable}` oi
                LEFT JOIN `{$coursesTable}` c ON c.`id` = oi.`course_id`
                LEFT JOIN `{$batchesTable}` b ON b.`id` = oi.`batch_id`
                WHERE oi.`id` = :oiid AND oi.`order_id` = :oid
                FOR UPDATE
            ");
            $stmtItem->execute([
                ':oiid' => $orderItemId,
                ':oid'  => $orderId,
            ]);
            $item = $stmtItem->fetch(PDO::FETCH_ASSOC);
            if (!$item) {
                throw new RuntimeException('ไม่พบรายการรุ่นในคำสั่งซื้อนี้');
            }

            $batchId = (int)($item['batch_id'] ?? 0);
            $prevBatchStatus = trim((string)($item['batch_approval_status'] ?? 'pending'));

            $itemCols = $this->getTableColumns($orderItemsTable);
            $itemSets = [];
            $itemParams = [':oiid' => $orderItemId, ':oid' => $orderId];
            if (isset($itemCols['batch_approval_status'])) {
                $itemSets[] = "`batch_approval_status` = 'pending'";
            }
            if (isset($itemCols['batch_approved_at'])) {
                $itemSets[] = "`batch_approved_at` = NULL";
            }
            if (isset($itemCols['batch_approved_by'])) {
                $itemSets[] = "`batch_approved_by` = NULL";
            }
            if ($itemSets !== []) {
                $this->pdo->prepare(
                    "UPDATE `{$orderItemsTable}` SET " . implode(', ', $itemSets) . " WHERE `id` = :oiid AND `order_id` = :oid"
                )->execute($itemParams);
            }

            $attCols = $this->getTableColumns($orderAttTable);
            if (isset($attCols['attendance_status'])) {
                $this->pdo->prepare("
                    UPDATE `{$orderAttTable}`
                    SET `attendance_status` = 'pending'
                    WHERE `order_item_id` = :oiid AND `attendance_status` = 'approved'
                ")->execute([':oiid' => $orderItemId]);
            }

            $revokedEnrollments = $this->revokeBatchEnrollments($orderId, $orderItemId, $batchId);

            $batchLabel = trim((string)($item['course_title'] ?? 'หลักสูตร'))
                . (!empty($item['batch_no']) ? (' - ' . (string)$item['batch_no']) : '');

            $baseReason = "ยกเลิกอนุมัติรุ่น \"{$batchLabel}\" (ระงับสิทธิ์เรียน {$revokedEnrollments} รายการ · ไม่ส่งอีเมล)";

            $this->insertStatusLog([
                'order_id'    => $orderId,
                'action_type' => 'batch_approval_revoked',
                'from_status' => (string)($order['payment_status'] ?? ''),
                'to_status'   => (string)($order['payment_status'] ?? ''),
                'old_value'   => json_encode(['batch_approval_status' => $prevBatchStatus], JSON_UNESCAPED_UNICODE),
                'new_value'   => json_encode([
                    'order_item_id'         => $orderItemId,
                    'batch_id'              => $batchId,
                    'batch_approval_status' => 'pending',
                    'revoked_enrollments'   => $revokedEnrollments,
                    'mail_sent'             => false,
                ], JSON_UNESCAPED_UNICODE),
                'reason'      => $note !== '' ? ($baseReason . " — {$note}") : $baseReason,
                'actor_id'    => $adminUserId,
                'actor_role'  => 'admin',
            ]);

            $this->commitTx($ownsTx);

            return [
                'order_id'            => $orderId,
                'order_item_id'       => $orderItemId,
                'batch_label'         => $batchLabel,
                'revoked_enrollments' => $revokedEnrollments,
            ];
        } catch (Throwable $e) {
            $this->rollbackTx($ownsTx);
            throw $e;
        }
    }

    public function updateOrderStatusByAdmin(
        int $orderId,
        string $targetStatus,
        ?int $adminUserId,
        string $reason = '',
        ?array $enrollmentIds = null,
        ?int $paymentId = null
    ): array {
        $newStatus = trim($targetStatus);
        if (!self::isValidStatus($newStatus)) {
            throw new InvalidArgumentException('สถานะที่ระบุไม่ถูกต้อง: ' . $newStatus);
        }
        if ($orderId <= 0) {
            throw new InvalidArgumentException('รหัสคำสั่งซื้อไม่ถูกต้อง');
        }

        $ordersTable      = $this->table('orders');
        $enrollmentsTable = $this->table('enrollments');
        $paymentsTable    = $this->table('order_payments');

        $ownsTx = $this->beginTx();

        try {
            $stmtOrder = $this->pdo->prepare("
                SELECT `id`, `payment_status`
                FROM `{$ordersTable}`
                WHERE `id` = :order_id
                FOR UPDATE
            ");
            $stmtOrder->execute([':order_id' => $orderId]);
            $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

            if (!$order) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ ID #' . $orderId);
            }

            $oldOrderStatus = trim((string)($order['payment_status'] ?? self::STATUS_PENDING));

            $shouldUpdateOrder = ($enrollmentIds === null || empty($enrollmentIds));
            if ($shouldUpdateOrder) {
                $updOrder = $this->pdo->prepare("
                    UPDATE `{$ordersTable}`
                    SET `payment_status` = :new_status,
                        `updated_at`     = NOW()
                    WHERE `id` = :order_id
                ");
                $updOrder->execute([
                    ':new_status' => $newStatus,
                    ':order_id'   => $orderId,
                ]);
            }

            if ($paymentId !== null && $paymentId > 0) {
                $reviewStatus = match ($newStatus) {
                    self::STATUS_PAID => 'approved',
                    self::STATUS_CANCELLED,
                    self::STATUS_REFUNDED => 'rejected',
                    default => 'pending',
                };
                $updPay = $this->pdo->prepare("
                    UPDATE `{$paymentsTable}`
                    SET `review_status` = :review_status,
                        `reject_reason` = :reject_reason,
                        `reviewed_by`   = :reviewed_by,
                        `reviewed_at`   = NOW()
                    WHERE `id` = :payment_id AND `order_id` = :order_id
                ");
                $updPay->execute([
                    ':review_status' => $reviewStatus,
                    ':reject_reason' => ($reviewStatus === 'rejected' && $reason !== '') ? $reason : null,
                    ':reviewed_by'   => $adminUserId,
                    ':payment_id'    => $paymentId,
                    ':order_id'      => $orderId,
                ]);
            }

            $enrCols = $this->getTableColumns($enrollmentsTable);
            $hasEnrStatus = isset($enrCols['status']);
            $targetEnrStatus = in_array($newStatus, [self::STATUS_CANCELLED, self::STATUS_REFUNDED], true)
                ? $newStatus
                : 'active';

            if ($enrollmentIds !== null && !empty($enrollmentIds)) {
                $cleanIds = array_values(array_unique(array_filter(array_map('intval', $enrollmentIds), static fn(int $v): bool => $v > 0)));
                if (!empty($cleanIds)) {
                    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
                    $stmtEnr = $this->pdo->prepare("
                        SELECT `id`, `payment_status`
                        FROM `{$enrollmentsTable}`
                        WHERE `order_id` = ? AND `id` IN ({$placeholders})
                        FOR UPDATE
                    ");
                    $stmtEnr->execute(array_merge([$orderId], $cleanIds));
                    $rows = $stmtEnr->fetchAll(PDO::FETCH_ASSOC) ?: [];

                    $sqlSet = "`payment_status` = ?" . ($hasEnrStatus ? ", `status` = ?" : "");
                    $updEnr = $this->pdo->prepare("UPDATE `{$enrollmentsTable}` SET {$sqlSet} WHERE `id` = ?");
                    foreach ($rows as $r) {
                        $enrId    = (int)$r['id'];
                        $oldEnrSt = trim((string)($r['payment_status'] ?? $oldOrderStatus));
                        $params = [$newStatus];
                        if ($hasEnrStatus) {
                            $params[] = $targetEnrStatus;
                        }
                        $params[] = $enrId;
                        $updEnr->execute($params);

                        $this->insertStatusLog([
                            'order_id'      => $orderId,
                            'enrollment_id' => $enrId,
                            'payment_id'    => $paymentId,
                            'action_type'   => 'admin_status_change',
                            'from_status'   => $oldEnrSt,
                            'to_status'     => $newStatus,
                            'old_value'     => json_encode(['payment_status' => $oldEnrSt], JSON_UNESCAPED_UNICODE),
                            'new_value'     => json_encode(['payment_status' => $newStatus], JSON_UNESCAPED_UNICODE),
                            'reason'        => $reason !== '' ? $reason : 'Admin เปลี่ยนสถานะ Enrollment เป็น ' . self::statusLabel($newStatus),
                            'actor_id'      => $adminUserId,
                            'actor_role'    => 'admin',
                        ]);
                    }
                }
            } else {
                $stmtEnr = $this->pdo->prepare("
                    SELECT `id`, `payment_status`
                    FROM `{$enrollmentsTable}`
                    WHERE `order_id` = :order_id
                    FOR UPDATE
                ");
                $stmtEnr->execute([':order_id' => $orderId]);
                $rows = $stmtEnr->fetchAll(PDO::FETCH_ASSOC) ?: [];

                $sqlSet = "`payment_status` = :new_status" . ($hasEnrStatus ? ", `status` = :enr_status" : "");
                $updEnr = $this->pdo->prepare("UPDATE `{$enrollmentsTable}` SET {$sqlSet} WHERE `id` = :id");
                foreach ($rows as $r) {
                    $enrId    = (int)$r['id'];
                    $oldEnrSt = trim((string)($r['payment_status'] ?? $oldOrderStatus));
                    $params = [
                        ':new_status' => $newStatus,
                        ':id'         => $enrId,
                    ];
                    if ($hasEnrStatus) {
                        $params[':enr_status'] = $targetEnrStatus;
                    }
                    $updEnr->execute($params);

                    $this->insertStatusLog([
                        'order_id'      => $orderId,
                        'enrollment_id' => $enrId,
                        'payment_id'    => $paymentId,
                        'action_type'   => 'admin_status_change',
                        'from_status'   => $oldEnrSt,
                        'to_status'     => $newStatus,
                        'old_value'     => json_encode(['payment_status' => $oldEnrSt], JSON_UNESCAPED_UNICODE),
                        'new_value'     => json_encode(['payment_status' => $newStatus], JSON_UNESCAPED_UNICODE),
                        'reason'        => $reason !== '' ? $reason : 'Admin เปลี่ยนสถานะเป็น ' . self::statusLabel($newStatus),
                        'actor_id'      => $adminUserId,
                        'actor_role'    => 'admin',
                    ]);
                }
            }

            if ($shouldUpdateOrder) {
                $this->insertStatusLog([
                    'order_id'      => $orderId,
                    'enrollment_id' => null,
                    'payment_id'    => $paymentId,
                    'action_type'   => 'admin_status_change',
                    'from_status'   => $oldOrderStatus,
                    'to_status'     => $newStatus,
                    'old_value'     => json_encode(['payment_status' => $oldOrderStatus], JSON_UNESCAPED_UNICODE),
                    'new_value'     => json_encode(['payment_status' => $newStatus], JSON_UNESCAPED_UNICODE),
                    'reason'        => $reason !== '' ? $reason : 'Admin เปลี่ยนสถานะคำสั่งซื้อเป็น ' . self::statusLabel($newStatus),
                    'actor_id'      => $adminUserId,
                    'actor_role'    => 'admin',
                ]);
            }

            $this->commitTx($ownsTx);

            return [
                'order_id'       => $orderId,
                'from_status'    => $oldOrderStatus,
                'payment_status' => $shouldUpdateOrder ? $newStatus : $oldOrderStatus,
                'target_status'  => $newStatus,
                'status_label'   => self::statusLabel($newStatus),
            ];
        } catch (Throwable $e) {
            $this->rollbackTx($ownsTx);
            throw $e;
        }
    }

    public function bulkUpdateOrderStatusByAdmin(
        array $orderIds,
        string $targetStatus,
        ?int $adminUserId,
        string $reason = ''
    ): array {
        $newStatus = trim($targetStatus);
        if (!self::isValidStatus($newStatus)) {
            throw new InvalidArgumentException('สถานะที่ระบุไม่ถูกต้อง: ' . $newStatus);
        }

        $cleanOrderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), static fn(int $id): bool => $id > 0)));
        if (empty($cleanOrderIds)) {
            throw new InvalidArgumentException('กรุณาเลือกรายการคำสั่งซื้ออย่างน้อย 1 รายการ');
        }

        $updatedCount = 0;
        $failed       = [];
        $results      = [];

        foreach ($cleanOrderIds as $oid) {
            try {
                $res = $this->updateOrderStatusByAdmin($oid, $newStatus, $adminUserId, $reason, null, null);
                $updatedCount++;
                $results[] = $res;
            } catch (Throwable $e) {
                $failed[] = [
                    'order_id' => $oid,
                    'error'    => $e->getMessage(),
                ];
            }
        }

        return [
            'updated_count' => $updatedCount,
            'failed'        => $failed,
            'results'       => $results,
        ];
    }

    public function getOrderStatusLogs(int $orderId, int $limit = 100): array
    {
        if ($orderId <= 0) {
            return [];
        }

        $logsTable = $this->table('order_status_logs');
        $safeLimit = max(1, min(500, $limit));

        $stmt = $this->pdo->prepare("
            SELECT *
            FROM `{$logsTable}`
            WHERE `order_id` = :order_id
            ORDER BY `id` DESC
            LIMIT {$safeLimit}
        ");
        $stmt->execute([':order_id' => $orderId]);
        $logs = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($logs as &$log) {
            $fromSt = trim((string)($log['from_status'] ?? ''));
            $toSt   = trim((string)($log['to_status'] ?? ''));
            $log['from_status_label'] = $fromSt !== '' ? self::statusLabel($fromSt) : '';
            $log['to_status_label']   = $toSt !== '' ? self::statusLabel($toSt) : '';
        }
        unset($log);

        return $logs;
    }

    public function insertStatusLog(array $entry): int
    {
        $logsTable = $this->table('order_status_logs');

        $stmt = $this->pdo->prepare("
            INSERT INTO `{$logsTable}` (
                `order_id`,
                `enrollment_id`,
                `payment_id`,
                `action_type`,
                `from_status`,
                `to_status`,
                `old_value`,
                `new_value`,
                `reason`,
                `actor_id`,
                `actor_role`,
                `created_at`
            ) VALUES (
                :order_id,
                :enrollment_id,
                :payment_id,
                :action_type,
                :from_status,
                :to_status,
                :old_value,
                :new_value,
                :reason,
                :actor_id,
                :actor_role,
                NOW()
            )
        ");
        $stmt->execute([
            ':order_id'      => (int)($entry['order_id'] ?? 0),
            ':enrollment_id' => isset($entry['enrollment_id']) && $entry['enrollment_id'] !== null ? (int)$entry['enrollment_id'] : null,
            ':payment_id'    => isset($entry['payment_id']) && $entry['payment_id'] !== null ? (int)$entry['payment_id'] : null,
            ':action_type'   => (string)($entry['action_type'] ?? 'status_change'),
            ':from_status'   => isset($entry['from_status']) && $entry['from_status'] !== '' ? (string)$entry['from_status'] : null,
            ':to_status'     => isset($entry['to_status']) && $entry['to_status'] !== '' ? (string)$entry['to_status'] : null,
            ':old_value'     => isset($entry['old_value']) ? (string)$entry['old_value'] : null,
            ':new_value'     => isset($entry['new_value']) ? (string)$entry['new_value'] : null,
            ':reason'        => isset($entry['reason']) && $entry['reason'] !== '' ? (string)$entry['reason'] : null,
            ':actor_id'      => isset($entry['actor_id']) && $entry['actor_id'] !== null ? (int)$entry['actor_id'] : null,
            ':actor_role'    => (string)($entry['actor_role'] ?? 'system'),
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function submitStandaloneSlip(array $payload): array
    {
        $referenceNo   = trim((string)($payload['order_ref_no'] ?? $payload['reference_no'] ?? ''));
        $payerName     = trim((string)($payload['contact_name'] ?? $payload['payer_name'] ?? ''));
        $payerPhone    = trim((string)($payload['phone'] ?? $payload['payer_phone'] ?? ''));
        $companyName   = trim((string)($payload['company_name'] ?? ''));
        $transferRaw   = trim((string)($payload['transfer_datetime'] ?? ''));
        $bankName      = trim((string)($payload['bank_name'] ?? ''));
        $amount        = round((float)str_replace([',', ' '], '', (string)($payload['transfer_amount'] ?? '0')), 2);
        $note          = trim((string)($payload['extra_note'] ?? $payload['note'] ?? ''));
        $slipPath      = trim((string)($payload['slip_path'] ?? ''));
        $slipOrigName  = trim((string)($payload['slip_original_name'] ?? ''));
        $slipMime      = trim((string)($payload['slip_mime'] ?? ''));
        $slipSize      = (int)($payload['slip_size'] ?? 0);
        $payerUserId   = isset($payload['payer_user_id']) && (int)$payload['payer_user_id'] > 0
            ? (int)$payload['payer_user_id']
            : null;

        if ($payerName === '') {
            throw new InvalidArgumentException('กรุณาระบุชื่อผู้โอน/ผู้ติดต่อ');
        }
        if ($referenceNo === '') {
            throw new InvalidArgumentException('กรุณาระบุเลขที่ใบสั่งซื้อ/ใบแจ้งหนี้');
        }
        if ($bankName === '') {
            throw new InvalidArgumentException('กรุณาเลือกธนาคารที่โอนเงินเข้ามา');
        }
        if ($amount <= 0) {
            throw new InvalidArgumentException('กรุณาระบุจำนวนเงินที่โอนให้ถูกต้อง');
        }
        if ($slipPath === '') {
            throw new InvalidArgumentException('กรุณาแนบหลักฐานการโอนเงิน');
        }

        $ordersTable   = $this->table('orders');
        $paymentsTable = $this->table('order_payments');

        $suggestedOrderId = null;
        $currentOrderStatus = null;
        $stmtFind = $this->pdo->prepare("
            SELECT id, payment_status FROM `{$ordersTable}`
            WHERE order_no = :ref_order OR invoice_no = :ref_inv OR quotation_no = :ref_quo
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtFind->execute([
            ':ref_order' => $referenceNo,
            ':ref_inv'   => $referenceNo,
            ':ref_quo'   => $referenceNo,
        ]);
        $found = $stmtFind->fetch(PDO::FETCH_ASSOC);
        if ($found && !empty($found['id'])) {
            $suggestedOrderId = (int)$found['id'];
            $currentOrderStatus = trim((string)($found['payment_status'] ?? ''));
        }

        $parsedDate = null;
        $parsedTime = null;
        if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:\s+(\d{2}:\d{2}(?::\d{2})?))?/', $transferRaw, $m)) {
            $parsedDate = $m[1];
            $parsedTime = $m[2] ?? null;
        }

        $ownsTx = $this->beginTx();
        try {
            $stmtIns = $this->pdo->prepare("
                INSERT INTO `{$paymentsTable}` (
                    `order_id`,
                    `reference_no`,
                    `payer_user_id`,
                    `payer_name`,
                    `payer_phone`,
                    `company_name`,
                    `bank_name`,
                    `transfer_amount`,
                    `transfer_date`,
                    `transfer_time`,
                    `transfer_datetime_text`,
                    `slip_path`,
                    `slip_original_name`,
                    `slip_mime`,
                    `slip_size`,
                    `note`,
                    `review_status`,
                    `created_at`
                ) VALUES (
                    :order_id,
                    :reference_no,
                    :payer_user_id,
                    :payer_name,
                    :payer_phone,
                    :company_name,
                    :bank_name,
                    :transfer_amount,
                    :transfer_date,
                    :transfer_time,
                    :transfer_datetime_text,
                    :slip_path,
                    :slip_original_name,
                    :slip_mime,
                    :slip_size,
                    :note,
                    'pending',
                    NOW()
                )
            ");

            $stmtIns->execute([
                ':order_id'               => $suggestedOrderId,
                ':reference_no'           => $referenceNo,
                ':payer_user_id'          => $payerUserId,
                ':payer_name'             => $payerName,
                ':payer_phone'            => $payerPhone !== '' ? $payerPhone : null,
                ':company_name'           => $companyName !== '' ? $companyName : null,
                ':bank_name'              => $bankName,
                ':transfer_amount'        => $amount,
                ':transfer_date'          => $parsedDate,
                ':transfer_time'          => $parsedTime,
                ':transfer_datetime_text' => $transferRaw !== '' ? $transferRaw : null,
                ':slip_path'              => $slipPath,
                ':slip_original_name'     => $slipOrigName !== '' ? $slipOrigName : basename($slipPath),
                ':slip_mime'              => $slipMime !== '' ? $slipMime : null,
                ':slip_size'              => $slipSize,
                ':note'                   => $note !== '' ? $note : null,
            ]);

            $paymentId = (int)$this->pdo->lastInsertId();

            $this->insertStatusLog([
                'order_id'    => $suggestedOrderId,
                'payment_id'  => $paymentId,
                'action_type' => 'standalone_slip_submitted',
                'from_status' => $currentOrderStatus !== '' ? $currentOrderStatus : null,
                'to_status'   => $currentOrderStatus !== '' ? $currentOrderStatus : null,
                'new_value'   => json_encode([
                    'reference_no'    => $referenceNo,
                    'payer_name'      => $payerName,
                    'transfer_amount' => $amount,
                    'slip_path'       => $slipPath,
                ], JSON_UNESCAPED_UNICODE),
                'reason'      => "ลูกค้าแจ้งชำระเงินผ่านแบบฟอร์ม (ไม่เปลี่ยนสถานะอัตโนมัติ รอเจ้าหน้าที่ตรวจสอบ อ้างอิง: {$referenceNo})",
                'actor_id'    => $payerUserId,
                'actor_role'  => $payerUserId ? 'user' : 'guest',
            ]);

            $this->commitTx($ownsTx);

            return [
                'payment_id'         => $paymentId,
                'suggested_order_id' => $suggestedOrderId,
                'reference_no'       => $referenceNo,
            ];
        } catch (Throwable $e) {
            $this->rollbackTx($ownsTx);
            throw $e;
        }
    }

    public function changeOrderPaymentStatus(
        int $orderId,
        string $newStatus,
        int $actorId,
        string $reason = '',
        ?int $paymentId = null
    ): array {
        return $this->updateOrderStatusByAdmin(
            $orderId,
            $newStatus,
            $actorId > 0 ? $actorId : null,
            $reason,
            null,
            $paymentId
        );
    }
}
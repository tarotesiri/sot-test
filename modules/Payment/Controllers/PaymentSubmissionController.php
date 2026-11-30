<?php
/**
 * ==============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : PaymentSubmissionController.php
 * Module       : Module 7 - Payment & Approval Workflow
 * Description  : Controller สำหรับฝั่งลูกค้าแจ้งชำระเงิน พร้อมอัปโหลดไฟล์สลิป
 *                (JPG, PNG, WEBP, PDF) โดยไม่ตรวจวันครบกำหนด และเรนเดอร์ผ่าน
 *                $this->view() ตามโครงสร้างหลักของ SOT
 * ==============================================================================
 */

declare(strict_types=1);

namespace Modules\Payment\Controllers;

use App\Core\Controller;
use InvalidArgumentException;
use Modules\Payment\Services\PaymentApprovalService;
use PDO;
use RuntimeException;
use Throwable;

final class PaymentSubmissionController extends Controller
{
    /** @var array<string, string> */
    private const ALLOWED_MIME_MAP = [
        'image/jpeg'      => 'jpg',
        'image/pjpeg'     => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    private const MAX_SLIP_BYTES = 8 * 1024 * 1024; // 8 MB

    private function pdo(): PDO
    {
        $db = $this->db();
        if ($db instanceof PDO) {
            return $db;
        }
        if (is_object($db) && method_exists($db, 'pdo') && $db->pdo() instanceof PDO) {
            return $db->pdo();
        }
        if (is_object($db) && method_exists($db, 'getPdo') && $db->getPdo() instanceof PDO) {
            return $db->getPdo();
        }
        throw new RuntimeException('ไม่สามารถดึง PDO instance จาก $this->db() ได้');
    }

    private function prefix(): string
    {
        $db = $this->db();
        if (is_object($db) && method_exists($db, 'prefix')) {
            return (string)$db->prefix();
        }
        return 'sot_';
    }

    private function table(string $baseName): string
    {
        $clean = ltrim($baseName, '_');
        $prefix = $this->prefix();
        if ($prefix !== '' && str_starts_with($clean, $prefix)) {
            return $clean;
        }
        return $prefix . $clean;
    }

    private function approvalService(): PaymentApprovalService
    {
        return new PaymentApprovalService($this->pdo());
    }

    /**
     * ดึงข้อมูลบริษัทจาก <prefix>companies ผ่านตารางเชื่อม <prefix>company_users
     *
     * @return array{company_name: string, phone: string}
     */
    private function resolveCompanyInfoFromPivot(int $userId): array
    {
        if ($userId <= 0) {
            return ['company_name' => '', 'phone' => ''];
        }

        try {
            $pivotTable     = $this->table('company_users');
            $companiesTable = $this->table('companies');

            $stmt = $this->pdo()->prepare("
                SELECT c.`company_name`, c.`phone`
                FROM `{$pivotTable}` cu
                INNER JOIN `{$companiesTable}` c ON c.`id` = cu.`company_id`
                WHERE cu.`user_id` = :uid
                ORDER BY cu.`is_default` DESC, cu.`id` DESC
                LIMIT 1
            ");
            $stmt->execute([':uid' => $userId]);
            $comp = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($comp)) {
                return [
                    'company_name' => trim((string)($comp['company_name'] ?? '')),
                    'phone'        => trim((string)($comp['phone'] ?? '')),
                ];
            }
        } catch (Throwable $e) {
            // ข้ามหากโครงสร้างตารางต่างไป
        }

        return ['company_name' => '', 'phone' => ''];
    }

    /**
     * อ่านข้อมูลผู้ใช้ที่ Login อยู่จาก $_SESSION และเติมข้อมูลจาก users + company_users + companies
     *
     * @return array{id: int, name: string, phone: string, company_name: string}
     */
    private function resolveLoggedInUser(): array
    {
        $userId = (int)(
            $_SESSION['user_id']
            ?? $_SESSION['auth']['id']
            ?? $_SESSION['user']['id']
            ?? 0
        );

        $name = trim((string)(
            $_SESSION['user_name']
            ?? $_SESSION['full_name']
            ?? $_SESSION['auth']['name']
            ?? $_SESSION['auth']['full_name']
            ?? $_SESSION['user']['name']
            ?? ''
        ));

        $phone = trim((string)(
            $_SESSION['user_phone']
            ?? $_SESSION['phone']
            ?? $_SESSION['auth']['phone']
            ?? $_SESSION['user']['phone']
            ?? ''
        ));

        $companyName = trim((string)(
            $_SESSION['user_company']
            ?? $_SESSION['company_name']
            ?? $_SESSION['auth']['company_name']
            ?? $_SESSION['auth']['company']
            ?? $_SESSION['user']['company_name']
            ?? ''
        ));

        if ($userId > 0) {
            try {
                $usersTable = $this->table('users');
                $stmt = $this->pdo()->prepare("
                    SELECT `prefix`, `firstname`, `lastname`, `phone`
                    FROM `{$usersTable}`
                    WHERE `id` = :id
                    LIMIT 1
                ");
                $stmt->execute([':id' => $userId]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (is_array($row)) {
                    $dbName = trim(
                        (string)($row['firstname'] ?? '') . ' ' . (string)($row['lastname'] ?? '')
                    );
                    $dbPhone = trim((string)($row['phone'] ?? ''));

                    if ($dbName !== '') {
                        $name = $dbName;
                    }
                    if ($dbPhone !== '') {
                        $phone = $dbPhone;
                    }
                }
            } catch (Throwable $e) {
                // ใช้ค่าจาก session เท่าที่มีหากโครงสร้างตาราง users ต่างไป
            }

            $compInfo = $this->resolveCompanyInfoFromPivot($userId);
            if ($compInfo['company_name'] !== '') {
                $companyName = $compInfo['company_name'];
            }
            if ($phone === '' && $compInfo['phone'] !== '') {
                $phone = $compInfo['phone'];
            }
        }

        return [
            'id'           => $userId,
            'name'         => $name,
            'phone'        => $phone,
            'company_name' => $companyName,
        ];
    }

    /**
     * ค้นหาคำสั่งซื้อที่ระบุโดยบังคับว่าต้องเป็นของ $ownerUserId เท่านั้น
     * หากไม่ใช่ของคนที่ Login อยู่ (หรือยังไม่ Login) จะคืนค่า null ทันที ห้ามแสดงข้อมูลของคนอื่น
     *
     * @return array{order_id: int, order_ref_no: string, grand_total: string}|null
     */
    private function findOwnedOrderPrefill(int $requestedOrderId, int $ownerUserId): ?array
    {
        if ($requestedOrderId <= 0 || $ownerUserId <= 0) {
            return null;
        }

        try {
            $ordersTable = $this->table('orders');
            $stmt = $this->pdo()->prepare("
                SELECT id, order_no, invoice_no, quotation_no, grand_total, user_id
                FROM `{$ordersTable}`
                WHERE `id` = :oid AND `user_id` = :uid
                LIMIT 1
            ");
            $stmt->execute([
                ':oid' => $requestedOrderId,
                ':uid' => $ownerUserId,
            ]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($order) || empty($order['id'])) {
                return null;
            }

            $refNo = trim((string)($order['order_no'] ?? ''));
            if ($refNo === '') {
                $refNo = trim((string)($order['invoice_no'] ?? ''));
            }
            if ($refNo === '') {
                $refNo = trim((string)($order['quotation_no'] ?? ''));
            }
            if ($refNo === '') {
                $refNo = '#' . (int)$order['id'];
            }

            $amountFloat = round((float)($order['grand_total'] ?? 0), 2);
            $amountStr   = number_format($amountFloat, 2, '.', '');

            return [
                'order_id'     => (int)$order['id'],
                'order_ref_no' => $refNo,
                'grand_total'  => $amountStr,
            ];
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * GET /payment : แสดงแบบฟอร์มแจ้งชำระเงินภายใน Layout หลักของระบบ
     */
    public function showStandaloneForm(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_start();
        }

        $flashError   = $_SESSION['payment_flash_error'] ?? null;
        $flashSuccess = $_SESSION['payment_flash_success'] ?? null;
        unset($_SESSION['payment_flash_error'], $_SESSION['payment_flash_success']);

        $formAction   = function_exists('url') ? url('payment/submit') : '/payment/submit';
        $loggedInUser = $this->resolveLoggedInUser();
        $isLoggedIn   = $loggedInUser['id'] > 0;

        $requestedOrderId = (int)($_GET['order_id'] ?? 0);
        $orderPrefill     = $this->findOwnedOrderPrefill($requestedOrderId, $loggedInUser['id']);

        $orderIgnoredNotice = ($requestedOrderId > 0 && $orderPrefill === null)
            ? 'ไม่สามารถดึงข้อมูลคำสั่งซื้อที่ระบุได้ (ต้องเป็นคำสั่งซื้อของบัญชีที่เข้าสู่ระบบอยู่เท่านั้น)'
            : null;

        return $this->view('Payment::payment-form', [
            'title'              => 'แจ้งชำระเงิน',
            'formAction'         => $formAction,
            'flashError'         => $flashError,
            'flashSuccess'       => $flashSuccess,
            'loggedInUser'       => $loggedInUser,
            'isLoggedIn'         => $isLoggedIn,
            'orderPrefill'       => $orderPrefill,
            'orderIgnoredNotice' => $orderIgnoredNotice,
        ]);
    }

    /**
     * POST /payment/submit : รับข้อมูลจากฟอร์มแจ้งชำระและอัปโหลดไฟล์สลิป
     */
    public function submitStandaloneSlip(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_start();
        }

        $stored = null;
        $renamedAbsPath = null;

        try {
            $file = $_FILES['slip_file'] ?? null;
            if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                throw new InvalidArgumentException('กรุณาแนบไฟล์หลักฐานการโอนเงิน');
            }

            $stored       = $this->storeUploadedSlip($file, 0);
            $loggedInUser = $this->resolveLoggedInUser();
            $userId       = $loggedInUser['id'];

            $requestedOrderId = (int)($_POST['prefilled_order_id'] ?? $_GET['order_id'] ?? 0);
            $ownedOrder       = $this->findOwnedOrderPrefill($requestedOrderId, $userId);

            $orderRefNo = trim((string)($_POST['order_ref_no'] ?? ''));
            if ($orderRefNo === '' && $ownedOrder !== null) {
                $orderRefNo = $ownedOrder['order_ref_no'];
            }

            $result = $this->approvalService()->submitStandaloneSlip([
                'contact_name'       => $_POST['contact_name'] ?? '',
                'phone'              => $_POST['phone'] ?? '',
                'company_name'       => $_POST['company_name'] ?? '',
                'order_ref_no'       => $orderRefNo,
                'transfer_datetime'  => $_POST['transfer_datetime'] ?? '',
                'bank_name'          => $_POST['bank_name'] ?? '',
                'transfer_amount'    => $_POST['transfer_amount'] ?? '0',
                'extra_note'         => $_POST['extra_note'] ?? '',
                'slip_path'          => $stored['relative_path'],
                'slip_original_name' => $stored['original_name'],
                'slip_mime'          => $stored['mime'],
                'slip_size'          => $stored['size'],
                'payer_user_id'      => $userId > 0 ? $userId : null,
            ]);

            $paymentId = (int)($result['payment_id'] ?? 0);
            if ($paymentId > 0 && !empty($stored['absolute_path']) && !empty($stored['relative_path'])) {
                $oldAbs = (string)$stored['absolute_path'];
                $oldRel = (string)$stored['relative_path'];
                $ext = pathinfo($oldAbs, PATHINFO_EXTENSION);
                $extPart = $ext !== '' ? '.' . strtolower($ext) : '';
                $newFileName = 'slip_' . $paymentId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . $extPart;
                $newAbs = dirname($oldAbs) . DIRECTORY_SEPARATOR . $newFileName;
                $newRel = dirname($oldRel) . '/' . $newFileName;

                if (!@rename($oldAbs, $newAbs)) {
                    throw new RuntimeException('ไม่สามารถอัปเดตชื่อไฟล์สลิปตามรหัสการชำระเงินได้');
                }
                $renamedAbsPath = $newAbs;

                $paymentsTable = $this->table('order_payments');
                $stmtUpd = $this->pdo()->prepare("
                    UPDATE `{$paymentsTable}`
                    SET `slip_path` = :slip_path
                    WHERE `id` = :id
                ");
                $stmtUpd->execute([
                    ':slip_path' => $newRel,
                    ':id'        => $paymentId,
                ]);
            }

            $msg = 'บันทึกข้อมูลแจ้งชำระเงินเรียบร้อยแล้ว เจ้าหน้าที่ขอตรวจสอบหลักฐานและจะดำเนินการต่อไปโดยเร็วที่สุด';
            if (!empty($result['suggested_order_id'])) {
                $msg .= ' (สถานะคำสั่งซื้อจะยังไม่เปลี่ยนแปลง)';
            }

            $_SESSION['payment_flash_success'] = $msg;
        } catch (Throwable $e) {
            foreach ([$renamedAbsPath, $stored['absolute_path'] ?? null] as $path) {
                if (is_string($path) && $path !== '' && is_file($path)) {
                    @unlink($path);
                }
            }
            $_SESSION['payment_flash_error'] = $e->getMessage();
        }

        $redirectUrl = function_exists('url') ? url('payment') : '/payment';
        header('Location: ' . $redirectUrl);
        exit;
    }

    /**
     * ตรวจสอบและบันทึกไฟล์สลิปลง storage/uploads/slips/YYYY/MM แบบปลอดภัย
     *
     * @param mixed $file
     * @param int $paymentId
     * @return array{relative_path: string, absolute_path: string, original_name: string, mime: string, size: int}
     */
    private function storeUploadedSlip($file, int $paymentId = 0): array
    {
        if (!is_array($file) || !isset($file['error'])) {
            throw new InvalidArgumentException('กรุณาเลือกไฟล์หลักฐานการชำระเงิน (สลิป)');
        }

        $errCode = (int)$file['error'];
        if ($errCode !== UPLOAD_ERR_OK) {
            $errMsg = match ($errCode) {
                UPLOAD_ERR_INI_SIZE,
                UPLOAD_ERR_FORM_SIZE => 'ขนาดไฟล์สลิปใหญ่เกินกำหนด (สูงสุด ' . (int)(self::MAX_SLIP_BYTES / (1024 * 1024)) . ' MB)',
                UPLOAD_ERR_NO_FILE   => 'กรุณาแนบไฟล์หลักฐานการชำระเงิน (สลิป)',
                default              => 'เกิดข้อผิดพลาดในการอัปโหลดไฟล์สลิป (รหัส ' . $errCode . ')',
            };
            throw new InvalidArgumentException($errMsg);
        }

        $tmpName  = (string)($file['tmp_name'] ?? '');
        $size     = (int)($file['size'] ?? 0);
        $origName = basename((string)($file['name'] ?? 'slip'));

        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new InvalidArgumentException('ไม่พบไฟล์อัปโหลดชั่วคราวที่ถูกต้อง');
        }
        if ($size <= 0 || $size > self::MAX_SLIP_BYTES) {
            throw new InvalidArgumentException('ขนาดไฟล์สลิปต้องมากกว่า 0 และไม่เกิน ' . (int)(self::MAX_SLIP_BYTES / (1024 * 1024)) . ' MB');
        }

        $detectedMime = '';
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $m = finfo_file($finfo, $tmpName);
                finfo_close($finfo);
                if (is_string($m)) {
                    $detectedMime = strtolower(trim($m));
                }
            }
        }
        if ($detectedMime === '' && function_exists('mime_content_type')) {
            $m2 = @mime_content_type($tmpName);
            if (is_string($m2)) {
                $detectedMime = strtolower(trim($m2));
            }
        }

        if (!isset(self::ALLOWED_MIME_MAP[$detectedMime])) {
            throw new InvalidArgumentException('รองรับเฉพาะไฟล์รูปภาพ JPG, PNG, WEBP หรือเอกสาร PDF เท่านั้น');
        }

        $ext          = self::ALLOWED_MIME_MAP[$detectedMime];
        $subDir       = 'storage/uploads/slips/' . date('Y/m');
        $baseRoot     = defined('BASE_PATH') ? rtrim((string)BASE_PATH, "/\\") : dirname(__DIR__, 3);
        $targetDir    = $baseRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $subDir);

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            throw new RuntimeException('ไม่สามารถสร้างโฟลเดอร์สำหรับเก็บไฟล์สลิปได้');
        }

        $randomName   = 'slip_' . $paymentId . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $relativePath = $subDir . '/' . $randomName;
        $absolutePath = $targetDir . DIRECTORY_SEPARATOR . $randomName;

        if (!@move_uploaded_file($tmpName, $absolutePath)) {
            if (!@copy($tmpName, $absolutePath)) {
                throw new RuntimeException('ไม่สามารถบันทึกไฟล์สลิปลงระบบได้');
            }
            @unlink($tmpName);
        }

        return [
            'relative_path' => $relativePath,
            'absolute_path' => $absolutePath,
            'original_name' => $origName,
            'mime'          => $detectedMime,
            'size'          => $size,
        ];
    }
}
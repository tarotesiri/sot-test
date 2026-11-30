<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : order-documents.php
 * Module       : Cart / Module 6 - Email Template (QUO / IVE / Free Order)
 * Description  : เทมเพลต HTML สำหรับส่งอีเมลแจ้งคำสั่งซื้อ
 *                - กรณีมียอดชำระ: แสดงยอดและแนบเอกสาร PDF
 *                - กรณีฟรีไม่มีค่าใช้จ่าย: แสดงข้อความฟรีและรอตรวจสอบอนุมัติ ไม่แนบไฟล์
 * ============================================================================
 */

declare(strict_types=1);

$esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

$formatRateLabel = static function (mixed $rawRate): string {
    if ($rawRate === null || $rawRate === '') {
        return '';
    }
    if (!is_numeric((string)$rawRate)) {
        return '';
    }
    $num = round((float)$rawRate, 2);
    $formatted = rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
    return $formatted !== '' ? ' (' . $formatted . '%)' : ' (0%)';
};

$recipientName = trim((string)($recipientName ?? ($order['customer_name'] ?? 'ลูกค้า')));
$orderNo       = trim((string)($orderNo ?? ($order['order_no'] ?? '')));
$quotationNo   = trim((string)($order['quotation_no'] ?? ''));
$invoiceNo     = trim((string)($order['invoice_no'] ?? ''));
$subtotal      = (float)($subtotal ?? ($order['total_subtotal'] ?? 0));
$vatAmount     = (float)($vatAmount ?? ($order['total_vat'] ?? 0));
$whtAmount     = (float)($whtAmount ?? ($order['total_wht'] ?? 0));
$grandTotal    = (float)($grandTotal ?? ($order['grand_total'] ?? 0));
$vatRateRaw    = $vatRate ?? ($order['vat_rate'] ?? $order['vat_percent'] ?? null);
$whtRateRaw    = $whtRate ?? ($order['wht_rate'] ?? $order['wht_percent'] ?? null);
$vatRateLabel  = $formatRateLabel($vatRateRaw);
$whtRateLabel  = $formatRateLabel($whtRateRaw);
$hasPaymentDue = isset($hasPaymentDue) ? (bool)$hasPaymentDue : (round($grandTotal, 2) > 0.0);
$thaiText      = (string)($thaiText ?? '');
$dueDate       = (string)($dueDate ?? '');
$itemsList     = is_array($items ?? null) ? $items : [];
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>แจ้งสถานะคำสั่งซื้อ <?= $esc($orderNo !== '' ? '#' . $orderNo : '') ?></title>
</head>
<body style="margin:0;padding:24px;background:#f8fafc;font-family:Tahoma,'Sarabun',sans-serif;color:#1e293b;">
    <div style="max-width:640px;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
        <div style="background:#15803d;color:#ffffff;padding:18px 24px;">
            <div style="font-size:18px;font-weight:700;">SIAM Online Training (SOT LMS)</div>
            <div style="font-size:13px;opacity:0.92;margin-top:2px;">
                <?= $hasPaymentDue ? 'แจ้งรายละเอียดคำสั่งซื้อและเอกสารประกอบ' : 'แจ้งผลการลงทะเบียนหลักสูตร (ฟรีไม่มีค่าใช้จ่าย)' ?>
            </div>
        </div>

        <div style="padding:24px;font-size:14px;line-height:1.65;">
            <p style="margin-top:0;">เรียน คุณ<strong><?= $esc($recipientName !== '' ? $recipientName : 'ลูกค้า') ?></strong></p>

            <?php if (!$hasPaymentDue): ?>
                <p>
                    ระบบได้บันทึกคำสั่งซื้อเลขที่ <strong><?= $esc($orderNo !== '' ? $orderNo : '-') ?></strong> เรียบร้อยแล้วครับ
                </p>
                <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:8px;padding:12px 16px;margin:14px 0;color:#15803d;font-weight:700;">
                    ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป
                </div>
            <?php else: ?>
                <p>
                    ระบบได้บันทึกคำสั่งซื้อเลขที่ <strong><?= $esc($orderNo !== '' ? $orderNo : '-') ?></strong> เรียบร้อยแล้ว
                    โดยได้แนบไฟล์เอกสาร PDF มาพร้อมกับอีเมลฉบับนี้ครับ
                </p>
            <?php endif; ?>

            <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:14px 16px;margin:16px 0;font-size:13px;">
                <div><strong>เลขที่คำสั่งซื้อ:</strong> <?= $esc($orderNo !== '' ? $orderNo : '-') ?></div>
                <?php if ($hasPaymentDue && $quotationNo !== ''): ?>
                    <div><strong>เลขที่ใบเสนอราคา (QUO):</strong> <?= $esc($quotationNo) ?></div>
                <?php endif; ?>
                <?php if ($hasPaymentDue && $invoiceNo !== ''): ?>
                    <div><strong>เลขที่ใบแจ้งค่าบริการ (IVE):</strong> <?= $esc($invoiceNo) ?></div>
                <?php endif; ?>
                <?php if ($hasPaymentDue && $dueDate !== ''): ?>
                    <div><strong>วันครบกำหนดชำระ:</strong> <?= $esc($dueDate) ?></div>
                <?php endif; ?>
            </div>

            <?php if (!empty($itemsList)): ?>
                <div style="margin:14px 0;">
                    <div style="font-weight:700;font-size:13px;margin-bottom:6px;">รายการหลักสูตร:</div>
                    <ul style="margin:0;padding-left:18px;font-size:13px;color:#334155;">
                        <?php foreach ($itemsList as $it): ?>
                            <?php
                            $cTitle = trim((string)($it['course_title'] ?? $it['course_name'] ?? ''));
                            if ($cTitle === '') {
                                $cTitle = 'หลักสูตร #' . (int)($it['course_id'] ?? 0);
                            }
                            ?>
                            <li style="margin-bottom:4px;"><strong><?= $esc($cTitle) ?></strong></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($hasPaymentDue): ?>
                <table style="width:100%;border-collapse:collapse;font-size:13px;margin:16px 0;">
                    <tr>
                        <td style="padding:6px 0;color:#64748b;">ยอดรวมก่อนภาษี</td>
                        <td style="padding:6px 0;text-align:right;"><?= number_format($subtotal, 2) ?> บาท</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;color:#64748b;">ภาษีมูลค่าเพิ่ม (VAT)<?= $esc($vatRateLabel) ?></td>
                        <td style="padding:6px 0;text-align:right;">+<?= number_format($vatAmount, 2) ?> บาท</td>
                    </tr>
                    <tr>
                        <td style="padding:6px 0;color:#64748b;">หัก ณ ที่จ่าย (WHT)<?= $esc($whtRateLabel) ?></td>
                        <td style="padding:6px 0;text-align:right;">-<?= number_format($whtAmount, 2) ?> บาท</td>
                    </tr>
                    <tr style="border-top:2px solid #16a34a;">
                        <td style="padding:10px 0 4px;font-weight:700;color:#15803d;font-size:15px;">ยอดสุทธิทั้งสิ้น</td>
                        <td style="padding:10px 0 4px;text-align:right;font-weight:700;color:#15803d;font-size:15px;"><?= number_format($grandTotal, 2) ?> บาท</td>
                    </tr>
                    <?php if ($thaiText !== ''): ?>
                        <tr>
                            <td colspan="2" style="padding-top:4px;font-size:12px;color:#15803d;font-weight:600;">
                                (<?= $esc($thaiText) ?>)
                            </td>
                        </tr>
                    <?php endif; ?>
                </table>
            <?php endif; ?>

            <p style="margin-bottom:0;">
                ขอแสดงความนับถือ<br>
                <strong>SIAM Online Training (SOT LMS)</strong>
            </p>
        </div>
    </div>
</body>
</html>
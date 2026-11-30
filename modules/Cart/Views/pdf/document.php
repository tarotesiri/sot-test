<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : document.php
 * Module       : Cart / Module 6 - PDF Document Template (QUO / IVE)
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

$vatRateRaw   = $vatRate ?? ($order['vat_rate'] ?? $order['vat_percent'] ?? null);
$whtRateRaw   = $whtRate ?? ($order['wht_rate'] ?? $order['wht_percent'] ?? null);
$vatRateLabel = $formatRateLabel($vatRateRaw);
$whtRateLabel = $formatRateLabel($whtRateRaw);

$customerName = trim((string)($order['customer_name'] ?? ''));
$companyName  = trim((string)($order['inv_company_name'] ?? $order['company_name'] ?? ''));
$branchName   = trim((string)($order['inv_branch'] ?? $order['branch'] ?? ''));
$taxId        = trim((string)($order['tax_id'] ?? ''));
$addressText  = trim((string)($formattedAddress ?? ($order['formatted_address'] ?? ($order['inv_address'] ?? $order['address'] ?? ''))));
$recipient    = $companyName !== '' ? ($companyName . ($branchName !== '' ? ' (' . $branchName . ')' : '')) : $customerName;

$specialReqText = trim((string)(
    $specialRequirements
    ?? $otherRequirements
    ?? ($order['special_requirements'] ?? '')
));

$rowsHtml = '';
$i = 0;
foreach ($items as $idx => $it) {
    $title = trim((string)($it['course_title'] ?? $it['course_name'] ?? ''));
    if ($title === '') {
        $title = 'หลักสูตร #' . (int)($it['course_id'] ?? 0);
    }

    $dateText = trim(html_entity_decode((string)($it['date_text'] ?? $it['schedule_text'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $qty      = max(1, count($it['attendees'] ?? []) ?: (int)($it['quantity'] ?? 1));

    $unit = (float)($it['unit_price'] ?? 0);
    if ($unit <= 0 && (float)($it['subtotal'] ?? 0) > 0 && $qty > 0) {
        $unit = (float)$it['subtotal'] / $qty;
    }

    $lineTotal = (float)($it['subtotal'] ?? ($unit * $qty));

    $i++;
    $rowsHtml .= '<tr>'
        . '<td width="7%" align="center">' . ($i) . '</td>'
        . '<td width="48%"><strong>' . $esc($title) . '</strong>'
        . ($dateText !== '' ? '<br><span style="color:#475569;font-size:11pt;">' . $esc($dateText) . '</span>' : '')
        . '</td>'
        . '<td width="13%" align="center">' . $qty . '</td>'
        . '<td width="16%" align="right">' . number_format($unit, 2) . '</td>'
        . '<td width="16%" align="right">' . number_format($lineTotal, 2) . '</td>'
        . '</tr>';
}
?>
<table cellpadding="4" cellspacing="0" width="100%">
    <tr>
        <td width="58%">
            <div style="font-size:18pt;font-weight:bold;color:#15803d;"><?= $esc($docTitle) ?></div>
            <div style="font-size:12pt;color:#334155;">SIAM Online Training (SOT LMS)</div>
        </td>
        <td width="42%" align="right" style="font-size:12pt;">
            <div><strong>เลขที่เอกสาร:</strong> <?= $esc($docCode !== '' ? $docCode : '-') ?></div>
            <div><strong>อ้างอิงคำสั่งซื้อ:</strong> <?= $esc((string)($order['order_no'] ?? '')) ?></div>
            <div><strong>วันที่ออกเอกสาร:</strong> <?= $esc((string)($order['created_at'] ?? date('Y-m-d'))) ?></div>
            <?php if ($dueDate !== ''): ?>
                <div><strong>วันครบกำหนดชำระ:</strong> <?= $esc($dueDate) ?></div>
            <?php endif; ?>
        </td>
    </tr>
</table>

<hr style="color:#16a34a;">

<table cellpadding="4" cellspacing="0" width="100%" style="font-size:11.5pt;margin-top:4px;">
    <tr>
        <td width="50%" valign="top">
            <strong>ผู้ประสานงาน:</strong> <?= $esc($customerName !== '' ? $customerName : '-') ?><br>
            <strong>อีเมล:</strong> <?= $esc((string)($order['customer_email'] ?? '-')) ?><br>
            <strong>โทรศัพท์:</strong> <?= $esc((string)($order['customer_phone'] ?? '-')) ?>
        </td>
        <td width="50%" valign="top">
            <strong>ผู้ออกเอกสาร:</strong> <?= $esc($recipient !== '' ? $recipient : '-') ?><br>
            <?php if ($taxId !== ''): ?>
                <strong>เลขประจำตัวผู้เสียภาษี:</strong> <?= $esc($taxId) ?><br>
            <?php endif; ?>
            <?php if ($addressText !== ''): ?>
                <strong>ที่อยู่:</strong> <?= nl2br($esc($addressText)) ?>
            <?php endif; ?>
        </td>
    </tr>
</table>

<br>

<table border="1" cellpadding="6" cellspacing="0" width="100%" style="font-size:12pt;">
    <tr style="background-color:#f1f5f9;font-weight:bold;">
        <td width="7%" align="center">#</td>
        <td width="48%">รายการหลักสูตร</td>
        <td width="13%" align="center">ผู้เข้าอบรม</td>
        <td width="16%" align="right">ราคา/ท่าน</td>
        <td width="16%" align="right">รวมเงิน</td>
    </tr>
    <?= $rowsHtml ?>
</table>

<br>

<table cellpadding="4" cellspacing="0" width="100%" style="font-size:12pt;">
    <tr>
        <td width="58%" valign="top">
            <strong>จำนวนเงินตัวอักษร:</strong><br>
            <span style="color:#15803d;font-weight:bold;">(<?= $esc($thaiText) ?>)</span>
            <?php if ($specialReqText !== ''): ?>
                <br><br>
                <strong>ความต้องการพิเศษเพิ่มเติม:</strong><br>
                <span style="color:#334155;font-size:11pt;"><?= nl2br($esc($specialReqText)) ?></span>
            <?php endif; ?>
        </td>
        <td width="42%" valign="top">
            <table cellpadding="3" cellspacing="0" width="100%">
                <tr><td>ยอดรวมก่อนภาษี</td><td align="right"><?= number_format($subtotal, 2) ?></td></tr>
                <tr><td>ภาษีมูลค่าเพิ่ม (VAT)<?= $esc($vatRateLabel) ?></td><td align="right">+<?= number_format($vatAmount, 2) ?></td></tr>
                <tr><td>หัก ณ ที่จ่าย (WHT)<?= $esc($whtRateLabel) ?></td><td align="right">-<?= number_format($whtAmount, 2) ?></td></tr>
                <tr style="font-weight:bold;color:#15803d;font-size:13pt;">
                    <td>ยอดสุทธิทั้งสิ้น (บาท)</td>
                    <td align="right"><?= number_format($grandTotal, 2) ?></td>
                </tr>
            </table>
        </td>
    </tr>
</table>
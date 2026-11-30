<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : checkout-success.php
 * Module       : Checkout View (Order Success)
 * Description  : หน้าแจ้งผลการสั่งซื้อสำเร็จ แสดง Detail เอกสาร ผู้ประสานงาน
 *                รายการหลักสูตร รุ่น/วันที่อบรม และรายชื่อผู้เรียนรายบุคคล
 *                พร้อมความต้องการอื่นๆ ต่อท้ายข้อมูลผู้เรียนแต่ละคน
 *                และกล่องความต้องการพิเศษเพิ่มเติม (ภาพรวม) คู่กับสรุปยอดเงิน
 * ============================================================================
 */

declare(strict_types=1);

$this->partial('page-header', [
    'title'       => 'สั่งซื้อสำเร็จ',
    'subtitle'    => 'ระบบบันทึกคำสั่งซื้อเรียบร้อยแล้ว',
    'breadcrumbs' => $breadcrumbs ?? ['หน้าแรก' => '/', 'ตะกร้าสินค้า' => '/cart', 'สั่งซื้อสำเร็จ' => ''],
]);

$order = is_array($order ?? null) ? $order : [];
$items = is_array($items ?? null) ? $items : [];

if (empty($items)) {
    foreach (['order_items', 'cart_items', 'courses'] as $altItemsKey) {
        if (!empty($order[$altItemsKey])) {
            if (is_array($order[$altItemsKey])) {
                $items = $order[$altItemsKey];
                break;
            }
            if (is_string($order[$altItemsKey])) {
                $decoded = json_decode($order[$altItemsKey], true);
                if (is_array($decoded)) {
                    $items = $decoded;
                    break;
                }
            }
        }
    }
}

$sotIsBangkok = static function (string $province): bool {
    $p = trim($province);
    if ($p === '') {
        return false;
    }
    return str_contains($p, 'กรุงเทพ') || mb_strtolower($p, 'UTF-8') === 'bangkok';
};

$sotFormatAddress = static function (array $src, string $fallbackAddr = '') use ($sotIsBangkok): string {
    $street   = trim((string)($src['inv_address'] ?? $src['address'] ?? ''));
    $district = trim((string)($src['inv_district'] ?? $src['district'] ?? ''));
    $amphoe   = trim((string)($src['inv_amphoe'] ?? $src['amphoe'] ?? ''));
    $province = trim((string)($src['inv_province'] ?? $src['province'] ?? ''));
    $zipcode  = trim((string)($src['inv_zipcode'] ?? $src['zipcode'] ?? ''));

    if ($street !== '' || $district !== '' || $amphoe !== '' || $province !== '' || $zipcode !== '') {
        $isBkk = $sotIsBangkok($province);
        $parts = [];
        if ($street !== '') {
            $parts[] = $street;
        }
        if ($district !== '') {
            $parts[] = $isBkk ? ('แขวง' . $district) : ('ต.' . $district);
        }
        if ($amphoe !== '') {
            $parts[] = $isBkk ? ('เขต' . $amphoe) : ('อ.' . $amphoe);
        }
        if ($province !== '') {
            $parts[] = $isBkk ? $province : ('จ.' . $province);
        }
        if ($zipcode !== '') {
            $parts[] = $zipcode;
        }
        return implode(' ', $parts);
    }

    $raw = trim($fallbackAddr);
    if ($raw === '') {
        return '';
    }
    $isBkk = $sotIsBangkok($raw);
    if ($isBkk) {
        $raw = str_replace(['ต./แขวง ', 'ต./แขวง', 'แขวง ', 'อ./เขต ', 'อ./เขต', 'เขต ', 'จ. '], ['แขวง', 'แขวง', 'แขวง', 'เขต', 'เขต', 'เขต', ''], $raw);
    } else {
        $raw = str_replace(['ต./แขวง ', 'ต./แขวง', 'ต. ', 'อ./เขต ', 'อ./เขต', 'อ. ', 'จ. '], ['ต.', 'ต.', 'ต.', 'อ.', 'อ.', 'อ.', 'จ.'], $raw);
    }
    $raw = preg_replace('/\s{2,}/u', ' ', $raw) ?? $raw;
    return trim($raw);
};

$sotPickField = static function (array $row, array $keys, string $default = ''): string {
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
                $val = trim((string)$v);
                if ($val !== '') {
                    return $val;
                }
            }
        }
    }
    return $default;
};

$sotFormatThaiDate = static function (string $raw, string $rawEnd = ''): string {
    $v = trim(html_entity_decode($raw, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($v === '') {
        return '';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $v, $m)) {
        $ts = strtotime($m[0]);
        if ($ts !== false) {
            $thaiMonths = [
                1  => 'ม.ค.', 2  => 'ก.พ.', 3  => 'มี.ค.', 4  => 'เม.ย.',
                5  => 'พ.ค.', 6  => 'มิ.ย.', 7  => 'ก.ค.', 8  => 'ส.ค.',
                9  => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.',
            ];
            $thaiDays = [
                0 => 'วันอาทิตย์', 1 => 'วันจันทร์', 2 => 'วันอังคาร',
                3 => 'วันพุธ', 4 => 'วันพฤหัสบดี', 5 => 'วันศุกร์', 6 => 'วันเสาร์',
            ];
            $w  = (int)date('w', $ts);
            $d  = (int)date('j', $ts);
            $mo = (int)date('n', $ts);
            $be = (int)date('Y', $ts) + 543;
            $label = 'อบรม' . ($thaiDays[$w] ?? '') . 'ที่ ' . $d . ' ' . ($thaiMonths[$mo] ?? '') . ' ' . $be;

            $endClean = trim($rawEnd);
            if ($endClean !== '' && preg_match('/^\d{4}-\d{2}-\d{2}/', $endClean, $me) && $me[0] !== $m[0]) {
                $tsEnd = strtotime($me[0]);
                if ($tsEnd !== false) {
                    $d2  = (int)date('j', $tsEnd);
                    $mo2 = (int)date('n', $tsEnd);
                    $be2 = (int)date('Y', $tsEnd) + 543;
                    $label .= ' - ' . $d2 . ' ' . ($thaiMonths[$mo2] ?? '') . ' ' . $be2;
                }
            }
            return $label;
        }
    }
    if (!str_contains($v, 'อบรม')) {
        return 'อบรม' . $v;
    }
    return $v;
};

$orderId     = (int)($order['id'] ?? $order['order_id'] ?? 0);
$orderNo     = trim((string)($order['order_no'] ?? ''));
$invoiceNo   = trim((string)($order['invoice_no'] ?? ''));
$quotationNo = trim((string)($order['quotation_no'] ?? ''));

$subtotal   = (float)($order['total_subtotal'] ?? $order['subtotal'] ?? 0);
$vatAmount  = (float)($order['total_vat'] ?? $order['vat_amount'] ?? 0);
$whtAmount  = (float)($order['total_wht'] ?? $order['wht_amount'] ?? 0);
$grandTotal = (float)($order['grand_total'] ?? 0);

$vatRate = isset($order['vat_rate']) && $order['vat_rate'] !== null && $order['vat_rate'] !== '' ? (float)$order['vat_rate'] : null;
$whtRate = isset($order['wht_rate']) && $order['wht_rate'] !== null && $order['wht_rate'] !== '' ? (float)$order['wht_rate'] : null;

$itemsSum = 0.0;
foreach ($items as $itCalc) {
    $itemsSum += (float)($itCalc['subtotal'] ?? $itCalc['line_total'] ?? 0);
}

if ($subtotal <= 0 && $itemsSum > 0) {
    $subtotal = $itemsSum;
} elseif ($subtotal <= 0 && $grandTotal > 0 && $vatAmount === 0.0 && $whtAmount === 0.0) {
    $subtotal = $grandTotal;
}

$displaySubtotal   = round($subtotal, 2);
$displayVatAmount  = round($vatAmount, 2);
$displayWhtAmount  = round($whtAmount, 2);
$displayGrandTotal = round($grandTotal, 2);

$hasPaymentDue = $displayGrandTotal > 0.0;
$rawStatus     = (string)($order['payment_status'] ?? 'pending');
$canPay        = $hasPaymentDue && in_array($rawStatus, ['pending', 'pending_approval', 'awaiting_verification'], true);

if ($rawStatus === 'paid') {
    $statusText = 'อนุมัติแล้ว';
} elseif ($rawStatus === 'cancelled') {
    $statusText = 'ยกเลิก';
} elseif ($rawStatus === 'refunded') {
    $statusText = 'คืนเงินแล้ว';
} elseif (!$hasPaymentDue) {
    $statusText = 'ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป';
} else {
    $statusText = 'รอการชำระ';
}

$contactName = trim((string)(
    $order['customer_name']
    ?? $order['buyer_name']
    ?? $order['contact_name']
    ?? $order['full_name']
    ?? $order['inv_contact_name']
    ?? $order['creator_name']
    ?? ''
));
if ($contactName === '') {
    $fn = trim((string)($order['firstname'] ?? $order['first_name'] ?? $order['buyer_firstname'] ?? ''));
    $ln = trim((string)($order['lastname'] ?? $order['last_name'] ?? $order['buyer_lastname'] ?? ''));
    $contactName = trim($fn . ' ' . $ln);
}

$contactEmail = trim((string)(
    $order['customer_email']
    ?? $order['buyer_email']
    ?? $order['contact_email']
    ?? $order['email']
    ?? ''
));
$contactPhone = trim((string)(
    $order['customer_phone']
    ?? $order['buyer_phone']
    ?? $order['contact_phone']
    ?? $order['phone']
    ?? ''
));

$contactLine = $contactEmail;
if ($contactPhone !== '') {
    $contactLine .= ($contactLine !== '' ? ' · ' : '') . $contactPhone;
}

$invSnap    = is_array($order['invoice_snapshot'] ?? null) ? $order['invoice_snapshot'] : [];
$invSource  = array_merge($invSnap, $order);
$invCompany = trim((string)($invSource['inv_company_name'] ?? $invSource['company_name'] ?? $invSource['personal_name'] ?? ''));
$invBranch  = trim((string)($invSource['inv_branch'] ?? $invSource['branch'] ?? ''));
$invTaxId   = trim((string)($invSource['inv_tax_id'] ?? $invSource['tax_id'] ?? ''));
$poNumber   = trim((string)($invSource['po_number'] ?? ''));

$rawCombinedAddr = trim((string)($order['full_address'] ?? $order['inv_address'] ?? $order['address'] ?? ''));
$invAddress = $sotFormatAddress($invSource, $rawCombinedAddr);

$docRecipient = $invCompany !== ''
    ? $invCompany . ($invBranch !== '' ? ' (' . $invBranch . ')' : '')
    : $contactName;

$orderSpecialRequirements = trim((string)($order['special_requirements'] ?? ''));
$totalItemsCount = count($items);
?>

<section class="section" style="padding-top:1.5rem;padding-bottom:2.5rem;">
    <div class="container">
        <div style="max-width:920px;margin:0 auto;">

            <!-- กล่องหัวข้อสำเร็จ + เลขที่เอกสารหลัก -->
            <div class="card" style="border-radius:12px;border:1px solid var(--line);background:#fff;padding:1.75rem;margin-bottom:1.25rem;box-shadow:0 4px 12px rgba(0,0,0,0.04);">
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;border-bottom:1px solid var(--line);padding-bottom:1.25rem;margin-bottom:1.25rem;">
                    <div style="display:flex;align-items:center;gap:0.9rem;">
                        <div style="width:48px;height:48px;line-height:48px;text-align:center;border-radius:50%;background:#dcfce7;color:#15803d;font-size:1.4rem;font-weight:700;flex-shrink:0;">
                            ✓
                        </div>
                        <div>
                            <h2 style="margin:0;font-size:1.35rem;font-weight:700;color:var(--ink);">สั่งซื้อสำเร็จ!</h2>
                            <div style="font-size:0.88rem;color:var(--muted);margin-top:0.2rem;">
                                สถานะปัจจุบัน: <strong><?= e($statusText) ?></strong><?= ($hasPaymentDue && $invoiceNo !== '') ? ' — สามารถดาวน์โหลดเอกสารได้ทันที' : '' ?>
                            </div>
                        </div>
                    </div>

                    <?php if ($orderId > 0 && $hasPaymentDue): ?>
                        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                            <?php if ($canPay): ?>
                                <a href="<?= e(url('/payment?order_id=' . $orderId)) ?>"
                                   style="padding:0.45rem 0.95rem;border-radius:6px;background:#16a34a;color:#fff;text-decoration:none;font-size:0.82rem;font-weight:700;">
                                    แจ้งชำระเงิน
                                </a>
                            <?php endif; ?>
                            <?php if ($quotationNo !== ''): ?>
                                <a href="<?= e(url('/my-orders/document?order_id=' . $orderId . '&type=quo')) ?>" target="_blank"
                                   style="padding:0.45rem 0.85rem;border-radius:6px;border:1px solid #cbd5e1;background:#f8fafc;color:#0f172a;text-decoration:none;font-size:0.82rem;font-weight:600;">
                                    ดาวน์โหลดใบเสนอราคา (QUO)
                                </a>
                            <?php endif; ?>
                            <?php if ($invoiceNo !== ''): ?>
                                <a href="<?= e(url('/my-orders/document?order_id=' . $orderId . '&type=ive')) ?>" target="_blank"
                                   style="padding:0.45rem 0.85rem;border-radius:6px;border:1px solid #bbf7d0;background:#f0fdf4;color:#15803d;text-decoration:none;font-size:0.82rem;font-weight:600;">
                                    ดาวน์โหลดใบแจ้งค่าบริการ (IVE)
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- สรุปเลขที่เอกสารและข้อมูลผู้ติดต่อ -->
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;font-size:0.88rem;">
                    <div style="background:#f8fafc;border:1px solid var(--line);border-radius:8px;padding:0.9rem 1rem;">
                        <div style="font-weight:700;color:var(--ink);margin-bottom:0.45rem;">เลขที่อ้างอิงเอกสาร</div>
                        <div><span style="color:var(--muted);">เลขที่คำสั่งซื้อ:</span> <strong><?= e($orderNo !== '' ? $orderNo : '-') ?></strong></div>
                        <?php if ($hasPaymentDue): ?>
                            <?php if ($quotationNo !== ''): ?>
                                <div><span style="color:var(--muted);">เลขที่ใบเสนอราคา:</span> <strong><?= e($quotationNo) ?></strong></div>
                            <?php endif; ?>
                            <div><span style="color:var(--muted);">เลขที่ใบแจ้งค่าบริการ:</span> <strong style="color:var(--brand-600);"><?= e($invoiceNo !== '' ? $invoiceNo : '-') ?></strong></div>
                        <?php else: ?>
                            <div style="margin-top:0.35rem;color:#15803d;font-weight:600;">
                                ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป
                            </div>
                        <?php endif; ?>
                        <?php if ($poNumber !== ''): ?>
                            <div><span style="color:var(--muted);">PO Number:</span> <strong><?= e($poNumber) ?></strong></div>
                        <?php endif; ?>
                    </div>

                    <div style="background:#f8fafc;border:1px solid var(--line);border-radius:8px;padding:0.9rem 1rem;">
                        <div style="font-weight:700;color:var(--ink);margin-bottom:0.45rem;">ผู้ประสานงาน &amp; ข้อมูลออกเอกสาร</div>
                        <div><span style="color:var(--muted);">ผู้ประสานงาน:</span> <strong><?= e($contactName !== '' ? $contactName : '-') ?></strong></div>
                        <div><span style="color:var(--muted);">ติดต่อ:</span> <?= e($contactLine !== '' ? $contactLine : '-') ?></div>
                        <?php if ($docRecipient !== ''): ?>
                            <div><span style="color:var(--muted);">ออกเอกสารในนาม:</span> <?= e($docRecipient) ?></div>
                        <?php endif; ?>
                        <?php if ($invTaxId !== ''): ?>
                            <div><span style="color:var(--muted);">เลขประจำตัวผู้เสียภาษี:</span> <?= e($invTaxId) ?></div>
                        <?php endif; ?>
                        <?php if ($invAddress !== ''): ?>
                            <div><span style="color:var(--muted);">ที่อยู่:</span> <?= e($invAddress) ?></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ตารางสรุปรายการหลักสูตรและผู้เข้าอบรม -->
            <div class="card" style="border-radius:12px;border:1px solid var(--line);background:#fff;padding:1.5rem;margin-bottom:1.25rem;box-shadow:0 4px 12px rgba(0,0,0,0.04);">
                <h3 style="margin:0 0 1rem;font-size:1.05rem;font-weight:700;color:var(--ink);">สรุปรายการหลักสูตรและผู้เข้าอบรม</h3>

                <?php if (empty($items)): ?>
                    <div style="padding:1rem;background:#f8fafc;border-radius:8px;color:var(--muted);font-size:0.88rem;">
                        <?php if (!$hasPaymentDue): ?>
                            <div style="color:#15803d;font-weight:700;margin-bottom:0.25rem;">ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป</div>
                        <?php endif; ?>
                        บันทึกคำสั่งซื้อเรียบร้อยแล้ว สามารถดูรายละเอียดหลักสูตรและรายชื่อผู้เข้าอบรมเพิ่มเติมได้ที่หน้า <strong>คำสั่งซื้อของฉัน</strong>
                    </div>
                <?php else: ?>
                    <div style="display:flex;flex-direction:column;gap:0.85rem;">
                        <?php foreach ($items as $it): ?>
                            <?php
                            $itArr = is_array($it) ? $it : [];
                            $atts = $itArr['attendees'] ?? [];
                            if (is_string($atts) && $atts !== '') {
                                $decodedAtts = json_decode($atts, true);
                                $atts = is_array($decodedAtts) ? $decodedAtts : [];
                            } elseif (!is_array($atts)) {
                                $atts = [];
                            }

                            $courseTitle = $sotPickField($itArr, ['course_title', 'course_name', 'title', 'name']);
                            if ($courseTitle === '') {
                                $courseTitle = 'หลักสูตร #' . (int)($itArr['course_id'] ?? 0);
                            }

                            $batchText = $sotPickField($itArr, [
                                'batch_name',
                                'batch_label',
                                'batch_code',
                                'generation',
                                'batch_title',
                            ]);
                            $rawDateText = $sotPickField($itArr, [
                                'date_text',
                                'schedule_text',
                                'schedule_label',
                                'training_schedule',
                                'date_range',
                                'session_label',
                                'date_start',
                                'start_date',
                                'training_date',
                                'session_date',
                            ]);
                            if ($rawDateText === '' && $totalItemsCount === 1) {
                                $rawDateText = $sotPickField($order, [
                                    'date_text',
                                    'schedule_text',
                                    'schedule_label',
                                    'training_schedule',
                                    'date_start',
                                    'training_start_date',
                                ]);
                            }
                            $rawDateEnd = $sotPickField($itArr, ['date_end', 'end_date']);
                            $formattedDateText = $sotFormatThaiDate($rawDateText, $rawDateEnd);

                            $scheduleParts = [];
                            if ($batchText !== '') {
                                $scheduleParts[] = 'รุ่น: ' . $batchText;
                            }
                            if ($formattedDateText !== '') {
                                $scheduleParts[] = $formattedDateText;
                            }
                            $scheduleSummary = implode(' · ', $scheduleParts);

                            $attendeeCount = !empty($atts)
                                ? count($atts)
                                : max(1, (int)($itArr['quantity'] ?? $itArr['attendee_count'] ?? $itArr['qty'] ?? 1));

                            $unitPrice = (float)($itArr['unit_price'] ?? $itArr['price'] ?? 0);
                            $lineSub   = (float)($itArr['subtotal'] ?? $itArr['line_total'] ?? 0);
                            if ($unitPrice <= 0 && $lineSub > 0 && $attendeeCount > 0) {
                                $unitPrice = $lineSub / $attendeeCount;
                            }
                            ?>
                            <div style="border:1px solid var(--line);border-radius:8px;padding:0.9rem 1rem;">
                                <div style="font-weight:700;color:var(--ink);font-size:0.92rem;line-height:1.45;">
                                    หลักสูตร "<?= e($courseTitle) ?>"
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;margin-top:0.35rem;font-size:0.84rem;color:var(--muted);">
                                    <div><?= $scheduleSummary !== '' ? e($scheduleSummary) : 'ไม่ระบุรุ่น/วันที่อบรม' ?></div>
                                    <div style="white-space:nowrap;">
                                        <span>ผู้เรียน <?= $attendeeCount ?> ท่าน</span>
                                        <span style="margin:0 0.35rem;">·</span>
                                        <?php if (!$hasPaymentDue && $unitPrice <= 0): ?>
                                            <strong style="color:#15803d;">ฟรีไม่มีค่าใช้จ่าย</strong>
                                        <?php else: ?>
                                            <strong style="color:var(--ink);">ราคา <?= number_format($unitPrice, 2) ?> บาท/ท่าน</strong>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <?php if (!$hasPaymentDue): ?>
                                    <div style="margin-top:0.45rem;font-size:0.83rem;color:#15803d;font-weight:600;">
                                        ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($atts)): ?>
                                    <div style="background:#f8fafc;border-radius:6px;padding:0.65rem 0.8rem;margin-top:0.65rem;font-size:0.82rem;">
                                        <div style="font-weight:700;color:#475569;margin-bottom:0.45rem;">รายชื่อผู้เข้าอบรม (<?= count($atts) ?> ท่าน):</div>
                                        <div style="display:flex;flex-direction:column;gap:0.5rem;">
                                            <?php foreach ($atts as $idx => $att): ?>
                                                <?php
                                                if (is_string($att)) {
                                                    $attPrefix   = '';
                                                    $attFname    = trim($att);
                                                    $attLname    = '';
                                                    $attEmail    = '';
                                                    $attPhone    = '';
                                                    $attPin      = '';
                                                    $attOtherReq = '';
                                                } else {
                                                    $attPrefix = $sotPickField($att, ['prefix', 'prefix_name', 'p_prefix', 'u_prefix', 'title_prefix']);
                                                    $attFname  = $sotPickField($att, ['first_name', 'firstname', 'p_first_name', 'u_first_name']);
                                                    $attLname  = $sotPickField($att, ['last_name', 'lastname', 'p_last_name', 'u_last_name']);
                                                    if ($attFname === '' && $attLname === '') {
                                                        $fullRaw = $sotPickField($att, ['full_name', 'name']);
                                                        if ($fullRaw !== '') {
                                                            $splitName = preg_split('/\s+/u', $fullRaw, 2) ?: [];
                                                            $attFname  = $splitName[0] ?? '';
                                                            $attLname  = $splitName[1] ?? '';
                                                        }
                                                    }
                                                    $attEmail    = $sotPickField($att, ['email', 'p_email', 'u_email', 'learner_email']);
                                                    $attPhone    = $sotPickField($att, ['phone', 'tel', 'mobile', 'p_phone', 'u_phone', 'learner_phone']);
                                                    $attPin      = $sotPickField($att, ['pin_code', 'pin']);
                                                    $attOtherReq = $sotPickField($att, [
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
                                                }

                                                $fullDisplayName = trim(implode(' ', array_filter([$attPrefix, $attFname, $attLname])));
                                                ?>
                                                <div style="border-top:1px dashed #e2e8f0;padding-top:0.45rem;">
                                                    <div>
                                                        <strong><?= ($idx + 1) ?>. <?= e($fullDisplayName !== '' ? $fullDisplayName : '-') ?></strong>
                                                        <span style="color:#64748b;font-size:0.78rem;">
                                                            (คำนำหน้า: <?= e($attPrefix !== '' ? $attPrefix : '-') ?> · ชื่อ: <?= e($attFname !== '' ? $attFname : '-') ?> · นามสกุล: <?= e($attLname !== '' ? $attLname : '-') ?>)
                                                        </span>
                                                    </div>
                                                    <div style="color:#334155;margin-top:0.2rem;line-height:1.5;">
                                                        อีเมล: <?= e($attEmail !== '' ? $attEmail : '-') ?>
                                                        · โทร: <?= e($attPhone !== '' ? $attPhone : '-') ?>
                                                        <?php if ($attPin !== ''): ?>
                                                            · PIN: <code><?= e($attPin) ?></code>
                                                        <?php endif; ?>
                                                        · ความต้องการอื่นๆ: <?= e($attOtherReq !== '' ? $attOtherReq : '-') ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- กรอบความต้องการพิเศษเพิ่มเติม (ภาพรวม) + กรอบสรุปราคายอดเงิน -->
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1rem;align-items:start;margin-top:1.25rem;padding-top:1rem;border-top:1px solid var(--line);">
                    <div style="background:#f8fafc;border:1px solid var(--line);border-radius:8px;padding:0.95rem 1.05rem;font-size:0.88rem;">
                        <div style="font-weight:700;color:var(--ink);margin-bottom:0.4rem;">ความต้องการพิเศษเพิ่มเติม</div>
                        <div style="color:#334155;line-height:1.55;white-space:pre-line;">
                            <?= e($orderSpecialRequirements !== '' ? $orderSpecialRequirements : '-') ?>
                        </div>
                    </div>

                    <div style="background:#f8fafc;border:1px solid var(--line);border-radius:8px;padding:0.95rem 1.05rem;font-size:0.88rem;">
                        <div style="display:flex;justify-content:space-between;padding:0.3rem 0;">
                            <span style="color:var(--muted);">ยอดรวมก่อนภาษี</span>
                            <span><?= number_format($displaySubtotal, 2) ?> บาท</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:0.3rem 0;">
                            <span style="color:var(--muted);">ภาษีมูลค่าเพิ่ม VAT<?= $vatRate !== null ? ' (' . rtrim(rtrim(number_format($vatRate, 2), '0'), '.') . '%)' : '' ?></span>
                            <span>+<?= number_format($displayVatAmount, 2) ?> บาท</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:0.3rem 0;border-bottom:1px solid var(--line);">
                            <span style="color:var(--muted);">หัก ณ ที่จ่าย WHT<?= $whtRate !== null ? ' (' . rtrim(rtrim(number_format($whtRate, 2), '0'), '.') . '%)' : '' ?></span>
                            <span>-<?= number_format($displayWhtAmount, 2) ?> บาท</span>
                        </div>
                        <div style="display:flex;justify-content:space-between;padding:0.65rem 0 0;font-size:1.05rem;font-weight:700;color:#15803d;">
                            <span>ยอดสุทธิทั้งสิ้น</span>
                            <span><?= number_format($displayGrandTotal, 2) ?> บาท</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ปุ่มนำทางต่อ -->
            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;justify-content:center;">
                <a href="<?= e(url('/my-orders')) ?>" class="btn btn--primary"
                   style="padding:0.65rem 1.3rem;border-radius:8px;background:#16a34a;color:#fff;text-decoration:none;font-weight:600;font-size:0.9rem;">
                    ไปที่หน้าคำสั่งซื้อของฉัน
                </a>
                <a href="<?= e(url('/dashboard')) ?>" class="btn"
                   style="padding:0.65rem 1.3rem;border-radius:8px;border:1px solid var(--line);background:#fff;color:var(--ink);text-decoration:none;font-weight:600;font-size:0.9rem;">
                    กลับแดชบอร์ด
                </a>
            </div>

        </div>
    </div>
</section>

<script>
	document.addEventListener('DOMContentLoaded', function() {
		const clearKeys = [
			'sot_checkout_step2_draft',
			'sot_checkout_draft',
			'checkout_draft',
			'sot_cart_draft',
			'sot_cart_items',
			'cart_items'
		];
		[window.sessionStorage, window.localStorage].forEach(store => {
			if (!store) return;
			try {
				clearKeys.forEach(k => store.removeItem(k));
				const toDelete = [];
				for (let i = 0; i < store.length; i++) {
					const k = store.key(i);
					if (k && (/checkout/i.test(k) || /^sot_cart/i.test(k))) {
						toDelete.push(k);
					}
				}
				toDelete.forEach(k => store.removeItem(k));
				store.setItem('sot_checkout_just_completed', String(Date.now()));
			} catch (e) {}
		});
	});
</script>
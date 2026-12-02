<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : my-orders.php
 * Module       : Auth View (My Orders)
 * Description  : หน้า "คำสั่งซื้อของฉัน" แสดงชื่อหลักสูตรเต็ม บรรทัดล่างมีวันที่
 *                อยู่บรรทัดเดียวกับจำนวนผู้เข้าอบรมและราคาต่อหน่วย
 * ============================================================================
 */

declare(strict_types=1);

$orders       = is_array($orders ?? null) ? $orders : [];
$statusLabels = is_array($statusLabels ?? null) ? $statusLabels : [];
$searchQuery  = trim((string)($searchQuery ?? ($_GET['q'] ?? '')));
$statusFilter = strtolower(trim((string)($statusFilter ?? ($_GET['status'] ?? ''))));
$pagination   = is_array($pagination ?? null) ? $pagination : [];
$currentPage  = max(1, (int)($pagination['current_page'] ?? ($_GET['page'] ?? 1)));
$totalPages   = max(1, (int)($pagination['total_pages'] ?? 1));
$totalItems   = max(0, (int)($pagination['total_items'] ?? ($totalOrders ?? count($orders))));
$perPage      = max(1, (int)($pagination['per_page'] ?? 25));

$defaultStatusLabels = [
    'pending'               => 'รอการชำระ',
    'awaiting_verification' => 'กำลังตรวจสอบ',
    'pending_approval'      => 'รอการอนุมัติ',
    'paid'                  => 'ชำระเงินแล้ว',
    'cancelled'             => 'ยกเลิก',
    'refunded'              => 'คืนเงิน',
];

$statusFilterOptions = [
    ''                      => 'ทุกสถานะ',
    'pending'               => 'รอการชำระ',
    'awaiting_verification' => 'กำลังตรวจสอบ',
    'paid_pending_approved' => 'ชำระเงินแล้ว / รอการอนุมัติ / อนุมัติแล้ว',
    'cancelled'             => 'ยกเลิก',
    'refunded'              => 'คืนเงิน',
];

$buildPageUrl = static function (int $targetPage) use ($searchQuery, $statusFilter): string {
    $params = [];
    if ($searchQuery !== '') {
        $params['q'] = $searchQuery;
    }
    if ($statusFilter !== '') {
        $params['status'] = $statusFilter;
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    return url('my-orders' . (!empty($params) ? '?' . http_build_query($params) : ''));
};

$highlightSearch = static function (string $text) use ($searchQuery): string {
    $escapedText = e($text);
    if ($searchQuery === '' || $text === '') {
        return $escapedText;
    }

    $quoted = preg_quote($searchQuery, '/');
    if ($quoted === '') {
        return $escapedText;
    }

    $highlighted = preg_replace_callback(
        '/' . $quoted . '/iu',
        static fn(array $m): string => '<mark class="mo-hl">' . e($m[0]) . '</mark>',
        $text
    );

    return is_string($highlighted) ? $highlighted : $escapedText;
};
?>

<style>
.mo-filter-bar{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-bottom:16px}
.mo-search-input{padding:7px 12px;border:1px solid #ced4da;border-radius:6px;font-size:0.875rem;min-width:350px;color:#212529}
.mo-search-input:focus{outline:none;border-color:#0d6efd;box-shadow:0 0 0 0.15rem rgba(13,110,253,0.15)}
.mo-status-select{padding:7px 10px;border:1px solid #ced4da;border-radius:6px;font-size:0.875rem;background:#fff;color:#212529}
.mo-btn-search{padding:7px 14px;border:none;border-radius:6px;background:#0d6efd;color:#fff;font-size:0.875rem;font-weight:600;cursor:pointer}
.mo-btn-search:hover{background:#0b5ed7}
.mo-btn-reset,.mo-btn-collapse{padding:7px 12px;border:1px solid #ced4da;border-radius:6px;background:#fff;color:#495057;text-decoration:none;font-size:0.85rem;font-weight:500;cursor:pointer}
.mo-btn-reset:hover,.mo-btn-collapse:hover{background:#f8f9fa}
.mo-hl{background:#fef08a;color:#111827;padding:0 2px;border-radius:2px;font-weight:inherit}
.mo-detail-row{background:#fcfcfd;border-bottom:1px solid #dee2e6}
.mo-detail-box{padding:12px 14px;border-left:3px solid #93c5fd;background:#fff;border-radius:4px}
.mo-detail-head{display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:8px;font-size:0.84rem;font-weight:700;color:#495057}
.mo-item-card{border-top:1px solid #eef2f6;padding-top:8px;margin-top:8px}
.mo-item-card:first-child{border-top:none;padding-top:0;margin-top:0}
.mo-batch-no{color:#64748b;font-weight:500;margin-right:6px}
.mo-date-text{color:#0d6efd;font-weight:500;margin-right:6px}
.mo-time-text{color:#15803d;font-weight:500}
.mo-att-panel{margin-top:8px;padding:8px 10px;background:#f8fafc;border-radius:4px}
.mo-att-table{width:100%;border-collapse:collapse;font-size:0.8rem;background:transparent}
.mo-att-table th{padding:5px 8px;color:#64748b;font-weight:600;border-bottom:1px solid #e2e8f0;text-align:left}
.mo-att-table td{padding:5px 8px;color:#334155;border-bottom:1px solid #f1f5f9}
.mo-pagination-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-top:18px;padding-top:14px;border-top:1px solid #e9ecef;font-size:0.85rem;color:#6c757d}
.mo-page-links{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.mo-page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border:1px solid #dee2e6;border-radius:6px;background:#fff;color:#212529;text-decoration:none;font-weight:500}
.mo-page-btn:hover{background:#f1f5f9;border-color:#cbd5e1}
.mo-page-btn.active{background:#0d6efd;border-color:#0d6efd;color:#fff;font-weight:600}
@media (max-width:576px){
    .mo-search-input,.mo-status-select{min-width:100%}
}
</style>

<div style="max-width: 1200px; margin: 30px auto; padding: 0 15px;">
    <div style="display: flex; flex-wrap: wrap; gap: 20px;">

        <!-- เมนูด้านซ้าย (Sidebar) - ไฮไลท์ "คำสั่งซื้อของฉัน" -->
        <div style="flex: 1; min-width: 250px; max-width: 280px;">
            <div style="background: #fff; border: 1px solid #dee2e6; border-radius: 6px; overflow: hidden; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);">
                <a href="<?= e(url('dashboard')) ?>" style="display: block; padding: 12px 20px; color: #212529; text-decoration: none;">ภาพรวมระบบ (Overview)</a>
                <a href="<?= e(url('my-orders')) ?>" style="display: block; padding: 12px 20px; background: #0d6efd; color: #fff; text-decoration: none; font-weight: 500; border-top: 1px solid #dee2e6;">คำสั่งซื้อของฉัน</a>
                <a href="<?= e(url('my-courses')) ?>" style="display: block; padding: 12px 20px; color: #212529; text-decoration: none; border-top: 1px solid #dee2e6;">หลักสูตรของฉัน</a>
                <a href="<?= e(url('profile')) ?>" style="display: block; padding: 12px 20px; color: #212529; text-decoration: none; border-top: 1px solid #dee2e6;">แก้ไขข้อมูลส่วนตัว</a>
                <a href="<?= e(url('auth/logout')) ?>" style="display: block; padding: 12px 20px; color: #dc3545; text-decoration: none; border-top: 1px solid #dee2e6;">ออกจากระบบ</a>
            </div>
        </div>

        <!-- พื้นที่แสดงข้อมูลฝั่งขวา (Main Content) -->
        <div style="flex: 3; min-width: 300px;">
            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div style="background:#f0fdf4;color:#166534;border:1px solid #bbf7d0;padding:12px 16px;border-radius:6px;margin-bottom:16px;font-weight:600;">
                    <?= htmlspecialchars((string)$_SESSION['flash_success'], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <?php unset($_SESSION['flash_success']); ?>
            <?php endif; ?>

            <div style="background: #fff; border: 1px solid #dee2e6; border-radius: 6px; padding: 25px; box-shadow: 0 0.125rem 0.25rem rgba(0,0,0,0.075);">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;margin-bottom:16px;">
                    <div>
                        <h3 style="margin:0;font-weight:700;color:#212529;">คำสั่งซื้อของฉัน</h3>
                        <div style="font-size:0.85rem;color:#6c757d;margin-top:4px;">คลิกที่ <strong>เลขที่คำสั่งซื้อ</strong> เพื่อดูหลักสูตรที่สั่งซื้อ และคลิกที่ <strong>หลักสูตร</strong> เพื่อดูรายชื่อผู้เข้าอบรม</div>
                    </div>

                    <form method="get" action="<?= e(url('my-orders')) ?>" class="mo-filter-bar" style="margin-bottom:0;">
                        <select name="status" class="mo-status-select" aria-label="กรองตามสถานะคำสั่งซื้อ">
                            <?php foreach ($statusFilterOptions as $optVal => $optLabel): ?>
                                <option value="<?= e($optVal) ?>" <?= ($statusFilter === $optVal) ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text"
                               name="q"
                               value="<?= e($searchQuery) ?>"
                               placeholder="ค้นหาคำสั่งซื้อ INV QUO หลักสูตร วันที่ ชื่อ..."
                               class="mo-search-input"
                               aria-label="ค้นหาคำสั่งซื้อ INV QUO หลักสูตร วันที่ ชื่อผู้เข้าเรียน">
                        <button type="submit" class="mo-btn-search">ค้นหา</button>
                        <?php if ($searchQuery !== '' || $statusFilter !== ''): ?>
                            <a href="<?= e(url('my-orders')) ?>" class="mo-btn-reset">ล้างค่า</a>
                        <?php endif; ?>
                    </form>
                </div>

                <?php if (empty($orders)): ?>
                    <div style="text-align:center;padding:36px 16px;color:#6c757d;border-top:1px solid #dee2e6;">
                        <?= ($searchQuery !== '' || $statusFilter !== '') ? 'ไม่พบรายการคำสั่งซื้อที่ตรงกับเงื่อนไขที่เลือก' : 'ยังไม่มีรายการคำสั่งซื้อในระบบ' ?>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                            <thead>
                                <tr style="background:#f8f9fa;border-top:1px solid #dee2e6;border-bottom:2px solid #dee2e6;text-align:left;">
                                    <th style="padding:10px 12px;">คำสั่งซื้อ</th>
                                    <th style="padding:10px 12px;">ใบเสนอราคา / ใบแจ้งค่าบริการ</th>
                                    <th style="padding:10px 12px;text-align:right;">ยอดสุทธิ</th>
                                    <th style="padding:10px 12px;text-align:center;">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $idx => $ord): ?>
                                    <?php
                                    $orderId     = (int)($ord['id'] ?? 0);
                                    $detailRowId = 'order-detail-' . $idx . '-' . $orderId;
                                    $grandTotal  = (float)($ord['grand_total'] ?? 0);
                                    $hasPaidDue  = round($grandTotal, 2) > 0.0;
                                    $rawStatus   = strtolower(trim((string)($ord['payment_status'] ?? 'pending')));
                                    $orderNo     = trim((string)($ord['order_no'] ?? ''));
                                    $quoNo       = trim((string)($ord['quotation_no'] ?? ''));
                                    $iveNo       = trim((string)($ord['invoice_no'] ?? ''));
                                    $items       = is_array($ord['items'] ?? null) ? $ord['items'] : [];

                                    $isSingleApprovedBatch = ($rawStatus === 'paid')
                                        && (count($items) === 1)
                                        && (strtolower(trim((string)($items[0]['batch_approval_status'] ?? ''))) === 'approved');

                                    $isOrderFullyApproved = !empty($ord['_is_fully_approved']);
                                    if (!$isOrderFullyApproved && in_array($rawStatus, ['paid', 'pending_approval'], true) && !empty($items)) {
                                        $allApproved = true;
                                        foreach ($items as $chkIt) {
                                            if (strtolower(trim((string)($chkIt['batch_approval_status'] ?? ''))) !== 'approved') {
                                                $allApproved = false;
                                                break;
                                            }
                                        }
                                        $isOrderFullyApproved = $allApproved;
                                    }

                                    $canPay = in_array($rawStatus, ['pending'], true) && $hasPaidDue;

                                    $statusPalette = [
                                        'pending'               => ['label' => 'รอการชำระ',     'bg' => '#fef9c3', 'color' => '#854d0e'],
                                        'awaiting_verification' => ['label' => 'กำลังตรวจสอบ', 'bg' => '#e0f2fe', 'color' => '#075985'],
                                        'pending_approval'      => ['label' => 'รอการอนุมัติ',  'bg' => '#ffedd5', 'color' => '#9a3412'],
                                        'paid'                  => ['label' => 'ชำระเงินแล้ว',  'bg' => '#dcfce7', 'color' => '#166534'],
                                        'cancelled'             => ['label' => 'ยกเลิก',        'bg' => '#fee2e2', 'color' => '#991b1b'],
                                        'refunded'              => ['label' => 'คืนเงิน',        'bg' => '#f3e8ff', 'color' => '#6b21a8'],
                                    ];

                                    $stMeta = $statusPalette[$rawStatus] ?? [
                                        'label' => $defaultStatusLabels[$rawStatus] ?? $rawStatus,
                                        'bg'    => '#f1f5f9',
                                        'color' => '#334155',
                                    ];

                                    if (isset($statusLabels[$rawStatus])) {
                                        $customLabel = $statusLabels[$rawStatus];
                                        if (is_array($customLabel)) {
                                            if (!empty($customLabel['label']) && is_scalar($customLabel['label'])) {
                                                $stMeta['label'] = trim((string)$customLabel['label']);
                                            }
                                            if (!empty($customLabel['bg']) && is_string($customLabel['bg'])) {
                                                $stMeta['bg'] = $customLabel['bg'];
                                            }
                                            if (!empty($customLabel['color']) && is_string($customLabel['color'])) {
                                                $stMeta['color'] = $customLabel['color'];
                                            }
                                        } elseif (is_scalar($customLabel) && trim((string)$customLabel) !== '') {
                                            $stMeta['label'] = trim((string)$customLabel);
                                        }
                                    }

                                    $orderIsApproved = in_array($rawStatus, ['paid', 'pending_approval'], true) && ($isSingleApprovedBatch || $isOrderFullyApproved);
                                    if ($orderIsApproved) {
                                        $stMeta['label'] = 'อนุมัติแล้ว';
                                        $stMeta['bg']    = '#dcfce7';
                                        $stMeta['color'] = '#166534';
                                    }

                                    $autoExpandOrder = false;
                                    $matchedItemIds = [];
                                    if ($searchQuery !== '') {
                                        $needle = mb_strtolower($searchQuery, 'UTF-8');
                                        foreach ($items as $chkIt) {
                                            $cTitle = mb_strtolower(trim((string)($chkIt['course_title'] ?? $chkIt['course_name'] ?? '')), 'UTF-8');
                                            $bNo    = trim((string)($chkIt['batch_no'] ?? ''));
                                            $dText  = trim((string)($chkIt['date_text'] ?? $chkIt['start_date'] ?? $chkIt['training_date'] ?? $chkIt['session_date'] ?? ''));
                                            $tText  = trim((string)($chkIt['time_text'] ?? ''));
                                            $searchSchedule = mb_strtolower(trim($bNo . ' ' . $dText . ' ' . $tText), 'UTF-8');
                                            $itemHit = str_contains($cTitle, $needle) || str_contains($searchSchedule, $needle);

                                            $attHit = false;
                                            foreach ((is_array($chkIt['attendees'] ?? null) ? $chkIt['attendees'] : []) as $chkAtt) {
                                                $aName = mb_strtolower(trim(
                                                    (string)($chkAtt['prefix'] ?? '') . ' '
                                                    . (string)($chkAtt['first_name'] ?? '') . ' '
                                                    . (string)($chkAtt['last_name'] ?? '')
                                                ), 'UTF-8');
                                                if ($aName !== '' && str_contains($aName, $needle)) {
                                                    $attHit = true;
                                                    break;
                                                }
                                            }

                                            if ($itemHit || $attHit) {
                                                $autoExpandOrder = true;
                                                if ($attHit) {
                                                    $matchedItemIds[(int)($chkIt['id'] ?? 0)] = true;
                                                }
                                            }
                                        }
                                    }
                                    ?>
                                    <tr style="border-bottom:1px solid #dee2e6;">
                                        <td style="padding:10px 12px;vertical-align:top;">
                                            <button type="button"
                                                    class="js-toggle-order"
                                                    data-target="<?= htmlspecialchars($detailRowId, ENT_QUOTES, 'UTF-8') ?>"
                                                    aria-expanded="<?= $autoExpandOrder ? 'true' : 'false' ?>"
                                                    style="background:none;border:none;padding:0;margin:0;cursor:pointer;text-align:left;display:inline-flex;align-items:center;gap:6px;color:#0d6efd;font-weight:700;font-size:0.92rem;">
                                                <span class="sot-arrow" style="display:inline-block;font-size:0.75rem;transition:transform 0.15s;<?= $autoExpandOrder ? 'transform:rotate(90deg);' : '' ?>">▶</span>
                                                <span><?= $orderNo !== '' ? $highlightSearch($orderNo) : '-' ?></span>
                                            </button>
                                            <div style="font-size:0.78rem;color:#6c757d;margin-top:2px;padding-left:14px;"><?= e((string)($ord['created_at'] ?? '')) ?></div>
                                        </td>
                                        <td style="padding:10px 12px;vertical-align:top;">
                                            <?php if ($hasPaidDue): ?>
                                                <?php if ($quoNo !== ''): ?>
                                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:5px;">
                                                        <span style="color:#6c757d;font-size:0.82rem;">QUO:</span>
                                                        <strong style="color:#212529;"><?= $highlightSearch($quoNo) ?></strong>
                                                        <?php if ($orderId > 0): ?>
                                                            <a href="<?= e(url('my-orders/document?order_id=' . $orderId . '&type=quo')) ?>" target="_blank" style="display:inline-block;padding:2px 7px;border-radius:4px;border:1px solid #ced4da;background:#f8f9fa;color:#212529;text-decoration:none;font-size:0.74rem;font-weight:600;">ดาวน์โหลด</a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if ($iveNo !== ''): ?>
                                                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
                                                        <span style="color:#6c757d;font-size:0.82rem;">IVE:</span>
                                                        <strong style="color:#0d6efd;"><?= $highlightSearch($iveNo) ?></strong>
                                                        <?php if ($orderId > 0): ?>
                                                            <a href="<?= e(url('my-orders/document?order_id=' . $orderId . '&type=ive')) ?>" target="_blank" style="display:inline-block;padding:2px 7px;border-radius:4px;border:1px solid #badbcc;background:#d1e7dd;color:#0f5132;text-decoration:none;font-size:0.74rem;font-weight:600;">ดาวน์โหลด</a>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <div style="font-size:0.8rem;color:#15803d;font-weight:600;line-height:1.45;">
                                                    -
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="padding:10px 12px;text-align:right;font-weight:700;vertical-align:top;"><?= ($grandTotal>0?number_format($grandTotal, 2).' บาท':'หลักสูตรฟรี') ?></td>
                                        <td style="padding:10px 12px;text-align:center;vertical-align:top;">
                                            <div>
                                                <span style="display:inline-block;padding:3px 10px;border-radius:999px;font-size:0.78rem;font-weight:600;background:<?= e($stMeta['bg']) ?>;color:<?= e($stMeta['color']) ?>;">
                                                    <?= e($stMeta['label']) ?>
                                                </span>
                                            </div>
                                            <?php if ($canPay && $orderId > 0): ?>
                                                <div style="margin-top:6px;">
                                                    <a href="<?= e(url('payment?order_id=' . $orderId)) ?>"
                                                       style="display:inline-block;padding:3px 10px;border-radius:5px;background:#198754;color:#fff;text-decoration:none;font-size:0.76rem;font-weight:600;">
                                                        แจ้งชำระ
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                    <!-- แถวขยาย Detail หลักสูตรในคำสั่งซื้อ -->
                                    <tr id="<?= htmlspecialchars($detailRowId, ENT_QUOTES, 'UTF-8') ?>" class="mo-detail-row" style="display:<?= $autoExpandOrder ? 'table-row' : 'none' ?>;">
                                        <td colspan="4" style="padding:10px 14px;">
                                            <div class="mo-detail-box">
                                                <div class="mo-detail-head">
                                                    <span>หลักสูตรที่สั่งซื้อใน <?= e($orderNo !== '' ? $orderNo : '-') ?> (<?= count($items) ?> รายการ)</span>
                                                    <button type="button" class="mo-btn-collapse js-collapse-order" data-target="<?= htmlspecialchars($detailRowId, ENT_QUOTES, 'UTF-8') ?>" style="padding:3px 8px;font-size:0.76rem;">พับเก็บ</button>
                                                </div>

                                                <?php if (empty($items)): ?>
                                                    <div style="font-size:0.84rem;color:#6c757d;">ไม่พบข้อมูลรายการหลักสูตร</div>
                                                <?php else: ?>
                                                    <?php foreach ($items as $itemIdx => $it): ?>
                                                        <?php
                                                        $itemId      = (int)($it['id'] ?? 0);
                                                        $attPanelId  = 'att-panel-' . $idx . '-' . $itemIdx . '-' . $itemId;
                                                        $attendees   = is_array($it['attendees'] ?? null) ? $it['attendees'] : [];
                                                        $autoExpandAtt = !empty($matchedItemIds[$itemId]);

                                                        $courseTitle = trim((string)($it['course_title'] ?? $it['course_name'] ?? ''));
                                                        if ($courseTitle === '') {
                                                            $courseTitle = 'หลักสูตร #' . (int)($it['course_id'] ?? 0);
                                                        }

                                                        $itemBadge = null;
                                                        if (in_array($rawStatus, ['paid', 'pending_approval'], true)) {
                                                            $batchApprovalStatus = strtolower(trim((string)($it['batch_approval_status'] ?? '')));
                                                            if ($batchApprovalStatus === 'approved' && !$orderIsApproved) {
                                                                $itemBadge = [
                                                                    'label' => 'อนุมัติแล้ว',
                                                                    'bg'    => '#dcfce7',
                                                                    'color' => '#166534',
                                                                ];
                                                            } elseif ($batchApprovalStatus !== 'approved') {
                                                                $itemBadge = [
                                                                    'label' => 'รออนุมัติ',
                                                                    'bg'    => '#ffedd5',
                                                                    'color' => '#9a3412',
                                                                ];
                                                            }
                                                        }

                                                        $batchNoText = trim((string)($it['batch_no'] ?? ''));
                                                        $dateTextVal = trim((string)($it['date_text'] ?? $it['start_date'] ?? $it['training_date'] ?? $it['session_date'] ?? ''));
                                                        $timeTextVal = trim((string)($it['time_text'] ?? ''));

                                                        $attendeeCount = !empty($attendees)
                                                            ? count($attendees)
                                                            : max(1, (int)($it['quantity'] ?? 1));

                                                        $unitPrice = (float)($it['unit_price'] ?? 0);
                                                        if ($unitPrice <= 0 && (float)($it['subtotal'] ?? 0) > 0 && $attendeeCount > 0) {
                                                            $unitPrice = (float)$it['subtotal'] / $attendeeCount;
                                                        }
                                                        ?>
                                                        <div class="mo-item-card">
                                                            <button type="button"
                                                                    class="js-toggle-attendees"
                                                                    data-target="<?= htmlspecialchars($attPanelId, ENT_QUOTES, 'UTF-8') ?>"
                                                                    aria-expanded="<?= $autoExpandAtt ? 'true' : 'false' ?>"
                                                                    style="width:100%;background:none;border:none;padding:2px 0;cursor:pointer;display:flex;align-items:flex-start;gap:8px;text-align:left;">
                                                                <span class="sot-item-arrow" style="font-size:0.72rem;color:#0d6efd;margin-top:4px;flex-shrink:0;transition:transform 0.15s;<?= $autoExpandAtt ? 'transform:rotate(90deg);' : '' ?>">▶</span>
                                                                <div style="flex:1;min-width:0;">
                                                                    <div style="font-weight:600;color:#212529;font-size:0.88rem;line-height:1.45;">
                                                                        <span><?= $highlightSearch($courseTitle) ?></span>
                                                                        <?php if ($itemBadge !== null): ?>
                                                                            <span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:0.72rem;font-weight:600;white-space:nowrap;vertical-align:middle;margin-left:6px;background:<?= e($itemBadge['bg']) ?>;color:<?= e($itemBadge['color']) ?>;">
                                                                                <?= e($itemBadge['label']) ?>
                                                                            </span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-top:3px;font-size:0.8rem;">
                                                                        <div>
                                                                            <?php if ($batchNoText !== ''): ?>
                                                                                <span class="mo-batch-no"><?= $highlightSearch($batchNoText) ?></span>
                                                                            <?php endif; ?>
                                                                            <?php if ($dateTextVal !== ''): ?>
                                                                                <span class="mo-date-text"><?= $highlightSearch($dateTextVal) ?></span>
                                                                            <?php endif; ?>
                                                                            <?php if ($timeTextVal !== ''): ?>
                                                                                <span class="mo-time-text"><?= $highlightSearch($timeTextVal) ?></span>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                        <div style="white-space:nowrap;color:#64748b;">
                                                                            <span><?= $attendeeCount ?> ท่าน</span>
                                                                            <span style="margin:0 6px;">·</span>
                                                                            <?php if (!$hasPaidDue && $unitPrice <= 0): ?>
                                                                                <strong style="color:#15803d;">ฟรี</strong>
                                                                            <?php else: ?>
                                                                                <strong style="color:#334155;"><?= number_format($unitPrice, 2) ?> บาท/ท่าน</strong>
                                                                            <?php endif; ?>
                                                                        </div>
                                                                    </div>
                                                                </div>
                                                            </button>

                                                            <!-- กล่องขยายรายชื่อผู้เข้าอบรมในหลักสูตร -->
                                                            <div id="<?= htmlspecialchars($attPanelId, ENT_QUOTES, 'UTF-8') ?>" class="mo-att-panel" style="display:<?= $autoExpandAtt ? 'block' : 'none' ?>;">
                                                                <?php if (empty($attendees)): ?>
                                                                    <div style="font-size:0.8rem;color:#6c757d;">ยังไม่มีการระบุรายชื่อผู้เข้าอบรม</div>
                                                                <?php else: ?>
                                                                    <table class="mo-att-table">
                                                                        <thead>
                                                                            <tr>
                                                                                <th style="width:36px;">#</th>
                                                                                <th>ชื่อ - นามสกุล</th>
                                                                                <th>อีเมล / โทรศัพท์</th>
                                                                                <th style="text-align:center;">รหัส PIN</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            <?php foreach ($attendees as $aIdx => $att): ?>
                                                                                <?php
                                                                                $fullName = trim(
                                                                                    (string)($att['prefix'] ?? '') . ' '
                                                                                    . (string)($att['first_name'] ?? '') . ' '
                                                                                    . (string)($att['last_name'] ?? '')
                                                                                );
                                                                                $contactInfo = trim(
                                                                                    (string)($att['email'] ?? '')
                                                                                    . (((string)($att['email'] ?? '') !== '' && (string)($att['phone'] ?? '') !== '') ? ' · ' : '')
                                                                                    . (string)($att['phone'] ?? '')
                                                                                );
                                                                                ?>
                                                                                <tr>
                                                                                    <td style="color:#94a3b8;"><?= $aIdx + 1 ?></td>
                                                                                    <td style="font-weight:600;color:#1e293b;"><?= $fullName !== '' ? $highlightSearch($fullName) : '-' ?></td>
                                                                                    <td><?= e($contactInfo !== '' ? $contactInfo : '-') ?></td>
                                                                                    <td style="text-align:center;font-family:monospace;"><?= e((string)($att['pin_code'] ?? '-')) ?></td>
                                                                                </tr>
                                                                            <?php endforeach; ?>
                                                                        </tbody>
                                                                    </table>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($totalItems > 0): ?>
                        <div class="mo-pagination-bar">
                            <div>
                                แสดงหน้า <?= $currentPage ?> จาก <?= $totalPages ?> (ทั้งหมด <?= $totalItems ?> รายการ · หน้าละ <?= $perPage ?> คำสั่งซื้อ)
                            </div>
                            <?php if ($totalPages > 1): ?>
                                <div class="mo-page-links">
                                    <?php if ($currentPage > 1): ?>
                                        <a href="<?= e($buildPageUrl($currentPage - 1)) ?>" class="mo-page-btn">&laquo; ก่อนหน้า</a>
                                    <?php endif; ?>
                                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                        <a href="<?= e($buildPageUrl($p)) ?>" class="mo-page-btn <?= ($p === $currentPage) ? 'active' : '' ?>"><?= $p ?></a>
                                    <?php endfor; ?>
                                    <?php if ($currentPage < $totalPages): ?>
                                        <a href="<?= e($buildPageUrl($currentPage + 1)) ?>" class="mo-page-btn">ถัดไป &raquo;</a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<script>
document.addEventListener('click', function (ev) {
    var collapseBtn = ev.target.closest('.js-collapse-order');
    if (collapseBtn) {
        var cRowId = collapseBtn.getAttribute('data-target');
        var cRow = cRowId ? document.getElementById(cRowId) : null;
        if (cRow) {
            cRow.style.display = 'none';
            var toggleBtn = document.querySelector('.js-toggle-order[data-target="' + cRowId + '"]');
            if (toggleBtn) {
                toggleBtn.setAttribute('aria-expanded', 'false');
                var tArrow = toggleBtn.querySelector('.sot-arrow');
                if (tArrow) tArrow.style.transform = 'rotate(0deg)';
            }
        }
        return;
    }

    var orderBtn = ev.target.closest('.js-toggle-order');
    if (orderBtn) {
        var rowId = orderBtn.getAttribute('data-target');
        var row = rowId ? document.getElementById(rowId) : null;
        if (!row) return;
        var isOpen = row.style.display !== 'none';
        row.style.display = isOpen ? 'none' : 'table-row';
        orderBtn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
        var arrow = orderBtn.querySelector('.sot-arrow');
        if (arrow) {
            arrow.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(90deg)';
        }
        return;
    }

    var attBtn = ev.target.closest('.js-toggle-attendees');
    if (attBtn) {
        var panelId = attBtn.getAttribute('data-target');
        var panel = panelId ? document.getElementById(panelId) : null;
        if (!panel) return;
        var panelOpen = panel.style.display !== 'none';
        panel.style.display = panelOpen ? 'none' : 'block';
        attBtn.setAttribute('aria-expanded', panelOpen ? 'false' : 'true');
        var itemArrow = attBtn.querySelector('.sot-item-arrow');
        if (itemArrow) {
            itemArrow.style.transform = panelOpen ? 'rotate(0deg)' : 'rotate(90deg)';
        }
    }
});
</script>
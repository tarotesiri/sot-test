<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : payment-form.php
 * Module       : Module 7 - Payment & Approval Workflow
 * Description  : แบบฟอร์มแจ้งชำระเงินสำหรับลูกค้า (ดีไซน์ใหม่เข้ากับธีม SOT)
 *                ให้กรอกเลขที่ใบสั่งซื้อ/ใบแจ้งหนี้ และอัปโหลดหลักฐานการโอน
 *                เพื่อให้ Admin ตรวจสอบ จับคู่ order_id และเปลี่ยนสถานะต่อไป
 * ============================================================================
 */

declare(strict_types=1);

$actionUrl = isset($formAction) && is_string($formAction) && $formAction !== ''
    ? $formAction
    : (function_exists('url') ? url('payment/submit') : '/payment/submit');

$isLoggedIn         = !empty($isLoggedIn);
$loggedInUser       = is_array($loggedInUser ?? null) ? $loggedInUser : [];
$orderPrefill       = is_array($orderPrefill ?? null) ? $orderPrefill : null;
$orderIgnoredNotice = isset($orderIgnoredNotice) && is_string($orderIgnoredNotice) && $orderIgnoredNotice !== ''
    ? $orderIgnoredNotice
    : null;

$v = static function (string $key, string $default = '') use ($isLoggedIn, $loggedInUser, $orderPrefill): string {
    if (isset($_POST[$key])) {
        return htmlspecialchars((string)$_POST[$key], ENT_QUOTES, 'UTF-8');
    }

    $val = $default;
    if ($isLoggedIn) {
        if ($key === 'contact_name' && !empty($loggedInUser['name'])) {
            $val = (string)$loggedInUser['name'];
        } elseif ($key === 'phone' && !empty($loggedInUser['phone'])) {
            $val = (string)$loggedInUser['phone'];
        } elseif ($key === 'company_name' && !empty($loggedInUser['company_name'])) {
            $val = (string)$loggedInUser['company_name'];
        }
    }

    if ($isLoggedIn && $orderPrefill !== null) {
        if ($key === 'order_ref_no' && !empty($orderPrefill['order_ref_no'])) {
            $val = (string)$orderPrefill['order_ref_no'];
        } elseif ($key === 'transfer_amount' && isset($orderPrefill['grand_total']) && (string)$orderPrefill['grand_total'] !== '') {
            $val = (string)$orderPrefill['grand_total'];
        }
    }

    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
};

$banks = is_array($banks ?? null) ? $banks : [
    'ธนาคารกสิกรไทย (KBANK)',
    'ธนาคารไทยพาณิชย์ (SCB)',
    'ธนาคารกรุงเทพ (BBL)',
    'ธนาคารกรุงไทย (KTB)',
    'ธนาคารทหารไทยธนชาต (TTB)',
    'ธนาคารกรุงศรีอยุธยา (BAY)',
    'PromptPay / โอนผ่าน QR',
    'อื่นๆ',
];

$rawTransferDt = trim((string)($_POST['transfer_datetime'] ?? ''));
$defaultDate = trim((string)($_POST['transfer_date'] ?? ''));
$defaultTime = trim((string)($_POST['transfer_time'] ?? ''));

if (($defaultDate === '' || $defaultTime === '') && $rawTransferDt !== '') {
    if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:[T\s]+(\d{2}:\d{2}))?/', $rawTransferDt, $m)) {
        if ($defaultDate === '') {
            $defaultDate = $m[1];
        }
        if ($defaultTime === '' && !empty($m[2])) {
            $defaultTime = $m[2];
        }
    }
}
if ($defaultDate === '') {
    $defaultDate = date('Y-m-d');
}
if ($defaultTime === '') {
    $defaultTime = date('H:i');
}

$prefilledOrderId = ($isLoggedIn && $orderPrefill !== null) ? (int)($orderPrefill['order_id'] ?? 0) : 0;
?>

<style>
.sot-pay-wrap {
    max-width: 960px;
    margin: 28px auto 44px;
    padding: 0 16px;
}
.sot-pay-hero {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 18px;
}
.sot-pay-title {
    margin: 0;
    font-size: 1.55rem;
    font-weight: 700;
    color: #0f172a;
}
.sot-pay-subtitle {
    margin: 4px 0 0;
    font-size: 0.9rem;
    color: #15803d;
    font-weight: 600;
}
.sot-pay-hint-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 12px;
    border-radius: 999px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1d4ed8;
    font-size: 0.8rem;
    font-weight: 600;
}
.sot-pay-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-top: 4px solid #16a34a;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.05);
    overflow: hidden;
}
.sot-pay-card-body {
    padding: 26px 28px;
}
.sot-pay-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px 20px;
}
.sot-pay-field {
    display: flex;
    flex-direction: column;
}
.sot-pay-field--full {
    grid-column: 1 / -1;
}
.sot-pay-label {
    font-size: 0.86rem;
    font-weight: 600;
    color: #1e293b;
    margin-bottom: 6px;
}
.sot-pay-req {
    color: #dc2626;
    margin-left: 2px;
}
.sot-pay-control {
    width: 100%;
    box-sizing: border-box;
    padding: 10px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 0.9rem;
    color: #0f172a;
    background: #ffffff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.sot-pay-control:focus {
    outline: none;
    border-color: #16a34a;
    box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.14);
}
.sot-pay-control--accent {
    border-color: #93c5fd;
    background: #f8fbff;
    font-weight: 600;
    color: #0369a1;
}
.sot-pay-control--amount {
    max-width: 240px;
}
.sot-pay-dt-row {
    display: flex;
    gap: 10px;
    align-items: center;
}
.sot-pay-dt-date {
    flex: 1 1 58%;
    min-width: 150px;
}
.sot-pay-dt-time {
    flex: 0 0 135px;
}
.sot-pay-upload-box {
    display: flex;
    align-items: stretch;
    border: 1px dashed #16a34a;
    border-radius: 8px;
    background: #f0fdf4;
    overflow: hidden;
}
.sot-pay-upload-box--error {
    border-color: #dc2626;
    background: #fef2f2;
}
.sot-pay-upload-text {
    flex: 1;
    border: none;
    background: transparent;
    padding: 10px 13px;
    font-size: 0.86rem;
    color: #1e293b;
}
.sot-pay-upload-text:focus {
    outline: none;
}
.sot-pay-upload-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0 18px;
    background: #16a34a;
    color: #ffffff;
    font-size: 0.86rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
    transition: background 0.15s ease;
}
.sot-pay-upload-btn:hover {
    background: #15803d;
}
.sot-pay-help {
    margin-top: 5px;
    font-size: 0.78rem;
    color: #64748b;
}
.sot-pay-file-error {
    display: none;
    margin-top: 6px;
    font-size: 0.82rem;
    font-weight: 600;
    color: #b91c1c;
}
.sot-pay-preview {
    display: none;
    margin-top: 10px;
    padding: 12px;
    border-radius: 8px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
}
.sot-pay-preview img {
    display: none;
    max-width: 240px;
    max-height: 240px;
    margin-top: 8px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
}
.sot-pay-alert {
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 16px;
    font-size: 0.88rem;
    font-weight: 600;
}
.sot-pay-alert--error {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.sot-pay-alert--success {
    background: #f0fdf4;
    color: #166534;
    border: 1px solid #bbf7d0;
}
.sot-pay-alert--info {
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
}
.sot-pay-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 24px;
    padding-top: 18px;
    border-top: 1px solid #e2e8f0;
}
.sot-pay-note-inline {
    font-size: 0.8rem;
    color: #0284c7;
    font-weight: 600;
}
.sot-pay-actions {
    display: flex;
    gap: 10px;
}
.sot-btn-primary {
    padding: 10px 24px;
    border: none;
    border-radius: 8px;
    background: #16a34a;
    color: #ffffff;
    font-size: 0.92rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.15s ease;
}
.sot-btn-primary:hover:not(:disabled) {
    background: #15803d;
}
.sot-btn-primary:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}
.sot-btn-secondary {
    padding: 10px 18px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #ffffff;
    color: #334155;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
}
.sot-btn-secondary:hover {
    background: #f8fafc;
}
@media (max-width: 720px) {
    .sot-pay-grid {
        grid-template-columns: 1fr;
    }
    .sot-pay-card-body {
        padding: 20px 16px;
    }
    .sot-pay-dt-row {
        flex-wrap: wrap;
    }
    .sot-pay-dt-time {
        flex: 1 1 120px;
    }
    .sot-pay-control--amount {
        max-width: 100%;
    }
}
</style>

<div class="sot-pay-wrap">
    <div class="sot-pay-hero">
        <div>
            <h1 class="sot-pay-title">แจ้งชำระเงิน</h1>
            <p class="sot-pay-subtitle">กรอกข้อมูลการโอนเงินและแนบหลักฐาน เพื่อให้เจ้าหน้าที่ตรวจสอบและอัปเดตสถานะ</p>
        </div>
        <div class="sot-pay-hint-badge">
            <span>ตรวจสอบข้อมูลให้ครบถ้วนก่อนส่ง</span>
        </div>
    </div>
<!--
    <?php if ($isLoggedIn): ?>
        <div class="sot-pay-alert sot-pay-alert--success">
            เข้าสู่ระบบแล้ว — เติมข้อมูลผู้ประสานงานจากบัญชีของคุณให้อัตโนมัติ<?php if ($prefilledOrderId > 0): ?> และดึงข้อมูลคำสั่งซื้อของคุณมาให้แล้ว<?php endif; ?>
        </div>
    <?php endif; ?>
-->
    <?php if ($orderIgnoredNotice !== null): ?>
        <div class="sot-pay-alert sot-pay-alert--info">
            <?= htmlspecialchars($orderIgnoredNotice, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="sot-pay-alert sot-pay-alert--error">
            <?= htmlspecialchars((string)$flashError, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashSuccess)): ?>
        <div class="sot-pay-alert sot-pay-alert--success">
            <?= htmlspecialchars((string)$flashSuccess, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <div class="sot-pay-card">
        <div class="sot-pay-card-body">
            <form id="js-payment-form" action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="post" enctype="multipart/form-data" novalidate>
                <?php if (function_exists('csrf_field')): ?>
                    <?= csrf_field() ?>
                <?php endif; ?>
                <input type="hidden" id="js-transfer-datetime" name="transfer_datetime" value="<?= htmlspecialchars($defaultDate . ' ' . $defaultTime, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="prefilled_order_id" value="<?= $prefilledOrderId ?>">

                <div class="sot-pay-grid">
                    <div class="sot-pay-field">
                        <label class="sot-pay-label">ชื่อผู้โอน/ผู้ติดต่อ<span class="sot-pay-req">*</span></label>
                        <input type="text" name="contact_name" required value="<?= $v('contact_name') ?>"
                               placeholder="ระบุชื่อผู้โอนหรือผู้ประสานงาน" class="sot-pay-control">
                    </div>

                    <div class="sot-pay-field">
                        <label class="sot-pay-label">เบอร์โทร.</label>
                        <input type="text" name="phone" value="<?= $v('phone') ?>"
                               placeholder="เช่น 08x-xxx-xxxx" class="sot-pay-control">
                    </div>

                    <div class="sot-pay-field">
                        <label class="sot-pay-label">บริษัท</label>
                        <input type="text" name="company_name" value="<?= $v('company_name') ?>"
                               placeholder="ระบุชื่อบริษัทหรือหน่วยงาน" class="sot-pay-control">
                    </div>

                    <div class="sot-pay-field">
                        <label class="sot-pay-label">เลขที่ใบสั่งซื้อ/ใบแจ้งหนี้<span class="sot-pay-req">*</span></label>
                        <input type="text" name="order_ref_no" required value="<?= $v('order_ref_no') ?>"
                               placeholder="เช่น #261234 หรือ IVE-261234" class="sot-pay-control sot-pay-control--accent">
                    </div>

                    <div class="sot-pay-field">
                        <label class="sot-pay-label">วันที่และเวลาที่โอน<span class="sot-pay-req">*</span></label>
                        <div class="sot-pay-dt-row">
                            <input type="date" id="js-transfer-date" name="transfer_date" required
                                   value="<?= htmlspecialchars($defaultDate, ENT_QUOTES, 'UTF-8') ?>"
                                   class="sot-pay-control sot-pay-dt-date" aria-label="วันที่โอน">
                            <input type="time" id="js-transfer-time" name="transfer_time"
                                   value="<?= htmlspecialchars($defaultTime, ENT_QUOTES, 'UTF-8') ?>"
                                   class="sot-pay-control sot-pay-dt-time" aria-label="เวลาที่โอน">
                        </div>
                    </div>

                    <div class="sot-pay-field">
                        <label class="sot-pay-label">ธนาคารที่โอนเงินเข้ามา<span class="sot-pay-req">*</span></label>
                        <select name="bank_name" required class="sot-pay-control">
                            <option value="">-- เลือกธนาคาร --</option>
                            <?php $selectedBank = (string)($_POST['bank_name'] ?? ''); ?>
                            <?php foreach ($banks as $b): ?>
                                <option value="<?= htmlspecialchars($b, ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $selectedBank === $b ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($b, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="sot-pay-field sot-pay-field--full">
                        <label class="sot-pay-label">จำนวนเงินที่โอน<span class="sot-pay-req">*</span></label>
                        <input type="text" name="transfer_amount" required value="<?= $v('transfer_amount') ?>"
                               placeholder="ตัวเลข (มีจุดทศนิยม) เช่น 1500.00" class="sot-pay-control sot-pay-control--amount">
                    </div>

                    <div class="sot-pay-field sot-pay-field--full">
                        <label class="sot-pay-label">รายละเอียดอื่นๆ</label>
                        <textarea name="extra_note" rows="3"
                                  placeholder="ระบุรายละเอียดเพิ่มเติมที่ต้องการแจ้งเจ้าหน้าที่ (ถ้ามี)"
                                  class="sot-pay-control"><?= $v('extra_note') ?></textarea>
                    </div>

                    <div class="sot-pay-field sot-pay-field--full">
                        <label class="sot-pay-label">หลักฐานการโอนเงิน<span class="sot-pay-req">*</span></label>
                        <div id="js-upload-box" class="sot-pay-upload-box">
                            <input type="text" id="js-slip-display" readonly
                                   placeholder="ยังไม่ได้เลือกไฟล์ (รองรับ JPG, PNG, WEBP, PDF สูงสุด 2 MB)"
                                   class="sot-pay-upload-text">
                            <label for="js-slip-file" id="js-slip-trigger" class="sot-pay-upload-btn" tabindex="0">
                                <span>เลือกไฟล์สลิป</span>
                            </label>
                            <input type="file" id="js-slip-file" name="slip_file"
                                   accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                                   style="display:none;">
                        </div>
                        <div id="js-slip-error" class="sot-pay-file-error"></div>
                        <div class="sot-pay-help">รองรับไฟล์รูปภาพ JPG, PNG, WEBP หรือเอกสาร PDF ขนาดไม่เกิน 2 MB</div>

                        <div id="js-slip-preview" class="sot-pay-preview">
                            <div id="js-slip-filename" style="font-size:0.82rem;font-weight:600;color:#0f172a;"></div>
                            <img id="js-slip-img" src="" alt="ตัวอย่างสลิปการโอนเงิน">
                        </div>
                    </div>
                </div>

                <div class="sot-pay-footer">
                    <div class="sot-pay-note-inline">
                        เมื่อส่งข้อมูลแล้ว เจ้าหน้าที่จะตรวจสอบแล้วจะแจ้งกลับโดยเร็วที่สุด
                    </div>
                    <div class="sot-pay-actions">
                        <button type="button" id="js-clear-btn" class="sot-btn-secondary">ล้างข้อมูล</button>
                        <button type="submit" id="js-submit-btn" class="sot-btn-primary">ยืนยันแจ้งชำระเงิน</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    var MAX_BYTES    = 8 * 1024 * 1024;
    var ALLOWED_EXT  = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    var ALLOWED_MIME = ['image/jpeg', 'image/pjpeg', 'image/png', 'image/webp', 'application/pdf'];

    var form       = document.getElementById('js-payment-form');
    var dateInput  = document.getElementById('js-transfer-date');
    var timeInput  = document.getElementById('js-transfer-time');
    var combinedDt = document.getElementById('js-transfer-datetime');
    var fileInput  = document.getElementById('js-slip-file');
    var uploadBox  = document.getElementById('js-upload-box');
    var triggerBtn = document.getElementById('js-slip-trigger');
    var fileError  = document.getElementById('js-slip-error');
    var display    = document.getElementById('js-slip-display');
    var clearBtn   = document.getElementById('js-clear-btn');
    var submitBtn  = document.getElementById('js-submit-btn');
    var preview    = document.getElementById('js-slip-preview');
    var fileLabel  = document.getElementById('js-slip-filename');
    var img        = document.getElementById('js-slip-img');

    function syncCombinedDateTime() {
        if (!combinedDt) return;
        var d = dateInput && dateInput.value ? dateInput.value : '';
        var t = timeInput && timeInput.value ? timeInput.value : '00:00';
        combinedDt.value = d ? (d + ' ' + t) : '';
    }

    function setFileError(msg) {
        if (!fileError) return;
        if (msg) {
            fileError.textContent = msg;
            fileError.style.display = 'block';
            if (uploadBox) uploadBox.classList.add('sot-pay-upload-box--error');
        } else {
            fileError.textContent = '';
            fileError.style.display = 'none';
            if (uploadBox) uploadBox.classList.remove('sot-pay-upload-box--error');
        }
    }

    function clearPreview() {
        if (display) display.value = '';
        if (preview) preview.style.display = 'none';
        if (img) {
            img.style.display = 'none';
            img.removeAttribute('src');
        }
        setFileError('');
    }

    function validateSlipFile(f) {
        if (!f) {
            return 'กรุณาแนบไฟล์หลักฐานการโอนเงิน (สลิป)';
        }
        var name = String(f.name || '').toLowerCase();
        var dotIdx = name.lastIndexOf('.');
        var ext = dotIdx >= 0 ? name.slice(dotIdx + 1) : '';
        var mime = String(f.type || '').toLowerCase();

        var extOk = ALLOWED_EXT.indexOf(ext) !== -1;
        var mimeOk = mime === '' || ALLOWED_MIME.indexOf(mime) !== -1;

        if (!extOk || !mimeOk) {
            return 'รองรับเฉพาะไฟล์รูปภาพ JPG, PNG, WEBP หรือเอกสาร PDF เท่านั้น';
        }
        if (typeof f.size === 'number' && f.size <= 0) {
            return 'ไฟล์ที่เลือกว่างเปล่า กรุณาเลือกไฟล์ใหม่อีกครั้ง';
        }
        if (typeof f.size === 'number' && f.size > MAX_BYTES) {
            return 'ขนาดไฟล์เกิน 8 MB (ไฟล์ปัจจุบัน ' + (f.size / (1024 * 1024)).toFixed(2) + ' MB)';
        }
        return '';
    }

    if (triggerBtn && fileInput) {
        triggerBtn.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                fileInput.click();
            }
        });
    }

    if (dateInput) {
        dateInput.addEventListener('change', syncCombinedDateTime);
    }
    if (timeInput) {
        timeInput.addEventListener('change', syncCombinedDateTime);
    }
    syncCombinedDateTime();

    if (fileInput) {
        fileInput.addEventListener('change', function () {
            var f = fileInput.files && fileInput.files[0] ? fileInput.files[0] : null;
            if (!f) {
                clearPreview();
                return;
            }

            var err = validateSlipFile(f);
            if (err) {
                clearPreview();
                fileInput.value = '';
                setFileError(err);
                return;
            }

            setFileError('');
            var kb = Math.max(1, Math.round(f.size / 1024));
            if (display) display.value = f.name + ' (' + kb + ' KB)';
            if (preview && fileLabel) {
                fileLabel.textContent = 'ไฟล์ที่เลือก: ' + f.name + ' (' + kb + ' KB)';
                preview.style.display = 'block';
            }
            if (img && f.type && f.type.indexOf('image/') === 0) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    img.src = e.target && e.target.result ? String(e.target.result) : '';
                    img.style.display = img.src ? 'block' : 'none';
                };
                reader.readAsDataURL(f);
            } else if (img) {
                img.style.display = 'none';
                img.removeAttribute('src');
            }
        });
    }

    if (clearBtn && form) {
        clearBtn.addEventListener('click', function () {
            if (!window.confirm('ต้องการล้างข้อมูลทั้งหมดในแบบฟอร์มแจ้งชำระเงินใช่หรือไม่?')) {
                return;
            }
            form.reset();
            if (fileInput) fileInput.value = '';
            if (dateInput && !dateInput.value) {
                var now = new Date();
                var yyyy = now.getFullYear();
                var mm = String(now.getMonth() + 1).padStart(2, '0');
                var dd = String(now.getDate()).padStart(2, '0');
                dateInput.value = yyyy + '-' + mm + '-' + dd;
            }
            if (timeInput && !timeInput.value) {
                var tNow = new Date();
                var hh = String(tNow.getHours()).padStart(2, '0');
                var mi = String(tNow.getMinutes()).padStart(2, '0');
                timeInput.value = hh + ':' + mi;
            }
            clearPreview();
            syncCombinedDateTime();
        });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            syncCombinedDateTime();

            var contactInput = form.querySelector('input[name="contact_name"]');
            var refInput     = form.querySelector('input[name="order_ref_no"]');
            var bankSelect   = form.querySelector('select[name="bank_name"]');
            var amountInput  = form.querySelector('input[name="transfer_amount"]');

            var contactVal = contactInput ? String(contactInput.value || '').trim() : '';
            var refVal     = refInput ? String(refInput.value || '').trim() : '';
            var dateVal    = dateInput ? String(dateInput.value || '').trim() : '';
            var bankVal    = bankSelect ? String(bankSelect.value || '').trim() : '';
            var amtVal     = amountInput ? String(amountInput.value || '').trim() : '';
            var numAmt     = parseFloat(amtVal.replace(/,/g, ''));

            if (!contactVal) {
                e.preventDefault();
                window.alert('กรุณาระบุชื่อผู้โอน/ผู้ติดต่อ');
                if (contactInput) contactInput.focus();
                return;
            }
            if (!refVal) {
                e.preventDefault();
                window.alert('กรุณาระบุเลขที่ใบสั่งซื้อ/ใบแจ้งหนี้');
                if (refInput) refInput.focus();
                return;
            }
            if (!dateVal) {
                e.preventDefault();
                window.alert('กรุณาเลือกวันที่โอน');
                if (dateInput) dateInput.focus();
                return;
            }
            if (!bankVal) {
                e.preventDefault();
                window.alert('กรุณาเลือกธนาคารที่โอนเงินเข้ามา');
                if (bankSelect) bankSelect.focus();
                return;
            }
            if (!amtVal || isNaN(numAmt) || numAmt <= 0) {
                e.preventDefault();
                window.alert('กรุณาระบุจำนวนเงินที่โอนให้ถูกต้อง (มากกว่า 0)');
                if (amountInput) amountInput.focus();
                return;
            }

            var slipFile = (fileInput && fileInput.files && fileInput.files[0]) ? fileInput.files[0] : null;
            var fileErr = validateSlipFile(slipFile);
            if (fileErr) {
                e.preventDefault();
                setFileError(fileErr);
                window.alert(fileErr);
                if (triggerBtn) triggerBtn.focus();
                return;
            }

            var dtVal = combinedDt ? String(combinedDt.value || '').trim() : '';
            var msg = 'ยืนยันการส่งข้อมูลแจ้งชำระเงินใช่หรือไม่?\n'
                + '• เลขที่ใบสั่งซื้อ/ใบแจ้งหนี้: ' + refVal + '\n'
                + '• จำนวนเงินที่โอน: ' + amtVal + ' บาท\n'
                + (dtVal ? '• วันที่/เวลาที่โอน: ' + dtVal + '\n' : '')
                + '• ไฟล์แนบ: ' + slipFile.name;

            if (!window.confirm(msg)) {
                e.preventDefault();
                return;
            }

            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'กำลังส่งข้อมูล...';
            }
        });
    }
})();
</script>
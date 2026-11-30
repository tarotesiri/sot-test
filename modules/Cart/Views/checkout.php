<?php
/**
* ====================================================================
* Project Name : SIAM Online Training (SOT LMS)
* File Name    : checkout.php
* Module       : Checkout View (Company & Tax Info)
* Description  : หน้าสำหรับกรอกข้อมูลผู้ประสานงาน บริษัท ที่อยู่ (จังหวัด/อำเภอ/ตำบล) และเลือก WHT
* ====================================================================
**/

declare(strict_types=1);

$this->partial('page-header', ['title' => 'ข้อมูลบริษัทและภาษี', 'subtitle' => 'ระบุข้อมูลสำหรับออกใบกำกับภาษีและเลือกอัตราหัก ณ ที่จ่าย', 'breadcrumbs' => $breadcrumbs]);

$user = is_array($user ?? null) ? $user : [];
$company = is_array($company ?? null) ? $company : [];
$step2Data = is_array($step2Data ?? null) ? $step2Data : [];
$vatRate = (float)($vatRate ?? 7);
$whtRate = (float)($whtRate ?? 3);
$bankAccounts = is_array($bankAccounts ?? null) ? $bankAccounts : [];
$isLoggedIn = !empty($_SESSION['user_id']);

$fallbackBuyerName = trim(($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? ''));
$fallbackBuyerEmail = (string)($user['email'] ?? '');
$fallbackBuyerPhone = (string)($user['phone'] ?? '');

// เติมข้อมูลบริษัทอัตโนมัติจาก DB กรณี Login แล้ว (ไม่ทับค่าที่ระบุไว้ใน step2Data แล้ว)
$defaultTaxType = (string)($step2Data['tax_type'] ?? ($company['tax_type'] ?? 'corporate'));
if (!in_array($defaultTaxType, ['corporate', 'personal'], true)) {
    $defaultTaxType = 'corporate';
}
$defaultCompanyName = (string)($step2Data['company_name'] ?? ($company['company_name'] ?? ''));
$defaultBranch      = (string)($step2Data['branch'] ?? ($company['branch'] ?? 'สำนักงานใหญ่'));
$defaultTaxId       = (string)($step2Data['tax_id'] ?? ($company['tax_id'] ?? ''));
$defaultAddress     = (string)($step2Data['address'] ?? ($company['address'] ?? ''));
$defaultProvince    = (string)($step2Data['province'] ?? ($company['province'] ?? ''));
$defaultAmphoe      = (string)($step2Data['amphoe'] ?? ($company['amphoe'] ?? ''));
$defaultDistrict    = (string)($step2Data['district'] ?? ($company['district'] ?? ''));
$defaultZipcode     = (string)($step2Data['zipcode'] ?? ($company['zipcode'] ?? ''));

$buyerName = (string)($step2Data['buyer_name'] ?? ($isLoggedIn ? $fallbackBuyerName : ''));
$buyerEmail = (string)($step2Data['buyer_email'] ?? ($isLoggedIn ? $fallbackBuyerEmail : ''));
$buyerPhone = (string)($step2Data['buyer_phone'] ?? ($isLoggedIn ? $fallbackBuyerPhone : ''));
$sendAttendeeDirectEmail = isset($step2Data['send_attendee_direct_email']) ? (string)$step2Data['send_attendee_direct_email'] : '';

// ค่าเริ่มต้น WHT สำหรับ Dropdown
$defaultWhtOptions = [0, 1, 2, 3, 5];
$isCustomWht = !in_array($whtRate, $defaultWhtOptions, true);
?>
<section class="section" style="padding-top:1.25rem;">
	<div class="container">

		<!-- Header Step 2 -->
		<div class="card" style="border-radius: 12px; border: 1px solid var(--line); background: #fff; padding: 1.25rem 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
			<div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
				<div>
					<h2 style="font-size: 1.35rem; font-weight: 700; color: var(--ink); margin: 0;">
						ขั้นตอนที่ 2 ระบุข้อมูลบริษัทและภาษี
					</h2>
					<div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.3rem; flex-wrap: wrap; margin-top: 0.3rem;">
						<span style="font-size: 0.75rem; font-weight: 700; color: #16a34a; letter-spacing: 0.5px;">
							ข้อมูลสำหรับออกใบกำกับภาษีและการชำระเงิน
						</span>
					</div>
				</div>

				<?php if (!empty($_SESSION['user_id'])): ?>
					<div style="background: #f0fdf4; color: #166534; padding: 0.4rem 0.8rem; border-radius: 6px; font-size: 0.82rem; font-weight: 600; border: 1px solid #bbf7d0;">
						<!--👤 ท่านอยู่ในระบบแล้ว-->
					</div>
				<?php else: ?>
					<div style="display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; background: #eff6ff; padding: 1rem; border-radius: 10px; border: 1px solid #bfdbfe; box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);">
					    <div style="color: #1e3a8a; font-size: 0.8rem; font-weight: 500; line-height: 1.6;">
					        ระบบจำเป็นต้องให้ท่าน <a href="#" onclick="saveCheckoutDraft(); if(typeof openLoginModal==='function'){ openLoginModal(); } return false;" style="color: #2563eb; font-weight: 700; text-decoration: underline; white-space: nowrap;">เข้าสู่ระบบ</a> ในการยืนยันการสั่งซื้อ<br/>
					        หากท่านยังไม่มีรหัส กรุณา<a href="#" onclick="saveCheckoutDraft(); if(typeof openRegisterModal==='function'){ openRegisterModal(); } return false;" style="color: #2563eb; font-weight: 700; text-decoration: underline; white-space: nowrap;">สมัครสมาชิกลงทะเบียนใหม่</a> เพื่อรับรหัสเข้าใช้งานค่ะ
					    </div>
					</div>
				<?php endif; ?>
			</div>
		</div>

		<!-- Form -->
		<form id="checkout-form" method="post" action="<?= e(url('/checkout/place-order')) ?>">
			<?= csrf_field() ?>
			<input type="hidden" name="wht_rate" id="hidden-wht-rate" value="<?= e((string)$whtRate) ?>">

			<div class="grid" style="grid-template-columns: 2.2fr 0.80fr; gap: 2rem; align-items: start;">

				<!-- คอลัมน์ซ้าย: ฟอร์มข้อมูล -->
				<div>
					<div class="card" style="border-radius: 12px; border: 1px solid var(--line); background: #fff; padding: 1.5rem; margin-bottom: 1.5rem; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">

						<!-- [ส่วนที่ 1] ข้อมูลผู้ประสานงาน -->
						<div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem; border-bottom: 2px solid #dcfce7; padding-bottom: 0.5rem; flex-wrap: wrap;">
							<h3 style="font-size: 1.05rem; font-weight: 700; color: var(--brand-600); margin: 0;">
								1. ข้อมูลผู้ประสานงาน
							</h3>
							<?php if ($isLoggedIn): ?>
							<button type="button" id="btn-fetch-buyer-profile" onclick="fetchMyProfileToBuyer()" class="btn" style="background: #eff6ff; color: #2563eb; border: 1px solid #bfdbfe; font-size: 0.78rem; padding: 0.25rem 0.65rem; border-radius: 6px; display: inline-flex; align-items: center; gap: 0.3rem; font-weight: 600; cursor: pointer;">
								📥 ดึงข้อมูลของฉัน
							</button>
							<?php endif; ?>
						</div>
						<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">ชื่อ-นามสกุล <span style="color: var(--danger);">*</span></label>
								<input type="text" name="buyer_name" id="buyer-name-input" class="form-control" value="<?= e($buyerName) ?>" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
							</div>
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">อีเมล <span style="color: var(--danger);">*</span></label>
								<input type="email" name="buyer_email" id="buyer-email-input" class="form-control" value="<?= e($buyerEmail) ?>" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
							</div>
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">เบอร์โทรศัพท์ <span style="color: var(--danger);">*</span></label>
								<input type="text" name="buyer_phone" id="buyer-phone-input" class="form-control" value="<?= e($buyerPhone) ?>" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
							</div>
						</div>

						<!-- ตัวเลือกการส่งอีเมลไปยังผู้เข้าอบรมโดยตรง -->
						<div id="direct-email-box" style="background: #fdf2f8; border: 1px solid #fbcfe8; border-radius: 8px; padding: 0.85rem 1rem; margin-bottom: 1.5rem; transition: border-color 0.2s, box-shadow 0.2s;">
							<div style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.5rem;">
								เมื่อแอดมินอนุมัติ ต้องการให้ส่งอีเมลแจ้งผลการอนุมัติ พร้อมเอกสารการอบรม/ลิงก์ Zoom ไปยังอีเมลของผู้เข้าอบรมโดยตรงหรือไม่ <span style="color: var(--danger);">*</span>
							</div>
							<div style="display: flex; gap: 1.5rem; flex-wrap: wrap;">
								<label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: var(--ink);">
									<input type="radio" name="send_attendee_direct_email" value="1" <?= $sendAttendeeDirectEmail === '1' ? 'checked' : '' ?> required onchange="clearDirectEmailHighlight(); saveCheckoutDraft();">
									ต้องการ (ส่งให้ผู้เข้าอบรมโดยตรงด้วย)
								</label>
								<label style="display: flex; align-items: center; gap: 0.45rem; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: var(--ink);">
									<input type="radio" name="send_attendee_direct_email" value="0" <?= $sendAttendeeDirectEmail === '0' ? 'checked' : '' ?> required onchange="clearDirectEmailHighlight(); saveCheckoutDraft();">
									ไม่ต้องการ (ส่งเฉพาะผู้ประสานงาน)
								</label>
							</div>
						</div>

						<!-- [ส่วนที่ 2] ข้อมูลบริษัท -->
						<h3 style="font-size: 1.05rem; font-weight: 700; color: var(--brand-600); margin-top: 1.5rem; margin-bottom: 1rem; border-bottom: 2px solid #dcfce7; padding-bottom: 0.5rem;">
							2. ข้อมูลบริษัท
						</h3>
						<?php $currentTaxType = $defaultTaxType; ?>
						<div style="display: flex; gap: 1.5rem; margin-bottom: 1rem;">
							<label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; color: var(--ink);">
								<input type="radio" name="tax_type" value="corporate" <?= $currentTaxType === 'corporate' ? 'checked' : '' ?> onchange="toggleTaxFields(); saveCheckoutDraft();">
								บริษัท (นิติบุคคล)
							</label>
							<label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; font-weight: 600; color: var(--ink);">
								<input type="radio" name="tax_type" value="personal" <?= $currentTaxType === 'personal' ? 'checked' : '' ?> onchange="toggleTaxFields(); saveCheckoutDraft();">
								บุคคลทั่วไป
							</label>
						</div>

						<!-- ฟิลด์สำหรับ บริษัท -->
						<div id="corporate-fields">
							<div class="grid" style="grid-template-columns: 2fr 1fr; gap: 1rem; margin-bottom: 1rem;">
								<div>
									<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">ชื่อบริษัท <span style="color: var(--danger);">*</span></label>
									<input type="text" name="company_name" class="form-control" value="<?= e($defaultCompanyName) ?>" style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">สาขา <span style="color: var(--danger);">*</span></label>
									<input type="text" name="branch" class="form-control" value="<?= e($defaultBranch !== '' ? $defaultBranch : 'สำนักงานใหญ่') ?>" style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
								</div>
							</div>
							<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
								<div>
									<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">เลขประจำตัวผู้เสียภาษีอากร <span style="color: var(--danger);">*</span></label>
									<input type="text" name="tax_id" class="form-control" maxlength="13" value="<?= e($defaultTaxId) ?>" style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">PO Number</label>
									<input type="text" name="po_number" class="form-control" value="<?= e($step2Data['po_number'] ?? '') ?>" placeholder="ระบุเลขที่ใบสั่งซื้อ (ถ้ามี)" style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
								</div>
							</div>
						</div>

						<!-- ฟิลด์สำหรับ บุคคลทั่วไป -->
						<div id="personal-fields" style="display: none;">
							<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
								<div>
									<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">ชื่อ-นามสกุล (สำหรับออกใบกำกับ) <span style="color: var(--danger);">*</span></label>
									<input type="text" name="personal_name" class="form-control" value="<?= e($step2Data['personal_name'] ?? '') ?>" style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
								</div>
								<div>
									<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">เลขบัตรประชาชน (13 หลัก) <span style="color: var(--danger);">*</span></label>
									<input type="text" name="personal_id_card" class="form-control" maxlength="13" value="<?= e($step2Data['personal_id_card'] ?? '') ?>" style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
								</div>
							</div>
						</div>

						<!-- ที่อยู่ (ใช้ร่วมกัน) -->
						<div style="margin-top: 1rem; margin-bottom: 1rem;">
							<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">ที่อยู่ (เลขที่, อาคาร, หมู่, ซอย, ถนน) <span style="color: var(--danger);">*</span></label>
							<input type="text" name="address" class="form-control" value="<?= e($defaultAddress) ?>" placeholder="เช่น 123/45 อาคารเอ ชั้น 5 ถนนสุขุมวิท" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
						</div>

						<!-- เลือกจังหวัด / อำเภอ -->
						<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">จังหวัด <span style="color: var(--danger);">*</span></label>
								<select name="province" id="addr-province" class="form-control" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px; background: #fff;">
									<option value="">-- กำลังโหลดข้อมูลจังหวัด --</option>
								</select>
							</div>
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">อำเภอ / เขต <span style="color: var(--danger);">*</span></label>
								<select name="amphoe" id="addr-amphoe" class="form-control" required disabled style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px; background: #f8fafc;">
									<option value="">-- เลือกจังหวัดก่อน --</option>
								</select>
							</div>
						</div>

						<!-- เลือกตำบล / รหัสไปรษณีย์ -->
						<div class="grid" style="grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">ตำบล / แขวง <span style="color: var(--danger);">*</span></label>
								<select name="district" id="addr-district" class="form-control" required disabled style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px; background: #f8fafc;">
									<option value="">-- เลือกอำเภอ/เขตก่อน --</option>
								</select>
							</div>
							<div>
								<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">รหัสไปรษณีย์ <span style="color: var(--danger);">*</span></label>
								<input type="text" name="zipcode" id="addr-zipcode" class="form-control" maxlength="5" value="<?= e($defaultZipcode) ?>" placeholder="กรอกรหัส 5 หลัก หรือเลือกตำบล" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">
							</div>
						</div>

						<!-- ความต้องการพิเศษเพิ่มเติม -->
						<div style="margin-top: 1rem;">
							<label style="font-size: 0.85rem; font-weight: 600; color: var(--ink); margin-bottom: 0.3rem; display: block;">ความต้องการพิเศษเพิ่มเติมอื่นๆ (ถ้ามี)</label>
							<textarea name="special_requirements" class="form-control" rows="3" placeholder="เช่น ที่อยู่ในการออกใบเสร็จ, ใบเสร็จแยกตามแผนก..." style="width: 80%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;"><?= e($step2Data['special_requirements'] ?? '') ?></textarea>
						</div>
					</div>

					<!-- [ส่วนที่ 3] ข้อมูลการชำระเงิน -->
					<div class="card" style="border-radius: 12px; border: 1px solid var(--line); background: #fff; padding: 1.5rem; box-shadow: 0 2px 4px rgba(0,0,0,0.02);">
						<h3 style="font-size: 1.05rem; font-weight: 700; color: var(--brand-600); margin-bottom: 1rem; border-bottom: 2px solid #dcfce7; padding-bottom: 0.5rem;">
							3. ข้อมูลการชำระเงิน
						</h3>

						<table style="width: 100%; border-collapse: collapse; font-size: 0.9rem; margin-bottom: 1.5rem;">
							<thead>
								<tr style="background: #f8fafc; border-bottom: 2px solid var(--line); text-align: left;">
									<th style="padding: 0.75rem; color: var(--ink); font-weight: 600;">ธนาคาร</th>
									<th style="padding: 0.75rem; color: var(--ink); font-weight: 600;">สาขา</th>
									<th style="padding: 0.75rem; color: var(--ink); font-weight: 600;">ประเภท</th>
									<th style="padding: 0.75rem; color: var(--ink); font-weight: 600;">เลขที่บัญชี</th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($bankAccounts as $bank): ?>
								<tr style="border-bottom: 1px solid var(--line);">
									<td style="padding: 0.75rem; color: var(--ink);"><?= e($bank['bank']) ?></td>
									<td style="padding: 0.75rem; color: var(--muted);"><?= e($bank['branch']) ?></td>
									<td style="padding: 0.75rem; color: var(--muted);"><?= e($bank['type']) ?></td>
									<td style="padding: 0.75rem; color: var(--brand-600); font-weight: 600;"><?= e($bank['number']) ?></td>
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>

						<p style="font-size: 0.85rem; color: var(--ink); line-height: 1.6;">
							&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;หลังจากที่ท่านโอนชำระค่าอบรมแล้ว ขอให้ส่งหลักฐานการชำระเงินของท่านมา ที่อีเมล <a href="mailto:<?= e($user['email'] ?? 'admin@sot.com') ?>" style="color: var(--brand-600); font-weight: 600; text-decoration: underline;"><?= e($user['email'] ?? 'admin@sot.com') ?></a> พร้อมระบุชื่อบริษัทกำกับมาด้วย<br>
							ทั้งนี้จะออกใบเสร็จ/ใบกำกับภาษี ตามรายละเอียดที่ท่านระบุไว้ข้างต้น หากท่านจะให้ออกนอกเหนือจากนี้ กรุณาระบุชื่อ-ที่อยู่บริษัท, สำนักงาน และเลขประจำตัวผู้เสียภาษีและที่อยู่ในการจัดส่งเอกสารทางไปรษณีย์ แนบมาด้วย
						</p>
						<label style="display: flex; align-items: flex-start; gap: 0.5rem; cursor: pointer; padding-top:1rem; font-size: 0.85rem; color: var(--ink); font-weight: 600;">
							<input type="checkbox" name="agree_terms" id="agree-terms-checkbox" value="1" <?= !empty($step2Data['agree_terms']) ? 'checked' : '' ?> required style="margin-top: 0.2rem;">
							<span>ข้าพเจ้ายินยอมให้บริษัทฯ เก็บรวบรวม ใช้และ/หรือเปิดเผยข้อมูลส่วนบุคคลตามรายละเอียดที่อธิบายไว้ใน <a href="<?= e(url('/policy')) ?>" target="_blank" style="color: var(--brand-600); text-decoration: underline;">นโยบายความเป็นส่วนตัว</a></span>
						</label>
					</div>
				</div>

				<!-- คอลัมน์ขวา: สรุปยอดเงิน (Sticky ด้วย JS) -->
				<div id="sticky-summary-column" style="position: relative;">
					<div id="sticky-summary-card" class="card" style="border-radius: 12px; border: 2px solid var(--brand-600); background: #fff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); will-change: transform; transition: transform 0.08s ease-out;">
						<div class="card__body" style="padding: 1.25rem;">
							<h3 style="font-size: 1.1rem; margin-bottom: 1rem; color: var(--ink);">สรุปยอดคำสั่งซื้อ</h3>

							<div class="flex justify-between items-center" style="font-size: 0.9rem; margin-bottom: 0.5rem; white-space: nowrap;">
								<span id="summary-subtotal-label" style="color: var(--muted);">ค่าอบรมรวม <span style="background: #dcfce7; color: #166534; padding: 0.1rem 0.6rem; border-radius: 12px; font-size: 0.85rem; font-weight: 600;"><?= $totalAttendeesCount ?></span> ท่าน :</span>
								<strong id="summary-subtotal" style="color: var(--ink);"><?= number_format($totalSubtotal, 2) ?> บาท</strong>
							</div>

							<div class="flex justify-between items-center" style="font-size: 0.85rem; color: #166534; margin-bottom: 0.4rem; white-space: nowrap;">
								<span>ภาษีมูลค่าเพิ่ม VAT (<?= $vatRate ?>%):</span>
								<span id="summary-vat">+0.00 บาท</span>
							</div>

							<!-- ส่วนของ WHT -->
							<div class="flex justify-between items-center" style="font-size: 0.85rem; color: #166534; margin-bottom: 0.2rem; white-space: nowrap;">
								<span>หัก ณ ที่จ่าย WHT:</span>
								<div style="display: flex; gap: 0.2rem; align-items: center;">
									<select id="wht-select" onchange="toggleWhtInput(); saveCheckoutDraft();" style="padding: 0.1rem 0.3rem; border: 1px solid var(--line); border-radius: 4px; font-size: 0.85rem; color: #166534; font-weight: 600; cursor: pointer;">
										<?php foreach($defaultWhtOptions as $opt): ?>
											<option value="<?= $opt ?>" <?= ($whtRate == $opt) ? 'selected' : '' ?>><?= $opt ?>%</option>
										<?php endforeach; ?>
										<option value="custom" <?= $isCustomWht ? 'selected' : '' ?>>ระบุเอง</option>
									</select>
									<input type="number" step="0.01" min="0" max="100" id="wht-custom-input" oninput="recalculateStep2(); saveCheckoutDraft();" value="<?= $isCustomWht ? $whtRate : '' ?>" style="width: 60px; padding: 0.1rem 0.3rem; border: 1px solid var(--line); border-radius: 4px; font-size: 0.85rem; color: #166534; font-weight: 600; text-align: right; display: <?= $isCustomWht ? 'block' : 'none' ?>;">
									<span id="wht-custom-percent" style="display: <?= $isCustomWht ? 'inline' : 'none' ?>;">%</span>
								</div>
							</div>

							<div class="flex justify-between items-center" style="font-size: 0.85rem; color: #166534; margin-top: 0.4rem; margin-bottom: 0.2rem; white-space: nowrap; <?= $whtRate > 0 ? '' : 'display:none;' ?>" id="wht-amount-row">
								<span>ยอดหัก ณ ที่จ่าย:</span>
								<span id="summary-wht">-0.00 บาท</span>
							</div>

							<div class="flex justify-between items-center" style="border-top: 2px solid #16a34a; padding-top: 0.75rem; margin-top: 0.8rem; margin-bottom: 1.25rem; white-space: nowrap;">
								<span style="font-weight: 700; color: var(--ink);">ยอดเงินรวมสุทธิ :</span>
								<strong style="font-size: 1.2rem; color: #15803d;" id="summary-grand-total">0.00 บาท</strong>
							</div>

							<button type="button" id="btn-submit-step2" onclick="submitCheckoutForm()" class="btn btn--primary btn--block" style="display: block; width: 100%; text-align: center; background: #16a34a; color: #fff; padding: 0.75rem; border-radius: 6px; border: none; font-weight: 600; font-size: 0.9rem; cursor: pointer; margin-bottom: 0.5rem;">
								ยืนยันคำสั่งซื้อ
							</button>
							<a href="<?= e(url('/cart')) ?>" class="btn" style="display: block; width: 100%; text-align: center; background: #fff; color: var(--ink); padding: 0.6rem; border-radius: 6px; border: 1px solid var(--line); font-weight: 600; font-size: 0.85rem; text-decoration: none;">
								&larr; ย้อนกลับไปหน้าตะกร้า
							</a>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
</section>

<script>
	const isUserLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
	const CHECKOUT_DRAFT_KEY = 'sot_checkout_step2_draft';
	const CHECKOUT_COMPLETED_FLAG_KEY = 'sot_checkout_just_completed';
	const CHECKOUT_NONCE_KEY = 'sot_checkout_order_nonce';
	let isSubmittingOrder = false;
	let suppressDraftSave = false;

	const fallbackBuyerData = {
		name: <?= json_encode($fallbackBuyerName, JSON_UNESCAPED_UNICODE) ?>,
		email: <?= json_encode($fallbackBuyerEmail, JSON_UNESCAPED_UNICODE) ?>,
		phone: <?= json_encode($fallbackBuyerPhone, JSON_UNESCAPED_UNICODE) ?>
	};

	function clearDirectEmailHighlight() {
		const box = document.getElementById('direct-email-box');
		if (box) {
			box.style.borderColor = '#fbcfe8';
			box.style.boxShadow = 'none';
		}
	}

	function clearAllCheckoutStorage(markCompleted = false, nonceValue = '') {
		const explicitKeys = [
			CHECKOUT_DRAFT_KEY,
			'sot_checkout_draft',
			'checkout_draft',
			'sot_cart_draft',
			'sot_cart_items',
			'cart_items'
		];

		const purgeStore = (store) => {
			if (!store) return;
			try {
				explicitKeys.forEach(k => store.removeItem(k));
				const keysToRemove = [];
				for (let i = 0; i < store.length; i++) {
					const key = store.key(i);
					if (
						key &&
						(/checkout/i.test(key) || /^sot_cart/i.test(key)) &&
						key !== CHECKOUT_COMPLETED_FLAG_KEY &&
						key !== CHECKOUT_NONCE_KEY
					) {
						keysToRemove.push(key);
					}
				}
				keysToRemove.forEach(k => store.removeItem(k));
			} catch (e) {}
		};

		purgeStore(window.sessionStorage);
		purgeStore(window.localStorage);

		if (markCompleted) {
			const token = nonceValue || (String(Date.now()) + '_' + Math.random().toString(36).slice(2, 8));
			try {
				window.localStorage.setItem(CHECKOUT_COMPLETED_FLAG_KEY, token);
				window.sessionStorage.setItem(CHECKOUT_COMPLETED_FLAG_KEY, token);
				window.localStorage.setItem(CHECKOUT_NONCE_KEY, token);
				window.sessionStorage.setItem(CHECKOUT_NONCE_KEY, token);
			} catch (e) {}
		}
	}

	function resetFormForFreshOrder() {
		suppressDraftSave = true;
		const form = document.getElementById('checkout-form');
		if (!form) {
			suppressDraftSave = false;
			return;
		}

		form.querySelectorAll('input[name="send_attendee_direct_email"]').forEach(el => {
			el.checked = false;
		});

		const agreeCb = form.querySelector('[name="agree_terms"]');
		if (agreeCb) {
			agreeCb.checked = false;
			agreeCb.removeAttribute('checked');
		}

		const poEl = form.querySelector('[name="po_number"]');
		if (poEl) poEl.value = '';

		const specEl = form.querySelector('[name="special_requirements"]');
		if (specEl) specEl.value = '';

		suppressDraftSave = false;
	}

	function saveCheckoutDraft() {
		if (isSubmittingOrder || suppressDraftSave) return;
		const form = document.getElementById('checkout-form');
		if (!form) return;

		const draft = {
			buyer_name: form.querySelector('[name="buyer_name"]')?.value ?? '',
			buyer_email: form.querySelector('[name="buyer_email"]')?.value ?? '',
			buyer_phone: form.querySelector('[name="buyer_phone"]')?.value ?? '',
			send_attendee_direct_email: form.querySelector('[name="send_attendee_direct_email"]:checked')?.value ?? '',
			tax_type: form.querySelector('[name="tax_type"]:checked')?.value ?? 'corporate',
			company_name: form.querySelector('[name="company_name"]')?.value ?? '',
			branch: form.querySelector('[name="branch"]')?.value ?? '',
			tax_id: form.querySelector('[name="tax_id"]')?.value ?? '',
			po_number: form.querySelector('[name="po_number"]')?.value ?? '',
			personal_name: form.querySelector('[name="personal_name"]')?.value ?? '',
			personal_id_card: form.querySelector('[name="personal_id_card"]')?.value ?? '',
			address: form.querySelector('[name="address"]')?.value ?? '',
			province: form.querySelector('[name="province"]')?.value ?? '',
			amphoe: form.querySelector('[name="amphoe"]')?.value ?? '',
			district: form.querySelector('[name="district"]')?.value ?? '',
			zipcode: form.querySelector('[name="zipcode"]')?.value ?? '',
			special_requirements: form.querySelector('[name="special_requirements"]')?.value ?? '',
			agree_terms: !!form.querySelector('[name="agree_terms"]')?.checked,
			wht_select: document.getElementById('wht-select')?.value ?? '3',
			wht_custom: document.getElementById('wht-custom-input')?.value ?? ''
		};

		try {
			sessionStorage.setItem(CHECKOUT_DRAFT_KEY, JSON.stringify(draft));
			localStorage.setItem(CHECKOUT_DRAFT_KEY, JSON.stringify(draft));
		} catch (e) {}
	}

	function consumeCompletedOrderFlag() {
		try {
			const lsFlag = localStorage.getItem(CHECKOUT_COMPLETED_FLAG_KEY);
			const ssFlag = sessionStorage.getItem(CHECKOUT_COMPLETED_FLAG_KEY);
			if (lsFlag || ssFlag) {
				clearAllCheckoutStorage(false);
				localStorage.removeItem(CHECKOUT_COMPLETED_FLAG_KEY);
				sessionStorage.removeItem(CHECKOUT_COMPLETED_FLAG_KEY);
				localStorage.removeItem(CHECKOUT_NONCE_KEY);
				sessionStorage.removeItem(CHECKOUT_NONCE_KEY);
				return true;
			}
		} catch (e) {}
		return false;
	}

	function restoreCheckoutDraft() {
		if (consumeCompletedOrderFlag()) {
			resetFormForFreshOrder();
			return null;
		}

		let draft = null;
		try {
			const raw = sessionStorage.getItem(CHECKOUT_DRAFT_KEY) || localStorage.getItem(CHECKOUT_DRAFT_KEY);
			if (raw) draft = JSON.parse(raw);
		} catch (e) {}

		if (!draft) {
			const agreeCb = document.getElementById('agree-terms-checkbox');
			if (agreeCb) agreeCb.checked = false;
			return null;
		}

		const form = document.getElementById('checkout-form');
		if (!form) return null;

		const setVal = (selector, val) => {
			const el = form.querySelector(selector);
			if (el && val !== undefined && val !== null && val !== '') {
				el.value = val;
			}
		};

		setVal('[name="buyer_name"]', draft.buyer_name);
		setVal('[name="buyer_email"]', draft.buyer_email);
		setVal('[name="buyer_phone"]', draft.buyer_phone);

		if (draft.send_attendee_direct_email === '1' || draft.send_attendee_direct_email === '0') {
			const directEmailRadio = form.querySelector(`[name="send_attendee_direct_email"][value="${draft.send_attendee_direct_email}"]`);
			if (directEmailRadio) directEmailRadio.checked = true;
		}

		if (draft.tax_type) {
			const radio = form.querySelector(`[name="tax_type"][value="${draft.tax_type}"]`);
			if (radio) radio.checked = true;
		}

		setVal('[name="company_name"]', draft.company_name);
		setVal('[name="branch"]', draft.branch);
		setVal('[name="tax_id"]', draft.tax_id);
		setVal('[name="po_number"]', draft.po_number);
		setVal('[name="personal_name"]', draft.personal_name);
		setVal('[name="personal_id_card"]', draft.personal_id_card);
		setVal('[name="address"]', draft.address);
		setVal('[name="zipcode"]', draft.zipcode);
		setVal('[name="special_requirements"]', draft.special_requirements);

		const agreeCb = form.querySelector('[name="agree_terms"]');
		if (agreeCb) {
			agreeCb.checked = (draft.agree_terms === true);
		}

		const whtSelect = document.getElementById('wht-select');
		const whtCustom = document.getElementById('wht-custom-input');
		if (whtSelect && draft.wht_select) {
			whtSelect.value = draft.wht_select;
			if (draft.wht_select === 'custom' && whtCustom && draft.wht_custom !== '') {
				whtCustom.value = draft.wht_custom;
			}
		}

		toggleTaxFields();
		toggleWhtInput();
		return draft;
	}

	function clearCheckoutDraft() {
		clearAllCheckoutStorage(true);
	}

	function fetchMyProfileToBuyer() {
		const btn = document.getElementById('btn-fetch-buyer-profile');
		const nameInput = document.getElementById('buyer-name-input');
		const emailInput = document.getElementById('buyer-email-input');
		const phoneInput = document.getElementById('buyer-phone-input');

		if (btn) {
			btn.disabled = true;
			btn.innerText = 'กำลังดึงข้อมูล...';
		}

		fetch('<?= e(url('/cart/my-profile')) ?>', {
			method: 'GET',
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		})
		.then(response => response.json())
		.then(res => {
			if (res.success && res.data) {
				const fullName = [res.data.firstname || '', res.data.lastname || ''].join(' ').trim();
				if (nameInput) nameInput.value = fullName || fallbackBuyerData.name;
				if (emailInput) emailInput.value = res.data.email || fallbackBuyerData.email;
				if (phoneInput) phoneInput.value = res.data.phone || fallbackBuyerData.phone;
			} else if (fallbackBuyerData.name || fallbackBuyerData.email || fallbackBuyerData.phone) {
				if (nameInput) nameInput.value = fallbackBuyerData.name;
				if (emailInput) emailInput.value = fallbackBuyerData.email;
				if (phoneInput) phoneInput.value = fallbackBuyerData.phone;
			} else {
				alert('ไม่สามารถดึงข้อมูลโปรไฟล์ได้ กรุณาลองใหม่อีกครั้ง');
			}
			saveCheckoutDraft();
		})
		.catch(err => {
			console.error(err);
			if (fallbackBuyerData.name || fallbackBuyerData.email || fallbackBuyerData.phone) {
				if (nameInput) nameInput.value = fallbackBuyerData.name;
				if (emailInput) emailInput.value = fallbackBuyerData.email;
				if (phoneInput) phoneInput.value = fallbackBuyerData.phone;
				saveCheckoutDraft();
			} else {
				alert('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
			}
		})
		.finally(() => {
			if (btn) {
				btn.disabled = false;
				btn.innerHTML = '📥 ดึงข้อมูลของฉัน';
			}
		});
	}

	function submitCheckoutForm() {
		if (!isUserLoggedIn) {
			saveCheckoutDraft();
			if (typeof openLoginModal === 'function') {
				openLoginModal();
			} else {
				alert('ระบบจำเป็นต้องให้ท่านเข้าสู่ระบบในการยืนยันการสั่งซื้อค่ะ');
			}
			return;
		}

		const form = document.getElementById('checkout-form');
		if (!form) return;

		const selectedDirectEmail = form.querySelector('input[name="send_attendee_direct_email"]:checked');
		if (!selectedDirectEmail) {
			saveCheckoutDraft();
			const box = document.getElementById('direct-email-box');
			if (box) {
				box.style.borderColor = '#e11d48';
				box.style.boxShadow = '0 0 0 3px rgba(225, 29, 72, 0.15)';
				box.scrollIntoView({ behavior: 'smooth', block: 'center' });
			}
			alert('ต้องการส่ง Email แจ้งผู้เข้าอบรมโดยอัตโนมัติ หรือไม่ ? (กรุณาเลือก)');
			return;
		}

		if (!form.checkValidity()) {
			saveCheckoutDraft();
			form.reportValidity();
			return;
		}

		isSubmittingOrder = true;
		clearAllCheckoutStorage(true);

		const btn = document.getElementById('btn-submit-step2');
		if (btn) {
			btn.disabled = true;
			btn.innerText = 'กำลังบันทึกคำสั่งซื้อ...';
		}

		form.submit();
	}

	function toggleTaxFields() {
		const taxType = document.querySelector('input[name="tax_type"]:checked')?.value || 'corporate';
		const corpFields = document.getElementById('corporate-fields');
		const personalFields = document.getElementById('personal-fields');

		const corpInputs = corpFields.querySelectorAll('input:not([name="po_number"])');
		const personalInputs = personalFields.querySelectorAll('input');

		if (taxType === 'corporate') {
			corpFields.style.display = 'block';
			personalFields.style.display = 'none';
			corpInputs.forEach(el => el.required = true);
			personalInputs.forEach(el => el.required = false);
		} else {
			corpFields.style.display = 'none';
			personalFields.style.display = 'block';
			corpInputs.forEach(el => el.required = false);
			personalInputs.forEach(el => el.required = true);
		}
	}

	const subtotalAmount = <?= (float)$totalSubtotal ?>;
	const vatRate = <?= (float)$vatRate ?>;

	function toggleWhtInput() {
		const selectEl = document.getElementById('wht-select');
		const customInput = document.getElementById('wht-custom-input');
		const customPercent = document.getElementById('wht-custom-percent');

		if (selectEl.value === 'custom') {
			customInput.style.display = 'block';
			if (customPercent) customPercent.style.display = 'inline';
			if (customInput.value === '') customInput.value = 0;
		} else {
			customInput.style.display = 'none';
			if (customPercent) customPercent.style.display = 'none';
		}
		recalculateStep2();
	}

	function recalculateStep2() {
		const selectEl = document.getElementById('wht-select');
		const customInput = document.getElementById('wht-custom-input');
		const hiddenWht = document.getElementById('hidden-wht-rate');

		let whtRate = 0;
		if (selectEl.value === 'custom') {
			whtRate = parseFloat(customInput.value) || 0;
		} else {
			whtRate = parseFloat(selectEl.value) || 0;
		}

		if (hiddenWht) {
			hiddenWht.value = whtRate;
		}

		const vatAmount = subtotalAmount * (vatRate / 100);
		const whtAmount = subtotalAmount * (whtRate / 100);
		const grandTotal = subtotalAmount + vatAmount - whtAmount;

		document.getElementById('summary-vat').innerText = '+' + vatAmount.toLocaleString('en-US', {minimumFractionDigits: 2}) + ' บาท';

		const whtRow = document.getElementById('wht-amount-row');
		const whtSpan = document.getElementById('summary-wht');
		if (whtRate > 0) {
			whtRow.style.display = 'flex';
			whtSpan.innerText = '-' + whtAmount.toLocaleString('en-US', {minimumFractionDigits: 2}) + ' บาท';
		} else {
			whtRow.style.display = 'none';
		}

		document.getElementById('summary-grand-total').innerText = grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2}) + ' บาท';
	}

	let thaiAddressDB = [];
	const initialProvince = <?= json_encode($defaultProvince, JSON_UNESCAPED_UNICODE) ?>;
	const initialAmphoe   = <?= json_encode($defaultAmphoe, JSON_UNESCAPED_UNICODE) ?>;
	const initialDistrict = <?= json_encode($defaultDistrict, JSON_UNESCAPED_UNICODE) ?>;
	const initialZipcode  = <?= json_encode($defaultZipcode, JSON_UNESCAPED_UNICODE) ?>;

	async function initThaiAddress(draftAddr = null) {
		const provinceSelect = document.getElementById('addr-province');
		const amphoeSelect   = document.getElementById('addr-amphoe');
		const districtSelect = document.getElementById('addr-district');
		const zipcodeInput   = document.getElementById('addr-zipcode');

		if (!provinceSelect || !amphoeSelect || !districtSelect || !zipcodeInput) return;

		const targetProvince = (draftAddr && draftAddr.province) ? draftAddr.province : initialProvince;
		const targetAmphoe   = (draftAddr && draftAddr.amphoe)   ? draftAddr.amphoe   : initialAmphoe;
		const targetDistrict = (draftAddr && draftAddr.district) ? draftAddr.district : initialDistrict;
		const targetZipcode  = (draftAddr && draftAddr.zipcode)  ? draftAddr.zipcode  : initialZipcode;

		try {
			const res = await fetch('https://raw.githubusercontent.com/earthchie/jquery.Thailand.js/master/jquery.Thailand.js/database/raw_database/raw_database.json');
			if (!res.ok) throw new Error('Network error');
			thaiAddressDB = await res.json();

			const provinces = [...new Set(thaiAddressDB.map(item => item.province))].sort((a, b) => a.localeCompare(b, 'th'));
			provinceSelect.innerHTML = '<option value="">-- เลือกจังหวัด --</option>';
			provinces.forEach(p => {
				const opt = document.createElement('option');
				opt.value = p;
				opt.textContent = p;
				provinceSelect.appendChild(opt);
			});

			function populateAmphoes(selectedProv, defaultAmphoe = '') {
				amphoeSelect.innerHTML = '<option value="">-- เลือกอำเภอ / เขต --</option>';
				districtSelect.innerHTML = '<option value="">-- เลือกอำเภอ/เขตก่อน --</option>';
				districtSelect.disabled = true;
				districtSelect.style.background = '#f8fafc';

				if (!selectedProv) {
					amphoeSelect.disabled = true;
					amphoeSelect.style.background = '#f8fafc';
					return;
				}

				const amphoes = [...new Set(thaiAddressDB.filter(item => item.province === selectedProv).map(item => item.amphoe))].sort((a, b) => a.localeCompare(b, 'th'));
				amphoes.forEach(a => {
					const opt = document.createElement('option');
					opt.value = a;
					opt.textContent = a;
					if (a === defaultAmphoe) opt.selected = true;
					amphoeSelect.appendChild(opt);
				});

				amphoeSelect.disabled = false;
				amphoeSelect.style.background = '#fff';
			}

			function populateDistricts(selectedProv, selectedAmphoe, defaultDistrict = '') {
				districtSelect.innerHTML = '<option value="">-- เลือกตำบล / แขวง --</option>';

				if (!selectedProv || !selectedAmphoe) {
					districtSelect.disabled = true;
					districtSelect.style.background = '#f8fafc';
					return;
				}

				const districts = thaiAddressDB
					.filter(item => item.province === selectedProv && item.amphoe === selectedAmphoe)
					.sort((a, b) => a.district.localeCompare(b.district, 'th'));

				const seen = new Set();
				districts.forEach(d => {
					const key = d.district + '_' + d.zipcode;
					if (seen.has(key)) return;
					seen.add(key);

					const opt = document.createElement('option');
					opt.value = d.district;
					opt.textContent = d.district;
					opt.dataset.zipcode = d.zipcode;
					if (d.district === defaultDistrict) opt.selected = true;
					districtSelect.appendChild(opt);
				});

				districtSelect.disabled = false;
				districtSelect.style.background = '#fff';
			}

			provinceSelect.addEventListener('change', function() {
				populateAmphoes(this.value);
				zipcodeInput.value = '';
				saveCheckoutDraft();
			});

			amphoeSelect.addEventListener('change', function() {
				populateDistricts(provinceSelect.value, this.value);
				zipcodeInput.value = '';
				saveCheckoutDraft();
			});

			districtSelect.addEventListener('change', function() {
				const selectedOpt = this.options[this.selectedIndex];
				if (selectedOpt && selectedOpt.dataset.zipcode) {
					zipcodeInput.value = selectedOpt.dataset.zipcode;
				}
				saveCheckoutDraft();
			});

			zipcodeInput.addEventListener('input', function() {
				const zip = this.value.trim();
				if (zip.length === 5) {
					const matches = thaiAddressDB.filter(item => String(item.zipcode) === zip);
					if (matches.length > 0) {
						const first = matches[0];
						provinceSelect.value = first.province;
						populateAmphoes(first.province, first.amphoe);
						populateDistricts(first.province, first.amphoe, matches.length === 1 ? first.district : '');
					}
				}
				saveCheckoutDraft();
			});

			if (targetProvince) {
				suppressDraftSave = true;
				provinceSelect.value = targetProvince;
				populateAmphoes(targetProvince, targetAmphoe);
				if (targetAmphoe) {
					populateDistricts(targetProvince, targetAmphoe, targetDistrict);
				}
				if (targetZipcode) {
					zipcodeInput.value = targetZipcode;
				}
				suppressDraftSave = false;
			}
		} catch (err) {
			console.error('ไม่สามารถโหลดข้อมูลจังหวัด/อำเภอ/ตำบลได้:', err);
			provinceSelect.outerHTML = `<input type="text" name="province" id="addr-province" class="form-control" value="${targetProvince}" placeholder="ระบุจังหวัด" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">`;
			amphoeSelect.outerHTML   = `<input type="text" name="amphoe" id="addr-amphoe" class="form-control" value="${targetAmphoe}" placeholder="ระบุอำเภอ / เขต" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">`;
			districtSelect.outerHTML = `<input type="text" name="district" id="addr-district" class="form-control" value="${targetDistrict}" placeholder="ระบุตำบล / แขวง" required style="width: 100%; padding: 0.5rem; border: 1px solid var(--line); border-radius: 6px;">`;
		}
	}

	function updateStickySummaryPosition() {
		const col = document.getElementById('sticky-summary-column');
		const card = document.getElementById('sticky-summary-card');
		if (!col || !card) return;

		if (window.innerWidth <= 992) {
			card.style.transform = 'none';
			return;
		}

		const topMargin = 95;
		const colRect = col.getBoundingClientRect();
		const cardHeight = card.offsetHeight;

		const formEl = document.getElementById('checkout-form');
		const formRect = formEl ? formEl.getBoundingClientRect() : colRect;

		let scrollOffset = topMargin - colRect.top;
		const maxScroll = formRect.height - cardHeight - 20;

		if (scrollOffset > 0) {
			let finalOffset = Math.min(scrollOffset, maxScroll);
			card.style.transform = `translateY(${finalOffset}px)`;
		} else {
			card.style.transform = 'translateY(0px)';
		}
	}

	window.addEventListener('scroll', updateStickySummaryPosition, { passive: true });
	window.addEventListener('resize', updateStickySummaryPosition);
	window.addEventListener('beforeunload', saveCheckoutDraft);

	document.addEventListener('DOMContentLoaded', function() {
		const form = document.getElementById('checkout-form');
		if (form) {
			form.addEventListener('input', saveCheckoutDraft);
			form.addEventListener('change', saveCheckoutDraft);
		}

		const restoredDraft = restoreCheckoutDraft();
		toggleTaxFields();
		recalculateStep2();
		initThaiAddress(restoredDraft);
		setTimeout(updateStickySummaryPosition, 100);
	});

	window.addEventListener('pageshow', function(event) {
		if (event.persisted) {
			saveCheckoutDraft();
			window.location.reload();
		}
	});
</script>
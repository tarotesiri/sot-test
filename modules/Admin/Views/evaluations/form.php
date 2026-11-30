<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : form.php
 * Description  : Master Evaluation Form
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 2.2.0
 * ====================================================================
**/
declare(strict_types=1);

use Modules\Admin\Support\AdminHelper as H;

$isNew     = $isNew ?? true;
$eval      = $eval ?? [];
$questions = $questions ?? [];
$eid       = (int)($eval['id'] ?? 0);
$actionUrl = $isNew ? H::url('admin/evaluations/store') : H::url('admin/evaluations/' . $eid . '/update');
?>
<div class="adm-page-head">
    <h1><?= $isNew ? 'สร้างแบบประเมิน Master ใหม่' : 'แก้ไขแบบประเมิน Master: ' . H::e($eval['title'] ?? '') ?></h1>
    <a class="adm-btn is-light" href="<?= H::e(H::url('admin/evaluations')) ?>">&larr; กลับ</a>
</div>

<form id="master-eval-form" method="post" action="<?= H::e($actionUrl) ?>">
    <?= H::csrf() ?>

    <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head"><h2>1. ข้อมูลทั่วไปของแบบประเมิน Master</h2></div>
        <div class="adm-card-body">
            <div style="display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap;margin-bottom:14px">
                <div style="width:200px">
                    <label class="adm-label">รหัสแบบประเมิน *</label>
                    <input class="adm-input" type="text" name="code" required value="<?= H::e($eval['code'] ?? '') ?>" placeholder="EVAL-STD-2PART-S14">
                </div>
                <div style="width:240px">
                    <label class="adm-label">ขอบเขตการประเมิน *</label>
                    <select class="adm-input" name="eval_type">
                        <option value="course_instructor"<?= H::sel($eval['eval_type'] ?? 'course_instructor', 'course_instructor') ?>>วิทยากร + หลักสูตร</option>
                        <option value="course_instructor_interpreter"<?= H::sel($eval['eval_type'] ?? '', 'course_instructor_interpreter') ?>>วิทยากร + หลักสูตร + ล่าม</option>
                        <option value="instructor_only"<?= H::sel($eval['eval_type'] ?? '', 'instructor_only') ?>>เฉพาะวิทยากร</option>
                        <option value="course_only"<?= H::sel($eval['eval_type'] ?? '', 'course_only') ?>>เฉพาะหลักสูตร</option>
                        <option value="interpreter_only"<?= H::sel($eval['eval_type'] ?? '', 'interpreter_only') ?>>เฉพาะล่าม</option>
                    </select>
                </div>
                <div style="padding-top:26px">
                    <label style="display:inline-flex;align-items:center;gap:8px;cursor:pointer">
                        <input type="checkbox" name="is_active" value="1"<?= !empty($eval['is_active']) ? ' checked' : '' ?>>
                        <span>เปิดใช้งาน</span>
                    </label>
                </div>
            </div>

            <div class="adm-field is-full" style="margin-bottom:14px">
                <span class="adm-label">ชื่อแบบประเมิน Master *</span>
                <input class="adm-input" type="text" name="title" required value="<?= H::e($eval['title'] ?? '') ?>" placeholder="แบบประเมินผลการฝึกอบรมและสัมมนา (ความคิดเห็นเกี่ยวกับวิทยากร และหลักสูตร)">
            </div>

            <div class="adm-field is-full">
                <span class="adm-label">เกณฑ์คะแนน / คำชี้แจง</span>
                <input class="adm-input" type="text" name="description" value="<?= H::e($eval['description'] ?? 'สเกล 1-4') ?>" placeholder="สเกล 1-4">
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
            <h2>2. รายการข้อคำถาม (สเกล 1-4)</h2>
            <div style="display:flex;gap:8px;flex-wrap:wrap">
                <button type="button" class="adm-btn is-light is-sm" onclick="loadStandardTemplate()">+ โหลดเทมเพลตมาตรฐาน (สเกล 1-4)</button>
                <button type="button" class="adm-btn is-primary is-sm" onclick="addEvalQuestionRow()">+ เพิ่มข้อคำถาม</button>
            </div>
        </div>
        <div class="adm-card-body">
            <div id="eval-questions-list">
                <?php if (empty($questions)): ?>
                    <div id="eval-empty-msg" class="adm-empty">ยังไม่มีข้อคำถาม</div>
                <?php else: ?>
                    <?php foreach ($questions as $q): ?>
                        <?php
                            $tVal = (string)($q['target'] ?? ($q['group'] ?? 'instructor'));
                            if (!in_array($tVal, ['instructor', 'course', 'interpreter'], true)) {
                                $tVal = 'instructor';
                            }
                            $typeVal = (string)($q['type'] ?? 'rating_4');
                            if (!in_array($typeVal, ['rating_4', 'choice', 'text'], true)) {
                                $typeVal = 'rating_4';
                            }
                            $textVal = (string)($q['text'] ?? '');
                            $optStr  = is_array($q['options'] ?? null) ? implode(', ', $q['options']) : '';
                            $reqVal  = !empty($q['required']) ? 1 : 0;
                        ?>
                        <div class="eval-q-row" style="border:1px solid #e2e8f0;border-radius:6px;padding:8px 10px;margin-bottom:8px;background:#fff">
                            <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
                                <select class="adm-input" name="q_target[]" style="width:225px;flex-shrink:0">
                                    <option value="instructor"<?= $tVal === 'instructor' ? ' selected' : '' ?>>ความคิดเห็นเกี่ยวกับวิทยากร</option>
                                    <option value="course"<?= $tVal === 'course' ? ' selected' : '' ?>>ความคิดเห็นเกี่ยวกับหลักสูตร</option>
                                    <option value="interpreter"<?= $tVal === 'interpreter' ? ' selected' : '' ?>>ล่าม</option>
                                </select>
                                <select class="adm-input q-type-sel" name="q_type[]" style="width:155px;flex-shrink:0" onchange="toggleChoiceInput(this)">
                                    <option value="rating_4"<?= $typeVal === 'rating_4' ? ' selected' : '' ?>>สเกล 1-4</option>
                                    <option value="choice"<?= $typeVal === 'choice' ? ' selected' : '' ?>>ตัวเลือก (ระบุเอง)</option>
                                    <option value="text"<?= $typeVal === 'text' ? ' selected' : '' ?>>ข้อเสนอแนะ (ข้อความ)</option>
                                </select>
                                <select class="adm-input" name="q_required[]" style="width:115px;flex-shrink:0">
                                    <option value="1"<?= $reqVal === 1 ? ' selected' : '' ?>>บังคับตอบ</option>
                                    <option value="0"<?= $reqVal === 0 ? ' selected' : '' ?>>ไม่บังคับ</option>
                                </select>
                                <input class="adm-input" type="text" name="q_text[]" required value="<?= H::e($textVal) ?>" placeholder="พิมพ์หัวข้อการประเมิน..." style="flex:1;min-width:220px">
                                <button type="button"
                                        class="adm-btn is-danger-ghost is-sm"
                                        style="background:#fff;color:#dc2626;border:1px solid #fca5a5;padding:5px 10px;border-radius:5px;cursor:pointer;flex-shrink:0"
                                        onclick="this.closest('.eval-q-row').remove()">ลบ</button>
                            </div>
                            <div class="choice-opt-wrap" style="margin-top:8px;display:<?= $typeVal === 'choice' ? 'block' : 'none' ?>">
                                <input class="adm-input" type="text" name="q_options[]" value="<?= H::e($optStr) ?>" placeholder="ตัวเลือกคั่นด้วยเครื่องหมายจุลภาค">
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div style="border-top:1px solid #e2e8f0;padding-top:14px;margin-top:14px;display:flex;justify-content:flex-end;gap:10px">
                <a class="adm-btn is-light" href="<?= H::e(H::url('admin/evaluations')) ?>">ยกเลิก</a>
                <button type="submit" class="adm-btn is-primary">บันทึกแบบประเมิน Master</button>
            </div>
        </div>
    </div>
</form>

<script>
function escapeAttr(s) {
    return String(s ?? '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function toggleChoiceInput(sel) {
    var wrap = sel.closest('.eval-q-row').querySelector('.choice-opt-wrap');
    if (wrap) {
        wrap.style.display = (sel.value === 'choice') ? 'block' : 'none';
    }
}

function addEvalQuestionRow(target = 'instructor', qType = 'rating_4', text = '', required = 1, options = '') {
    var emptyMsg = document.getElementById('eval-empty-msg');
    if (emptyMsg) emptyMsg.remove();

    var container = document.getElementById('eval-questions-list');
    var div = document.createElement('div');
    div.className = 'eval-q-row';
    div.style.cssText = 'border:1px solid #e2e8f0;border-radius:6px;padding:8px 10px;margin-bottom:8px;background:#fff';
    div.innerHTML =
        '<div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">' +
            '<select class="adm-input" name="q_target[]" style="width:225px;flex-shrink:0">' +
                '<option value="instructor"' + (target === 'instructor' ? ' selected' : '') + '>ความคิดเห็นเกี่ยวกับวิทยากร</option>' +
                '<option value="course"' + (target === 'course' ? ' selected' : '') + '>ความคิดเห็นเกี่ยวกับหลักสูตร</option>' +
                '<option value="interpreter"' + (target === 'interpreter' ? ' selected' : '') + '>ล่าม</option>' +
            '</select>' +
            '<select class="adm-input q-type-sel" name="q_type[]" style="width:155px;flex-shrink:0" onchange="toggleChoiceInput(this)">' +
                '<option value="rating_4"' + (qType === 'rating_4' ? ' selected' : '') + '>สเกล 1-4</option>' +
                '<option value="choice"' + (qType === 'choice' ? ' selected' : '') + '>ตัวเลือก (ระบุเอง)</option>' +
                '<option value="text"' + (qType === 'text' ? ' selected' : '') + '>ข้อเสนอแนะ (ข้อความ)</option>' +
            '</select>' +
            '<select class="adm-input" name="q_required[]" style="width:115px;flex-shrink:0">' +
                '<option value="1"' + (required === 1 ? ' selected' : '') + '>บังคับตอบ</option>' +
                '<option value="0"' + (required === 0 ? ' selected' : '') + '>ไม่บังคับ</option>' +
            '</select>' +
            '<input class="adm-input" type="text" name="q_text[]" required value="' + escapeAttr(text) + '" placeholder="พิมพ์หัวข้อการประเมิน..." style="flex:1;min-width:220px">' +
            '<button type="button" class="adm-btn is-danger-ghost is-sm" style="background:#fff;color:#dc2626;border:1px solid #fca5a5;padding:5px 10px;border-radius:5px;cursor:pointer;flex-shrink:0" onclick="this.closest(\'.eval-q-row\').remove()">ลบ</button>' +
        '</div>' +
        '<div class="choice-opt-wrap" style="margin-top:8px;display:' + (qType === 'choice' ? 'block' : 'none') + '">' +
            '<input class="adm-input" type="text" name="q_options[]" value="' + escapeAttr(options) + '" placeholder="ตัวเลือกคั่นด้วยเครื่องหมายจุลภาค">' +
        '</div>';
    container.appendChild(div);
}

function loadStandardTemplate() {
    var defaults = [
        ['instructor', 'rating_4', 'ความรู้ของวิทยากร', 1],
        ['instructor', 'rating_4', 'การถ่ายทอดความรู้', 1],
        ['instructor', 'rating_4', 'การจัดลำดับในการเสนอเนื้อหา', 1],
        ['instructor', 'rating_4', 'การใช้สื่อการสอน', 1],
        ['instructor', 'rating_4', 'ความสามารถในการตอบคำถาม', 1],
        ['instructor', 'rating_4', 'การบริหารเวลา', 1],
        ['instructor', 'rating_4', 'การเปิดโอกาสให้ซักถามปัญหาและการตอบข้อซักถาม', 1],
        ['instructor', 'rating_4', 'ความรู้ ความเข้าใจ ที่ได้รับหลังการฝึกอบรม', 1],
        ['instructor', 'rating_4', 'ประโยชน์ของเนื้อหาที่นำไปประยุกต์ใช้งาน', 1],
        ['instructor', 'rating_4', 'การสรุปประเด็นสำคัญเมื่อจบการบรรยาย', 1],
        ['instructor', 'text', 'ข้อเสนอแนะเพิ่มเติมเกี่ยวกับวิทยากร', 0],
        ['course', 'rating_4', 'เนื้อหาการอบรมตรงกับหัวข้อหลักสูตรที่ระบุไว้', 1],
        ['course', 'rating_4', 'เอกสาร / ตำราที่ใช้ประกอบการฝึกอบรมเหมาะสมตามหัวข้ออบรม', 1],
        ['course', 'rating_4', 'สอดคล้องกับความต้องการในการเรียนรู้', 1],
        ['course', 'rating_4', 'ระยะเวลาที่ใช้ในการฝึกอบรมมีความเหมาะสม', 1],
        ['course', 'rating_4', 'การประสานงาน / บริการของเจ้าหน้าที่ในการฝึกอบรม (เจ้าหน้าที่ของ Siamsafety)', 1],
        ['course', 'text', 'ข้อเสนอแนะอื่นๆเพิ่มเติม เกี่ยวกับการฝึกอบรม, การให้บริการ / สิ่งที่ควรปรับปรุงและพัฒนา', 0],
        ['course', 'text', 'หัวข้อ/หลักสูตร การอบรมที่ท่านสนใจควรมีการจัดอบรม', 0]
    ];
    defaults.forEach(function(item) {
        addEvalQuestionRow(item[0], item[1], item[2], item[3], '');
    });
}
</script>
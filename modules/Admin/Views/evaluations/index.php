<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : index.php
 * Description  : Master Evaluation Index
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 2.2.0
 * ====================================================================
**/
declare(strict_types=1);

use Modules\Admin\Support\AdminHelper as H;

$evals = $evals ?? [];

$evalTypeLabels = [
    'course_instructor'             => 'วิทยากร + หลักสูตร',
    'course_instructor_interpreter' => 'วิทยากร + หลักสูตร + ล่าม',
    'instructor_only'               => 'เฉพาะวิทยากร',
    'course_only'                   => 'เฉพาะหลักสูตร',
    'interpreter_only'              => 'เฉพาะล่าม',
];
?>
<div class="adm-page-head">
    <h1>คลังแบบประเมิน Master</h1>
    <a class="adm-btn is-primary" href="<?= H::e(H::url('admin/evaluations/create')) ?>">+ สร้างแบบประเมิน Master</a>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>รายการแบบประเมิน Master ทั้งหมด (<?= count($evals) ?> ชุด)</h2>
    </div>
    <div class="adm-card-body" style="padding-bottom:8px">
        
    </div>
    <div class="adm-table-wrap">
        <table class="adm-table" id="masterEvalTable">
            <thead>
                <tr>
                    <th onclick="sortEvalTable(0)" style="cursor:pointer">รหัส</th>
                    <th onclick="sortEvalTable(1)" style="cursor:pointer">ชื่อแบบประเมิน</th>
                    <th onclick="sortEvalTable(2)" style="cursor:pointer">ขอบเขตการประเมิน</th>
                    <th onclick="sortEvalTable(3)" style="cursor:pointer;text-align:center">จำนวนข้อ</th>
                    <th onclick="sortEvalTable(4)" style="cursor:pointer">สถานะ</th>
                    <th style="width:150px"></th>
                </tr>
            </thead>
            <tbody>
            <?php if ($evals === []): ?>
                <tr><td colspan="6" class="adm-empty">ยังไม่มีแบบประเมิน Master</td></tr>
            <?php endif; ?>
            <?php foreach ($evals as $ev): ?>
                <?php
                    $eid = (int)($ev['id'] ?? 0);
                    $qList = H::decodeJsonSafe($ev['questions_json'] ?? '[]');
                    $qCount = is_array($qList) ? count($qList) : 0;
                    $eType = (string)($ev['eval_type'] ?? 'course_instructor');
                    $eTypeLabel = $evalTypeLabels[$eType] ?? $eType;
                    $isActive = !empty($ev['is_active']);
                ?>
                <tr>
                    <td class="adm-strong" style="white-space:nowrap"><?= H::e($ev['code'] ?? '-') ?></td>
                    <td>
                        <a class="adm-strong" href="<?= H::e(H::url('admin/evaluations/' . $eid . '/edit')) ?>"><?= H::e($ev['title'] ?? '') ?></a>
                        <?php if (!empty($ev['description'])): ?>
                            <div class="adm-muted adm-small"><?= H::e($ev['description']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= H::e($eTypeLabel) ?></td>
                    <td style="text-align:center"><?= $qCount ?> ข้อ</td>
                    <td>
                        <?php if ($isActive): ?>
                            <span class="adm-badge is-open" style="background:#dcfce7;color:#166534;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:600">ใช้งาน</span>
                        <?php else: ?>
                            <span class="adm-badge" style="background:#f1f5f9;color:#475569;padding:3px 9px;border-radius:999px;font-size:12px;font-weight:600">ปิดใช้งาน</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="adm-actions">
                            <a class="adm-btn is-light is-sm" href="<?= H::e(H::url('admin/evaluations/' . $eid . '/edit')) ?>">แก้ไข</a>
                            <form method="post" action="<?= H::e(H::url('admin/evaluations/' . $eid . '/delete')) ?>" data-confirm="ยืนยันลบแบบประเมิน Master ชุดนี้?">
                                <?= H::csrf() ?>
                                <button class="adm-btn is-danger-ghost is-sm" type="submit">ลบ</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function sortEvalTable(colIdx) {
    var table = document.getElementById("masterEvalTable");
    if (!table) return;
    var switching = true;
    var dir = "asc";
    var switchCount = 0;

    while (switching) {
        switching = false;
        var rows = table.rows;
        for (var i = 1; i < (rows.length - 1); i++) {
            var shouldSwitch = false;
            var x = rows[i].getElementsByTagName("TD")[colIdx];
            var y = rows[i + 1].getElementsByTagName("TD")[colIdx];
            var xVal = x ? x.textContent.trim().toLowerCase() : "";
            var yVal = y ? y.textContent.trim().toLowerCase() : "";

            if (dir === "asc") {
                if (xVal > yVal) { shouldSwitch = true; break; }
            } else if (dir === "desc") {
                if (xVal < yVal) { shouldSwitch = true; break; }
            }
        }
        if (shouldSwitch) {
            rows[i].parentNode.insertBefore(rows[i + 1], rows[i]);
            switching = true;
            switchCount++;
        } else if (switchCount === 0 && dir === "asc") {
            dir = "desc";
            switching = true;
        }
    }
}
</script>
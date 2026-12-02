<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : my-learning.php
 * Description  : Learner enrolled courses list showing approved items only
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
 */

/** @var array $items */
?>
<div style="max-width:1100px;margin:32px auto;padding:0 16px">
  <h1 style="color:#0a7f3f;margin-bottom:24px">การเรียนรู้ของฉัน</h1>
  <?php if (empty($items)): ?>
    <div style="background:#fff;padding:48px;text-align:center;border-radius:8px">
      <p style="color:#6b7280">ยังไม่มีหลักสูตรที่อนุมัติแล้ว</p>
      <a href="<?= url('courses') ?>" class="btn" style="display:inline-block;margin-top:16px;padding:10px 20px;background:#0a7f3f;color:#fff;border-radius:6px;text-decoration:none">ดูหลักสูตรทั้งหมด</a>
    </div>
  <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px">
      <?php foreach ($items as $it): ?>
        <?php
        $canEnter    = !empty($it['can_enter']);
        $statusKey   = (string) ($it['status_key'] ?? 'ready');
        $statusLabel = (string) ($it['status_label'] ?? 'พร้อมเข้าเรียน');
        $btnLabel    = (string) ($it['btn_label'] ?? 'เข้าเรียน');
        $btnUrl      = (string) ($it['btn_url'] ?? url('my-courses?role=learner'));

        $badgeText = match ($statusKey) {
            'closed', 'expired'  => '⛔ ' . $statusLabel,
            'waiting_open'       => '🕒 ' . $statusLabel,
            'exam_failed'        => '⚠️ ' . $statusLabel,
            'waiting_evaluation' => '📋 ' . $statusLabel,
            'completed'          => '✅ ' . $statusLabel,
            default              => '✅ ' . $statusLabel,
        };

        $badgeColor = match ($statusKey) {
            'closed', 'expired'  => '#dc2626',
            'exam_failed'        => '#d97706',
            'waiting_open'       => '#6b7280',
            'waiting_evaluation' => '#2563eb',
            default              => '#0a7f3f',
        };
        ?>
        <div style="background:#fff;border-radius:8px;padding:20px;box-shadow:0 1px 3px rgba(0,0,0,.05)">
          <h3 style="margin:0 0 8px;font-size:16px"><?= e($it['course_title']) ?></h3>
          <p style="color:#6b7280;font-size:13px;margin:0 0 12px">
            <?= e($it['batch_no']) ?><?= !empty($it['date_text']) ? ' · ' . e($it['date_text']) : '' ?>
          </p>
          <div style="height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden;margin-bottom:8px">
            <div style="height:100%;background:#0a7f3f;width:<?= (int)($it['overall_percent'] ?? 0) ?>%"></div>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:13px;color:#6b7280;margin-bottom:12px">
            <span><?= (int)($it['overall_percent'] ?? 0) ?>% · <?= (int)($it['lesson_count'] ?? 0) ?> รายการ</span>
            <span style="color:<?= e($badgeColor) ?>;font-weight:600"><?= e($badgeText) ?></span>
          </div>
          <?php if ($canEnter): ?>
            <a href="<?= e($btnUrl) ?>"
               style="display:block;text-align:center;padding:8px;background:#0a7f3f;color:#fff;border-radius:6px;text-decoration:none;font-weight:600">
              <?= e($btnLabel) ?>
            </a>
          <?php else: ?>
            <span aria-disabled="true"
                  style="display:block;text-align:center;padding:8px;background:#d1d5db;color:#fff;border-radius:6px;font-weight:600;cursor:not-allowed;pointer-events:none;user-select:none">
              <?= e($btnLabel) ?>
            </span>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
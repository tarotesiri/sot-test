<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : exam-limit.php
 * Description  : Displays message when learner reaches max exam attempts
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
 */

/** @var array $batch, $lesson, $attempts, $max */
?>
<div class="lms-shell">
  <?php include __DIR__ . '/_sidebar.php'; ?>
  <div class="lms-content-col">
    <div style="max-width: 640px; margin: 24px auto; background: #fff; padding: 40px; border-radius: 8px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,.08);">
      <div style="font-size: 42px; margin-bottom: 12px;">🚫</div>
      <h2 style="color: #b91c1c; margin: 0 0 10px;">ทำแบบทดสอบครบจำนวนครั้งที่กำหนดแล้ว</h2>
      <p style="color: #6b7280; margin: 0 0 24px;">
        หลักสูตร: <strong><?= e($batch['course_title'] ?? '') ?></strong><br>
        แบบทดสอบ: <?= e($lesson['title'] ?? '') ?>
      </p>

      <div style="background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 16px; border-radius: 6px; margin-bottom: 28px; font-size: 14px;">
        คุณทำแบบทดสอบนี้ไปแล้ว <strong><?= (int)($attempts ?? 0) ?></strong> จาก <strong><?= (int)($max ?? 0) ?></strong> ครั้ง
      </div>

      <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
        <a href="<?= url('learn/' . (int)($batch['id'] ?? 0)) . '?overview=1' ?>" style="display: inline-block; padding: 10px 24px; background: #0a7f3f; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600;">
          กลับไปหน้า Overview
        </a>
        <a href="<?= e(url('my-courses?role=learner')) ?>" style="display: inline-block; padding: 10px 24px; background: #f3f4f6; color: #374151; text-decoration: none; border-radius: 6px; font-weight: 600;">
          กลับหน้าหลักสูตรของฉัน
        </a>
      </div>
    </div>
  </div>
</div>
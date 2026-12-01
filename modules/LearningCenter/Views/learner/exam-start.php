<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : exam-start.php
 * Description  : Quiz instructions and attempt summary before starting exam
 * ====================================================================
 */

/** @var array $batch, $lesson, $config, $attempts */
?>
<div class="lms-shell">
  <?php include __DIR__ . '/_sidebar.php'; ?>
  <div class="lms-content-col">
    <div style="max-width: 640px; margin: 24px auto; background: #fff; padding: 40px; border-radius: 8px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,.08);">
      <h2 style="color: #0a7f3f; margin-bottom: 10px;">📝 <?= e($lesson['title']) ?></h2>
      <p style="color: #6b7280; margin-bottom: 30px;">หลักสูตร: <?= e($batch['course_title']) ?></p>

      <div style="text-align: left; background: #f9fafb; padding: 20px; border-radius: 6px; margin-bottom: 30px; border: 1px solid #e5e7eb;">
        <p style="margin: 5px 0;">⏱️ <strong>เวลาทำข้อสอบ:</strong> <?= $config['time'] > 0 ? $config['time'] . ' นาที' : 'ไม่จำกัดเวลา' ?></p>
        <p style="margin: 5px 0;">🎯 <strong>เกณฑ์ผ่าน:</strong> <?= e($config['pass_grade'] ?? 70) ?>%</p>
        <p style="margin: 5px 0;">🔄 <strong>จำนวนครั้งที่ทำได้:</strong> <?= (int)($config['attempts'] ?? 0) > 0 ? (int)$config['attempts'] . ' ครั้ง' : 'ยังไม่เปิดให้ทำแบบทดสอบ (0 ครั้ง)' ?></p>
        <p style="margin: 5px 0;">📊 <strong>จำนวนข้อสอบ:</strong> <?= count($config['questions'] ?? []) ?> ข้อ</p>
        <?php if ($attempts > 0): ?>
          <p style="margin: 15px 0 0; color: #b45309; font-size: 14px;">คุณเคยทำข้อสอบนี้มาแล้ว <?= $attempts ?> ครั้ง</p>
        <?php endif; ?>
      </div>

      <a href="<?= url('learn/exam/' . $batch['id'] . '/' . $lesson['uid'] . '/start') ?>" class="btn" style="display: inline-block; padding: 12px 40px; background: #0a7f3f; color: #fff; text-decoration: none; border-radius: 6px; font-size: 16px; font-weight: bold;">เริ่มทำข้อสอบ</a>
    </div>
  </div>
</div>
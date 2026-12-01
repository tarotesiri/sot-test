<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : exam-result.php
 * Description  : Displays quiz score, pass status, and answer review
 * ====================================================================
 */

/** @var array $batch, $lesson, $config, $attempt, $questions, $userAnswers */
?>
<div class="lms-shell">
  <?php include __DIR__ . '/_sidebar.php'; ?>
  <div class="lms-content-col">
    <div style="max-width: 820px; margin: 16px auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,.08);">
      <div style="text-align: center; margin-bottom: 30px;">
        <?php if ($attempt['is_passed']): ?>
          <h1 style="color: #0a7f3f; font-size: 32px;">🎉 ยินดีด้วย! คุณสอบผ่าน</h1>
        <?php else: ?>
          <h1 style="color: #dc2626; font-size: 32px;">❌ คุณสอบไม่ผ่าน</h1>
        <?php endif; ?>

        <div style="font-size: 48px; font-weight: bold; margin: 20px 0; color: <?= $attempt['is_passed'] ? '#0a7f3f' : '#dc2626' ?>;">
          <?= e($attempt['score']) ?>%
        </div>
        <p style="color: #6b7280;">เกณฑ์ผ่าน: <?= e($config['pass_grade'] ?? 70) ?>%</p>
      </div>

      <?php if ($attempt['is_passed']): ?>
        <h3 style="border-bottom: 2px solid #0a7f3f; padding-bottom: 10px; margin-top: 40px;">เฉลยข้อสอบ</h3>

        <?php foreach ($questions as $index => $q): ?>
          <div style="border: 1px solid #e5e7eb; padding: 20px; border-radius: 6px; margin-bottom: 15px;">
            <p style="font-weight: bold; margin-bottom: 15px;">ข้อ <?= $index+1 ?>: <?= nl2br(e($q['text'])) ?></p>

            <?php if ($q['type'] === 'ตัวเลือกเดี่ยว' || $q['type'] === 'หลายตัวเลือก'): ?>
              <ul style="list-style: none; padding: 0;">
                <?php foreach ($q['answers'] as $a): ?>
                  <li style="padding: 8px; margin-bottom: 5px; border-radius: 4px; <?= $a['correct'] ? 'background: #dcfce7; color: #166534; font-weight: bold;' : 'color: #6b7280;' ?>">
                    <?= $a['correct'] ? '✅' : '⬜' ?> <?= e($a['text']) ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php elseif ($q['type'] === 'ถูก/ผิด'): ?>
              <p style="color: #166534; font-weight: bold;">✅ เฉลย: <?= e($q['answers'][0]) ?></p>
            <?php elseif ($q['type'] === 'เติมคำในช่องว่าง'): ?>
              <p style="color: #166534; font-weight: bold;">✅ เฉลย: <?= e($q['answers'][0]) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div style="text-align: center; padding: 30px; background: #fef2f2; border-radius: 8px; color: #991b1b;">
          <p>คุณสามารถกลับไปทบทวนบทเรียน และกลับมาสอบใหม่ได้ครับ</p>
        </div>
      <?php endif; ?>

      <div style="text-align: center; margin-top: 40px; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
        <a href="<?= url('learn/' . $batch['id']) ?>" style="padding: 12px 30px; background: #0a7f3f; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold;">กลับสู่หน้าบทเรียน</a>
        <a href="<?= url('learn/' . $batch['id']) . '?overview=1' ?>" style="padding: 12px 24px; background: #eff6ff; color: #1d4ed8; text-decoration: none; border-radius: 6px; font-weight: bold;">ไปหน้า Overview</a>
      </div>
    </div>
  </div>
</div>
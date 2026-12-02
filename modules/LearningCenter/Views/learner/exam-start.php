<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : exam-start.php
 * Description  : Quiz instructions and attempt summary before starting exam
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.2.1
 * ====================================================================
 */

/** @var array $batch, $lesson, $config, $attempts */
$maxAttempts       = (int) ($maxAttempts ?? ($config['attempts'] ?? 0));
$remainingAttempts = (int) ($remainingAttempts ?? max(0, $maxAttempts - (int) ($attempts ?? 0)));
$hasPassed         = !empty($hasPassed);
$passedAttempt     = is_array($passedAttempt ?? null) ? $passedAttempt : null;
$bestScore         = isset($bestScore) && $bestScore !== null ? (float) $bestScore : null;
$nextStep          = is_array($nextStep ?? null) ? $nextStep : null;
$startUrl          = url('learn/exam/' . (int) $batch['id'] . '/' . urlencode((string) $lesson['uid']) . '/start');
$answerKeyUrl      = url('learn/exam/' . (int) $batch['id'] . '/' . urlencode((string) $lesson['uid']) . '/answer-key');
$btnBaseStyle      = 'display: inline-block; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-family: inherit; font-size: 14px; font-weight: 600; line-height: 1.4; box-sizing: border-box;';

$hasCertTemplate = !empty($hasCertTemplate);
$certRaw         = trim((string) ($batch['cert_template'] ?? ''));
if (!$hasCertTemplate && $certRaw !== '') {
    $certRel = ltrim(str_replace(['..', '\\'], ['', '/'], $certRaw), '/');
    foreach (['public/uploads/', 'public/', 'storage/uploads/', 'uploads/'] as $pfx) {
        if (str_starts_with($certRel, $pfx)) {
            $certRel = substr($certRel, strlen($pfx));
            break;
        }
    }
    $certRel = ltrim($certRel, '/');
    if ($certRel !== '') {
        $certFile = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 4)) . '/public/uploads/' . $certRel;
        $hasCertTemplate = is_file($certFile);
    }
}

$certUrl       = url('certificate/' . (int) $batch['id']);
$nextTitleRaw  = trim((string) ($nextStep['title'] ?? ''));
$nextUrlRaw    = trim((string) ($nextStep['url'] ?? ''));
$isEvalNext    = ($nextTitleRaw !== '' && str_contains($nextTitleRaw, 'แบบประเมิน'));

$resolvedNextUrl   = $nextUrlRaw;
$resolvedNextLabel = '';

if ($nextStep) {
    if ($isEvalNext) {
        $resolvedNextLabel = $hasCertTemplate ? 'พิมพ์ใบเซอร์' : 'ทำแบบประเมินผล';
        $resolvedNextUrl   = $nextUrlRaw;
    } elseif ($hasCertTemplate && str_contains($nextTitleRaw, 'ใบเซอร์')) {
        $resolvedNextLabel = 'พิมพ์ใบเซอร์';
        $resolvedNextUrl   = $nextUrlRaw !== '' ? $nextUrlRaw : $certUrl;
    } else {
        $resolvedNextLabel = 'ไปต่อ: ' . $nextTitleRaw;
        $resolvedNextUrl   = $nextUrlRaw;
    }
} elseif ($hasCertTemplate) {
    $resolvedNextLabel = 'พิมพ์ใบเซอร์';
    $resolvedNextUrl   = $certUrl;
}
?>
<div class="lms-shell">
  <?php include __DIR__ . '/_sidebar.php'; ?>
  <div class="lms-content-col">
    <div style="max-width: 640px; margin: 24px auto; background: #fff; padding: 40px; border-radius: 8px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,.08);">
      <h2 style="color: #0a7f3f; margin-bottom: 10px;">📝 <?= e($lesson['title']) ?></h2>
      <p style="color: #6b7280; margin-bottom: 24px;">หลักสูตร: <?= e($batch['course_title']) ?></p>

      <?php if ($hasPassed): ?>
        <div style="background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; padding: 14px 18px; border-radius: 6px; margin-bottom: 24px; font-size: 15px;">
          ✅ <strong>ทำข้อสอบผ่านแล้ว</strong>
          <?php if ($bestScore !== null): ?>
            — คะแนนสูงสุดที่ทำได้: <strong><?= e(number_format($bestScore, 2)) ?>%</strong>
          <?php elseif ($passedAttempt && isset($passedAttempt['score'])): ?>
            — คะแนนสูงสุดที่ทำได้: <strong><?= e($passedAttempt['score']) ?>%</strong>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div style="text-align: left; background: #f9fafb; padding: 20px; border-radius: 6px; margin-bottom: 28px; border: 1px solid #e5e7eb;">
        <p style="margin: 5px 0;">⏱️ <strong>เวลาทำข้อสอบ:</strong> <?= ($config['time'] ?? 0) > 0 ? (int) $config['time'] . ' นาที' : 'ไม่จำกัดเวลา' ?></p>
        <p style="margin: 5px 0;">🎯 <strong>เกณฑ์ผ่าน:</strong> <?= e($config['pass_grade'] ?? 70) ?>%</p>
        <p style="margin: 5px 0;">🔄 <strong>จำนวนครั้งที่ทำได้ทั้งหมด:</strong> <?= $maxAttempts > 0 ? $maxAttempts . ' ครั้ง' : 'ยังไม่เปิดให้ทำแบบทดสอบ (0 ครั้ง)' ?></p>
        <p style="margin: 5px 0;">📌 <strong>จำนวนครั้งที่ทำได้อีก (คงเหลือ):</strong> <strong><?= $remainingAttempts ?> ครั้ง</strong></p>
        <p style="margin: 5px 0;">📊 <strong>จำนวนข้อสอบ:</strong> <?= count($config['questions'] ?? []) ?> ข้อ</p>

        <?php if ($remainingAttempts === 1): ?>
          <p style="margin: 14px 0 0; color: #b91c1c; font-weight: 700; font-size: 14px;">
            ⚠️ เหลือสิทธิ์ทำได้อีกเพียง 1 ครั้งเท่านั้น
          </p>
        <?php elseif (($attempts ?? 0) > 0): ?>
          <p style="margin: 14px 0 0; color: #b45309; font-size: 14px;">
            คุณเคยทำข้อสอบนี้มาแล้ว <?= (int) $attempts ?> ครั้ง
          </p>
        <?php endif; ?>
      </div>

      <div style="display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
        <?php if ($hasPassed): ?>
          <?php if ($remainingAttempts > 0): ?>
            <a href="<?= e($startUrl) ?>" style="<?= $btnBaseStyle ?> background: #0a7f3f; color: #fff;">
              ทำข้อสอบใหม่
            </a>
          <?php endif; ?>
          <a href="<?= e($answerKeyUrl) ?>" style="<?= $btnBaseStyle ?> background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe;">
            ดูเฉลย
          </a>
          <?php if ($resolvedNextLabel !== '' && $resolvedNextUrl !== ''): ?>
            <a href="<?= e($resolvedNextUrl) ?>" style="<?= $btnBaseStyle ?> background: #111827; color: #fff;">
              <?= e($resolvedNextLabel) ?>
            </a>
          <?php endif; ?>
        <?php elseif ($remainingAttempts > 0): ?>
          <a href="<?= e($startUrl) ?>" style="<?= $btnBaseStyle ?> padding: 12px 36px; background: #0a7f3f; color: #fff;">
            เริ่มทำข้อสอบ
          </a>
        <?php else: ?>
          <a href="<?= e(url('my-courses?role=learner')) ?>" style="<?= $btnBaseStyle ?> background: #374151; color: #fff;">
            กลับหน้าหลักสูตรของฉัน
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
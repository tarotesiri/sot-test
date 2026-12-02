<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : exam-result.php
 * Description  : Displays quiz score, pass status, and answer review
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.5.1
 * ====================================================================
 */

/** @var array $batch, $lesson, $config, $attempt, $questions, $userAnswers */
$maxAttempts       = (int) ($maxAttempts ?? ($config['attempts'] ?? 0));
$remainingAttempts = (int) ($remainingAttempts ?? max(0, $maxAttempts - (int) ($attempts ?? 0)));
$previouslyPassed  = !empty($previouslyPassed);
$bestScore         = isset($bestScore) && $bestScore !== null ? (float) $bestScore : (float) ($attempt['score'] ?? 0);
$answerOnly        = !empty($answerOnly);
$nextStep          = is_array($nextStep ?? null) ? $nextStep : null;
$retryUrl          = url('learn/exam/' . (int) $batch['id'] . '/' . urlencode((string) $lesson['uid']) . '/start');
$myCoursesUrl      = url('my-courses?role=learner');
$overviewUrl       = url('learn/' . (int) $batch['id']) . '?overview=1';
$certUrl           = url('certificate/' . (int) $batch['id']);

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

$nextTitleRaw = trim((string) ($nextStep['title'] ?? ''));
$nextUrlRaw   = trim((string) ($nextStep['url'] ?? ''));
$isEvalNext   = ($nextTitleRaw !== '' && str_contains($nextTitleRaw, 'แบบประเมิน'));

if ($nextStep) {
    if ($isEvalNext) {
        $nextLabel = $hasCertTemplate ? 'พิมพ์ใบเซอร์' : 'ทำแบบประเมินผล';
        $nextUrl   = $nextUrlRaw !== '' ? $nextUrlRaw : $myCoursesUrl;
    } elseif ($hasCertTemplate && str_contains($nextTitleRaw, 'ใบเซอร์')) {
        $nextLabel = 'พิมพ์ใบเซอร์';
        $nextUrl   = $nextUrlRaw !== '' ? $nextUrlRaw : $certUrl;
    } else {
        $nextLabel = 'ไปต่อ: ' . ($nextTitleRaw !== '' ? $nextTitleRaw : 'ลำดับถัดไป');
        $nextUrl   = $nextUrlRaw !== '' ? $nextUrlRaw : $myCoursesUrl;
    }
} elseif ($hasCertTemplate) {
    $nextLabel = 'พิมพ์ใบเซอร์';
    $nextUrl   = $certUrl;
} else {
    $nextLabel = 'กลับหน้าหลักสูตรของฉัน';
    $nextUrl   = $myCoursesUrl;
}

$btnBaseStyle      = 'display: inline-block; padding: 12px 28px; border-radius: 6px; text-decoration: none; font-family: inherit; font-size: 14px; font-weight: 600; line-height: 1.4; box-sizing: border-box;';

$isQuestionCorrect = static function (array $q, $ans): bool {
    $type = (string) ($q['type'] ?? '');
    if ($type === 'ถูก/ผิด') {
        return $ans === ($q['answers'][0] ?? null);
    }
    if ($type === 'ตัวเลือกเดี่ยว') {
        return $ans !== null && isset($q['answers'][$ans]) && !empty($q['answers'][$ans]['correct']);
    }
    if ($type === 'หลายตัวเลือก') {
        if (!is_array($ans)) {
            return false;
        }
        $correctIndices = [];
        foreach (($q['answers'] ?? []) as $i => $a) {
            if (!empty($a['correct'])) {
                $correctIndices[] = $i;
            }
        }
        $selected = array_map('intval', $ans);
        sort($selected);
        sort($correctIndices);
        return $selected === $correctIndices;
    }
    if ($type === 'เติมคำในช่องว่าง') {
        return $ans !== null && trim(mb_strtolower((string) $ans)) === trim(mb_strtolower((string) ($q['answers'][0] ?? '')));
    }
    if ($type === 'การจับคู่') {
        if (!is_array($ans)) {
            return false;
        }
        foreach (($q['answers'] ?? []) as $i => $pair) {
            if (!isset($ans[$i]) || $ans[$i] !== ($pair['rightText'] ?? '')) {
                return false;
            }
        }
        return true;
    }
    if ($type === 'การเรียงลำดับ') {
        if (!is_array($ans)) {
            return false;
        }
        $originalOrder = array_column($q['answers'] ?? [], 'text');
        return $ans === $originalOrder;
    }
    return false;
};
?>
<div class="lms-shell">
  <?php include __DIR__ . '/_sidebar.php'; ?>
  <div class="lms-content-col">
    <div style="max-width: 820px; margin: 16px auto; background: #fff; padding: 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,.08);">
      <?php if ($answerOnly): ?>
        <div style="text-align: center; margin-bottom: 28px;">
          <h1 style="color: #0a7f3f; font-size: 28px; margin-bottom: 8px;">เฉลยข้อสอบ</h1>
          <p style="color: #6b7280; margin: 0;">
            หลักสูตร: <strong><?= e($batch['course_title'] ?? '') ?></strong> | แบบทดสอบ: <strong><?= e($lesson['title'] ?? '') ?></strong>
          </p>
        </div>
      <?php else: ?>
        <div style="text-align: center; margin-bottom: 30px;">
          <?php if ($attempt['is_passed']): ?>
            <h1 style="color: #0a7f3f; font-size: 32px;">🎉 ยินดีด้วย! คุณทำข้อสอบผ่านแล้ว</h1>
          <?php else: ?>
            <h1 style="color: #dc2626; font-size: 32px;">❌ การทำข้อสอบครั้งนี้ยังไม่ผ่านเกณฑ์</h1>
          <?php endif; ?>

          <div style="font-size: 48px; font-weight: bold; margin: 20px 0; color: <?= $attempt['is_passed'] ? '#0a7f3f' : '#dc2626' ?>;">
            <?= e($attempt['score']) ?>%
          </div>
          <p style="color: #6b7280; margin-bottom: 8px;">
            เกณฑ์ผ่าน: <?= e($config['pass_grade'] ?? 70) ?>% | ทำข้อสอบเมื่อ: <?= date('d/m/Y H:i', strtotime($attempt['submitted_at'])) ?>
          </p>
          <p style="color: #374151; font-weight: 600; margin: 0;">
            จำนวนครั้งที่ทำได้อีก (คงเหลือ): <?= $remainingAttempts ?> ครั้ง
          </p>

          <?php if (empty($attempt['is_passed']) && $previouslyPassed): ?>
            <div style="margin-top: 14px; padding: 12px 16px; background: #ecfdf5; border: 1px solid #6ee7b7; color: #065f46; border-radius: 6px; font-weight: 600;">
              คุณเคยทำแบบทดสอบนี้ผ่านเกณฑ์มาแล้ว (คะแนนสูงสุดที่ทำได้: <?= e(number_format($bestScore, 2)) ?>%) แต่การทำครั้งนี้ยังไม่ผ่านเกณฑ์
            </div>
          <?php endif; ?>

          <?php if ($remainingAttempts === 1): ?>
            <div style="margin-top: 14px; padding: 12px 16px; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; border-radius: 6px; font-weight: 700;">
              ⚠️ เหลือสิทธิ์ทำได้อีกเพียง 1 ครั้งเท่านั้น
            </div>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($answerOnly): ?>
        <?php foreach ($questions as $index => $q): ?>
          <?php $qType = (string) ($q['type'] ?? ''); ?>
          <div style="border: 1px solid #e5e7eb; padding: 20px; border-radius: 6px; margin-bottom: 15px;">
            <p style="font-weight: bold; margin-bottom: 12px;">ข้อ <?= $index + 1 ?>: <?= nl2br(e((string) ($q['text'] ?? ''))) ?></p>

            <?php if ($qType === 'ตัวเลือกเดี่ยว' || $qType === 'หลายตัวเลือก'): ?>
              <ul style="margin: 0; padding-left: 20px;">
                <?php foreach (($q['answers'] ?? []) as $a): ?>
                  <?php if (!empty($a['correct'])): ?>
                    <li style="padding: 4px 0; margin-bottom: 4px; color: #1f2937;">
                      <?= e((string) ($a['text'] ?? '')) ?>
                    </li>
                  <?php endif; ?>
                <?php endforeach; ?>
              </ul>
            <?php elseif ($qType === 'ถูก/ผิด' || $qType === 'เติมคำในช่องว่าง'): ?>
              <p style="color: #1f2937; margin: 0;">คำตอบที่ถูกต้อง: <?= e((string) (($q['answers'][0] ?? '-'))) ?></p>
            <?php elseif ($qType === 'การจับคู่'): ?>
              <ul style="margin: 0; padding-left: 20px;">
                <?php foreach (($q['answers'] ?? []) as $pair): ?>
                  <li style="margin-bottom: 6px; color: #1f2937;">
                    <span><?= e((string) ($pair['leftText'] ?? '')) ?></span>
                    <span> - </span>
                    <span><?= e((string) ($pair['rightText'] ?? '')) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php elseif ($qType === 'การเรียงลำดับ'): ?>
              <ol style="margin: 0; padding-left: 20px;">
                <?php foreach (($q['answers'] ?? []) as $a): ?>
                  <li style="margin-bottom: 4px; color: #1f2937;"><?= e((string) ($a['text'] ?? '')) ?></li>
                <?php endforeach; ?>
              </ol>
            <?php else: ?>
              <p style="color: #6b7280; margin: 0;">คำถามปลายเปิด (ผู้สอนตรวจให้คะแนน)</p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

      <?php elseif (!empty($attempt['is_passed'])): ?>
        <h3 style="border-bottom: 2px solid #0a7f3f; padding-bottom: 10px; margin-top: 32px;">เฉลยข้อสอบและผลการตอบ</h3>

        <?php foreach ($questions as $index => $q): ?>
          <?php
          $qType     = (string) ($q['type'] ?? '');
          $userAns   = $userAnswers[$index] ?? null;
          $qIsRight  = ($qType === 'คำถามเปิด/เรียความ') ? null : $isQuestionCorrect($q, $userAns);
          ?>
          <div style="border: 1px solid <?= $qIsRight === false ? '#fca5a5' : '#e5e7eb' ?>; padding: 20px; border-radius: 6px; margin-bottom: 15px; background: <?= $qIsRight === false ? '#fffafa' : '#f9fafb' ?>;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 12px;">
              <p style="font-weight: bold; margin: 0;">ข้อ <?= $index + 1 ?>: <?= nl2br(e((string) ($q['text'] ?? ''))) ?></p>
              <?php if ($qIsRight === true): ?>
                <span style="white-space: nowrap; font-size: 13px; font-weight: 700; color: #0a7f3f; background: #dcfce7; padding: 3px 10px; border-radius: 999px;">ตอบถูก</span>
              <?php elseif ($qIsRight === false): ?>
                <span style="white-space: nowrap; font-size: 13px; font-weight: 700; color: #dc2626; background: #fee2e2; padding: 3px 10px; border-radius: 999px;">ตอบไม่ถูก</span>
              <?php endif; ?>
            </div>

            <?php if ($qType === 'ตัวเลือกเดี่ยว' || $qType === 'หลายตัวเลือก'): ?>
              <ul style="list-style: none; padding: 0; margin: 0;">
                <?php foreach (($q['answers'] ?? []) as $aIdx => $a): ?>
                  <?php
                  $isUserChoice = is_array($userAns) ? in_array((string) $aIdx, array_map('strval', $userAns), true) : ($userAns !== null && (string) $userAns === (string) $aIdx);
                  $isCorrect    = !empty($a['correct']);
                  $rowStyle     = 'padding: 8px 12px; margin-bottom: 6px; border-radius: 4px; border: 1px solid #e5e7eb; background: #fff; color: #374151;';
                  $tagText      = '';

                  if ($isCorrect && $isUserChoice) {
                      $rowStyle = 'padding: 8px 12px; margin-bottom: 6px; border-radius: 4px; border: 1px solid #86efac; background: #dcfce7; color: #166534; font-weight: 600;';
                      $tagText  = ' (เฉลย / คุณเลือก)';
                  } elseif ($isCorrect && !$isUserChoice) {
                      $rowStyle = 'padding: 8px 12px; margin-bottom: 6px; border-radius: 4px; border: 1px solid #86efac; background: #f0fdf4; color: #166534; font-weight: 600;';
                      $tagText  = ' (เฉลยที่ถูกต้อง)';
                  } elseif (!$isCorrect && $isUserChoice) {
                      $rowStyle = 'padding: 8px 12px; margin-bottom: 6px; border-radius: 4px; border: 1px solid #fca5a5; background: #fee2e2; color: #991b1b; font-weight: 600;';
                      $tagText  = ' (ที่คุณเลือก - ไม่ถูก)';
                  }
                  ?>
                  <li style="<?= $rowStyle ?>">
                    <?= e((string) ($a['text'] ?? '')) ?><span style="font-size: 13px;"><?= e($tagText) ?></span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php elseif ($qType === 'ถูก/ผิด' || $qType === 'เติมคำในช่องว่าง'): ?>
              <p style="color: #166534; font-weight: 600; margin: 0 0 6px;">เฉลยที่ถูกต้อง: <?= e((string) (($q['answers'][0] ?? '-'))) ?></p>
              <p style="color: <?= $qIsRight ? '#374151' : '#dc2626' ?>; margin: 0;">คำตอบของคุณ: <?= e((string) ($userAns ?? '-')) ?></p>
            <?php elseif ($qType === 'การจับคู่'): ?>
              <ul style="margin: 0; padding-left: 20px;">
                <?php foreach (($q['answers'] ?? []) as $i => $pair): ?>
                  <?php
                  $userMatchedRight = $userAns[$i] ?? '';
                  $isCorrectMatch   = ($userMatchedRight === ($pair['rightText'] ?? ''));
                  ?>
                  <li style="margin-bottom: 6px;">
                    <span style="font-weight: 600;"><?= e((string) ($pair['leftText'] ?? '')) ?></span>
                    <span> = </span>
                    <span style="color: #166534; font-weight: 600;"><?= e((string) ($pair['rightText'] ?? '')) ?></span>
                    <?php if (!$isCorrectMatch): ?>
                      <span style="color: #dc2626; font-size: 13px; margin-left: 8px;">(คุณเลือก: <?= e($userMatchedRight !== '' ? (string) $userMatchedRight : '-') ?>)</span>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php elseif ($qType === 'การเรียงลำดับ'): ?>
              <p style="font-weight: 600; color: #166534; margin: 0 0 6px;">ลำดับที่ถูกต้อง:</p>
              <ol style="margin: 0 0 8px; padding-left: 20px;">
                <?php foreach (($q['answers'] ?? []) as $a): ?>
                  <li><?= e((string) ($a['text'] ?? '')) ?></li>
                <?php endforeach; ?>
              </ol>
              <?php if (is_array($userAns) && !empty($userAns)): ?>
                <p style="font-size: 13px; color: <?= $qIsRight ? '#374151' : '#dc2626' ?>; margin: 0;">
                  ลำดับที่คุณตอบ: <?= e(implode(' → ', array_map('strval', $userAns))) ?>
                </p>
              <?php endif; ?>
            <?php else: ?>
              <p style="color: #6b7280; margin: 0;">คำตอบของคุณ: <?= e((string) ($userAns ?? '-')) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>

      <?php else: ?>
        <div style="text-align: center; padding: 24px; background: #fef2f2; border-radius: 8px; color: #991b1b;">
          <?php if ($remainingAttempts > 0): ?>
            <p style="margin: 0;">คุณสามารถกลับไปทำข้อสอบใหม่ได้อีก <strong><?= $remainingAttempts ?> ครั้ง</strong></p>
          <?php else: ?>
            <p style="margin: 0;">คุณใช้สิทธิ์ทำแบบทดสอบครบจำนวนครั้งที่กำหนดแล้ว</p>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <div style="text-align: center; margin-top: 36px; display: flex; justify-content: center; gap: 12px; flex-wrap: wrap;">
        <?php if (!$answerOnly && !empty($attempt['is_passed'])): ?>
          <a href="<?= e($nextUrl) ?>" style="<?= $btnBaseStyle ?> background: #0a7f3f; color: #fff;">
            <?= e($nextLabel) ?>
          </a>
        <?php elseif ($answerOnly): ?>
          <a href="<?= e(url('learn/exam/' . (int) $batch['id'] . '/' . urlencode((string) $lesson['uid']))) ?>" style="<?= $btnBaseStyle ?> background: #0a7f3f; color: #fff;">
            กลับหน้าแบบทดสอบ
          </a>
        <?php elseif ($remainingAttempts > 0): ?>
          <a href="<?= e($retryUrl) ?>" style="<?= $btnBaseStyle ?> background: #0a7f3f; color: #fff;">
            กลับไปทำข้อสอบใหม่
          </a>
          <a href="<?= e(url('learn/' . $batch['id'])) ?>" style="<?= $btnBaseStyle ?> background: #f3f4f6; color: #374151;">
            กลับสู่หน้าบทเรียน
          </a>
          <a href="<?= e($overviewUrl) ?>" style="<?= $btnBaseStyle ?> background: #eff6ff; color: #1d4ed8;">
            ไปหน้า Overview
          </a>
        <?php else: ?>
          <a href="<?= e($myCoursesUrl) ?>" style="<?= $btnBaseStyle ?> background: #374151; color: #fff;">
            กลับหน้าหลักสูตรของฉัน
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
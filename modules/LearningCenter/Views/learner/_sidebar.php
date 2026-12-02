<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : _sidebar.php
 * Description  : Shared learner left sidebar with progress, overview & steps
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.1
 * ====================================================================
 */

/** @var array $batch, $topics, $progressMap, $gate, $overall */
/** @var string $currentUid */
/** @var array|null $evaluationStep, $certificateStep */

$overviewUrl = url('learn/' . (int)$batch['id']) . '?overview=1';
$isOverviewActive = !empty($isOverviewPage);

$batchLabel = trim((string)($batch['batch_no'] ?? ''));
$dateText   = trim((string)($batch['date_text'] ?? ''));
$batchTitleLine = trim($batchLabel . ($dateText !== '' ? ' ' . $dateText : ''));

// ตรวจสอบว่ามีรายการในหลักสูตรประเภทเดียวคือแบบทดสอบ/แบบสอบถามหรือไม่
$nonQuizItems = 0;
$quizItems    = 0;
foreach (($topics ?? []) as $t) {
    foreach (($t['lessons'] ?? []) as $les) {
        if (($les['mapped_type'] ?? '') === 'quiz') {
            $quizItems++;
        } else {
            $nonQuizItems++;
        }
    }
}
$isQuizOnlyCourse = ($quizItems > 0 && $nonQuizItems === 0);
$hasSingleTopic   = (is_array($topics ?? null) && count($topics) === 1);

// ตรวจสอบว่ามีแบบประเมินผลที่ต้องทำให้เสร็จก่อนปลดล็อกใบเซอร์หรือไม่
$evaluationDone = true;
if (!empty($evaluationStep)) {
    $evalUid    = (string)($evaluationStep['uid'] ?? '');
    $evalStatus = (string)($progressMap[$evalUid]['status'] ?? '');
    if ($evalStatus !== 'completed') {
        $evaluationDone = false;
    }
    if (isset($evaluationStep['is_completed'])) {
        $evaluationDone = !empty($evaluationStep['is_completed']);
    } elseif (isset($evaluationStep['completed'])) {
        $evaluationDone = !empty($evaluationStep['completed']);
    }
}
?>
<style>
.lms-shell{display:grid;grid-template-columns:320px 1fr;gap:0;min-height:calc(100vh - 80px);background:#f8fafb}
.lms-sidebar{background:#fff;border-right:1px solid #e5e7eb;overflow-y:auto;max-height:calc(100vh - 80px);display:flex;flex-direction:column}
.lms-sidebar-header{padding:16px;border-bottom:1px solid #e5e7eb}
.btn-back{display:inline-flex;align-items:center;gap:6px;color:#6b7280;text-decoration:none;font-size:13px;margin-bottom:12px;font-weight:600}
.btn-back:hover{color:#0a7f3f}
.lms-overview-bar{padding:8px 16px;border-bottom:1px solid #e5e7eb;background:#fcfdfd}
.lms-overview-link{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:6px;color:#374151;text-decoration:none;font-size:14px;font-weight:600;transition:background .15s,color .15s}
.lms-overview-link:hover,.lms-overview-link.active{background:#e7f6ec;color:#0a7f3f}
.lms-topic{padding:12px 16px;border-bottom:1px solid #f0f2f5}
.lms-topic h4{margin:0 0 8px;font-size:14px;color:#0a7f3f;font-weight:600}
.lms-topic ul{list-style:none;padding:0;margin:0}
.lms-topic li a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:6px;color:#374151;text-decoration:none;font-size:14px}
.lms-topic li.active a{background:#e7f6ec;color:#0a7f3f;font-weight:600}
.lms-topic li a:hover{background:#f3f4f6}
.lms-topic .check{color:#16a34a;font-weight:bold;margin-left:auto}
.lms-topic .lock{color:#9ca3af;margin-left:auto;font-size:14px}
.lms-topic li.locked a{color:#9ca3af;cursor:not-allowed;background:#f9fafb;pointer-events:auto;user-select:none}
.lms-bar{height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden}
.lms-bar>span{display:block;height:100%;background:#0a7f3f;transition:width .3s}
.lms-content-col{padding:24px;overflow-y:auto;min-width:0}
@media (max-width:900px){.lms-shell{grid-template-columns:1fr}.lms-sidebar{max-height:none;border-right:0;border-bottom:1px solid #e5e7eb}}
</style>

<aside class="lms-sidebar">
  <div class="lms-sidebar-header">
    <a href="<?= e(url('my-courses?role=learner')) ?>" class="btn-back">← กลับหน้าหลักสูตรของฉัน</a>
    <h4 style="margin:0 0 4px;color:#0a7f3f;"><?= e($batch['course_title'] ?? '') ?></h4>
    <?php if ($batchTitleLine !== ''): ?>
      <small style="color:#6b7280;display:block;margin-bottom:12px;"><?= e($batchTitleLine) ?></small>
    <?php else: ?>
      <div style="margin-bottom:12px;"></div>
    <?php endif; ?>
    <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;margin-bottom:6px;color:#4b5563;">
      <span>ความคืบหน้า</span>
      <strong><?= (int)($overall ?? 0) ?>%</strong>
    </div>
    <div class="lms-bar"><span style="width:<?= (int)($overall ?? 0) ?>%"></span></div>
    <?php if (!empty($gate['expires_at']) && ($gate['reason'] ?? '') !== 'expired'): ?>
      <p style="margin:8px 0 0;color:#9ca3af;font-size:11px">เข้าเรียนได้ถึง <?= e(date('d/m/Y', strtotime($gate['expires_at']))) ?></p>
    <?php endif; ?>
  </div>

  <?php if (!$isQuizOnlyCourse): ?>
    <div class="lms-overview-bar">
      <a href="<?= e($overviewUrl) ?>" class="lms-overview-link <?= $isOverviewActive ? 'active' : '' ?>">
        <span>🏠</span>
        <span>Overview</span>
      </a>
    </div>
  <?php endif; ?>

  <?php foreach (($topics ?? []) as $topic): ?>
    <div class="lms-topic">
      <?php if (!$hasSingleTopic && !empty($topic['title'])): ?>
        <h4><?= e($topic['title']) ?></h4>
      <?php endif; ?>
      <ul>
        <?php foreach (($topic['lessons'] ?? []) as $l): ?>
          <?php
          $uid = (string)($l['uid'] ?? '');
          $st  = $progressMap[$uid]['status'] ?? '';
          $mType = $l['mapped_type'] ?? '';
          $itemHref = $mType === 'quiz'
              ? url('learn/exam/' . (int)$batch['id'] . '/' . $uid)
              : url('learn/' . (int)$batch['id']) . '?lesson=' . $uid;
          ?>
          <li class="<?= (!$isOverviewActive && $uid === ($currentUid ?? '')) ? 'active' : '' ?>">
            <a href="<?= e($itemHref) ?>">
              <span><?= ['video'=>'▶','pdf'=>'📄','quiz'=>'📝','text'=>'📖'][$mType] ?? '•' ?></span>
              <span><?= e($l['title'] ?? '') ?></span>
              <?php if ($st === 'completed'): ?><span class="check">✓</span><?php endif; ?>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endforeach; ?>

  <?php if (!empty($evaluationStep) || !empty($certificateStep)): ?>
    <div class="lms-topic" style="background:#f9fafb;border-top:2px solid #e5e7eb;">
      <ul>
        <?php if (!empty($evaluationStep)): ?>
          <li class="<?= (($currentUid ?? '') === ($evaluationStep['uid'] ?? '')) ? 'active' : '' ?> <?= !empty($evaluationStep['is_locked']) ? 'locked' : '' ?>">
            <?php if (!empty($evaluationStep['is_locked'])): ?>
              <a href="javascript:void(0);" aria-disabled="true" onclick="alert('⚠️ กรุณาเรียนให้จบทุกบทเรียนก่อนทำแบบประเมินนะคะ'); return false;">
                <span>📋</span>
                <span><?= e($evaluationStep['title']) ?></span>
                <span class="lock">🔒</span>
              </a>
            <?php else: ?>
              <a href="<?= e($evaluationStep['url']) ?>">
                <span>📋</span>
                <span><?= e($evaluationStep['title']) ?></span>
              </a>
            <?php endif; ?>
          </li>
        <?php endif; ?>

        <?php if (!empty($certificateStep)): ?>
          <?php
          $certLocked = !empty($certificateStep['is_locked']) || (!empty($evaluationStep) && !$evaluationDone);
          $certAlertMsg = (!empty($evaluationStep) && !$evaluationDone)
              ? '⚠️ กรุณาทำแบบประเมินผลให้เสร็จก่อนพิมพ์ใบเซอร์นะคะ'
              : '⚠️ กรุณาเรียนจบและทำแบบประเมินให้เสร็จก่อนพิมพ์ใบเซอร์นะคะ';
          ?>
          <li class="<?= (!$certLocked && ($currentUid ?? '') === ($certificateStep['uid'] ?? '')) ? 'active' : '' ?> <?= $certLocked ? 'locked' : '' ?>">
            <?php if ($certLocked): ?>
              <a href="javascript:void(0);" aria-disabled="true" data-locked="1" onclick="alert('<?= e($certAlertMsg) ?>'); return false;">
                <span>🏆</span>
                <span><?= e($certificateStep['title']) ?></span>
                <span class="lock">🔒</span>
              </a>
            <?php else: ?>
              <a href="<?= e($certificateStep['url']) ?>">
                <span>🏆</span>
                <span><?= e($certificateStep['title']) ?></span>
              </a>
            <?php endif; ?>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  <?php endif; ?>
</aside>
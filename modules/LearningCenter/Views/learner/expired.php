<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : expired.php
 * Description  : Displays course/batch/enrollment/content status page
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
 */

/** @var array $batch */
/** @var string $reason */

$reason     = (string) ($reason ?? 'no_content');
$batchId    = (int) ($batch['id'] ?? 0);
$courseSlug = trim((string) ($batch['course_slug'] ?? $batch['slug'] ?? ''));

if ($courseSlug !== '') {
    $purchaseUrl = url('courses/' . rawurlencode($courseSlug)) . ($batchId > 0 ? '?batch=' . $batchId : '');
} else {
    $purchaseUrl = url('courses') . ($batchId > 0 ? '?batch=' . $batchId : '');
}

// หาบทเรียนแรก (เช่น บทที่ 1) กรณีหลักสูตรมีบทเรียนอยู่จริง
$firstLessonUrl   = '';
$firstLessonTitle = 'บทที่ 1';
if (!empty($topics) && is_array($topics) && $batchId > 0) {
    foreach ($topics as $t) {
        foreach ($t['lessons'] ?? [] as $les) {
            $lUid = (string) ($les['uid'] ?? '');
            if ($lUid !== '') {
                $firstLessonTitle = (string) ($les['title'] ?? 'บทที่ 1');
                $firstLessonUrl   = (($les['mapped_type'] ?? '') === 'quiz')
                    ? url('learn/exam/' . $batchId . '/' . rawurlencode($lUid))
                    : url('learn/' . $batchId) . '?lesson=' . rawurlencode($lUid);
                break 2;
            }
        }
    }
}

$hideBackToLesson = in_array($reason, ['waiting_open', 'inactive', 'expired', 'not_purchased', 'not_found'], true);
$hasLesson        = ($firstLessonUrl !== '') && !$hideBackToLesson;

$statusInfo = match ($reason) {
    'inactive'         => ['badge' => 'ยังไม่เปิดใช้งาน',  'detail' => 'หลักสูตรหลักหรือรุ่นเรียนนี้ยังไม่เปิดให้เข้าเรียนในขณะนี้ กรุณาติดต่อเจ้าหน้าที่ค่ะ'],
    'not_purchased'    => ['badge' => 'ยังไม่ได้สั่งซื้อ',    'detail' => 'คุณยังไม่ได้สั่งซื้อหรือลงทะเบียนในหลักสูตรรุ่นนี้ กรุณาทำรายการสั่งซื้อก่อนเข้าเรียนค่ะ'],
    'pending_approval' => ['badge' => 'รอการอนุมัติ',       'detail' => 'ระบบได้รับข้อมูลของคุณแล้ว อยู่ระหว่างรอการตรวจสอบและอนุมัติจากผู้ดูแลค่ะ'],
    'expired'          => ['badge' => 'หมดอายุการเข้าถึง',  'detail' => 'ระยะเวลาการเข้าเรียนของหลักสูตรรุ่นนี้สิ้นสุดแล้ว กรุณาติดต่อผู้ดูแลระบบค่ะ'],
    'waiting_open'     => ['badge' => 'รอเวลาเปิดระบบ',    'detail' => 'แบบทดสอบของหลักสูตรรุ่นนี้ยังไม่เปิดให้ทำในขณะนี้ กรุณารอเจ้าหน้าที่เปิดระบบหลังการอบรมนะคะ'],
    'not_found'        => ['badge' => 'ไม่พบข้อมูล',         'detail' => 'ไม่พบข้อมูลหลักสูตรหรือรุ่นเรียนที่ต้องการค่ะ'],
    default            => ['badge' => 'ยังไม่มีบทเรียน',     'detail' => 'หลักสูตรรุ่นนี้ยังไม่มีบทเรียนหรือเนื้อหา กรุณาตรวจสอบอีกครั้งภายหลังนะคะ'],
};

$headingTitle = $reason === 'not_found'
    ? 'ไม่พบข้อมูลหลักสูตร'
    : (string) ($batch['course_title'] ?? 'หลักสูตร');

$hasSidebar     = !empty($topics) && is_array($topics);
$batchLabel     = trim((string) ($batch['batch_no'] ?? ''));
$dateText       = trim((string) ($batch['date_text'] ?? ''));
$batchTitleLine = trim($batchLabel . ($dateText !== '' ? ' ' . $dateText : ''));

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
?>
<style>
.lms-status-layout{display:grid;grid-template-columns:320px 1fr;min-height:calc(100vh - 80px);background:#f8fafb}
.lms-status-sidebar{background:#fff;border-right:1px solid #e5e7eb;overflow-y:auto;max-height:calc(100vh - 80px);display:flex;flex-direction:column}
.lms-status-header{padding:16px;border-bottom:1px solid #e5e7eb}
.lms-status-back{display:inline-flex;align-items:center;gap:6px;color:#6b7280;text-decoration:none;font-size:13px;margin-bottom:12px;font-weight:600}
.lms-status-back:hover{color:#0a7f3f}
.lms-status-overview-bar{padding:8px 16px;border-bottom:1px solid #e5e7eb;background:#fcfdfd}
.lms-status-overview-link{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:6px;color:#374151;text-decoration:none;font-size:14px;font-weight:600}
.lms-status-overview-link:hover{background:#e7f6ec;color:#0a7f3f}
.lms-status-topic{padding:12px 16px;border-bottom:1px solid #f0f2f5}
.lms-status-topic h4{margin:0 0 8px;font-size:14px;color:#0a7f3f;font-weight:600}
.lms-status-topic ul{list-style:none;padding:0;margin:0}
.lms-status-topic li a{display:flex;align-items:center;gap:8px;padding:8px 10px;border-radius:6px;color:#374151;text-decoration:none;font-size:14px}
.lms-status-topic li.active a{background:#e7f6ec;color:#0a7f3f;font-weight:600}
.lms-status-topic li a:hover{background:#f3f4f6}
.lms-status-topic .check{color:#16a34a;font-weight:bold;margin-left:auto}
.lms-status-topic .lock{color:#9ca3af;margin-left:auto;font-size:14px}
.lms-status-topic li.locked a{color:#9ca3af;cursor:not-allowed;background:#f9fafb}
.lms-status-bar{height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden}
.lms-status-bar>span{display:block;height:100%;background:#0a7f3f}
.lms-status-main{padding:24px;overflow-y:auto}
@media (max-width:900px){.lms-status-layout{grid-template-columns:1fr}.lms-status-sidebar{max-height:none}}
</style>

<?php if ($hasSidebar): ?>
<div class="lms-status-layout">
  <aside class="lms-status-sidebar">
    <div class="lms-status-header">
      <a href="<?= e(url('my-courses?role=learner')) ?>" class="lms-status-back">← กลับหน้าหลักสูตรของฉัน</a>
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
      <div class="lms-status-bar"><span style="width:<?= (int)($overall ?? 0) ?>%"></span></div>
    </div>

    <?php if (!$isQuizOnlyCourse): ?>
      <div class="lms-status-overview-bar">
        <a href="<?= url('learn/' . $batchId) . '?overview=1' ?>" class="lms-status-overview-link">
          <span>🏠</span>
          <span>Overview</span>
        </a>
      </div>
    <?php endif; ?>

    <?php
    $prevDone = true;
    foreach ($topics as $topic):
    ?>
      <div class="lms-status-topic">
        <?php if (!$hasSingleTopic && !empty($topic['title'])): ?>
          <h4><?= e($topic['title']) ?></h4>
        <?php endif; ?>
        <ul>
          <?php foreach ($topic['lessons'] ?? [] as $l):
            $uid = (string)($l['uid'] ?? '');
            $st = $progressMap[$uid]['status'] ?? '';
            $isDone = ($st === 'completed');
            $isQuiz = (($l['mapped_type'] ?? '') === 'quiz');
            $isQuizLocked = $isQuiz && !$prevDone;
            $lessonHref = $isQuiz
                ? url('learn/exam/' . $batchId . '/' . rawurlencode($uid))
                : url('learn/' . $batchId) . '?lesson=' . rawurlencode($uid);
          ?>
            <li class="<?= $uid === ($currentUid ?? '') ? 'active' : '' ?> <?= $isQuizLocked ? 'locked' : '' ?>">
              <?php if ($isQuizLocked): ?>
                <a href="javascript:void(0);" onclick="alert('⚠️ กรุณาเรียนบทเรียนให้จบก่อนทำแบบทดสอบนะคะ');">
                  <span>📝</span>
                  <span><?= e($l['title']) ?></span>
                  <span class="lock">🔒</span>
                </a>
              <?php else: ?>
                <a href="<?= $lessonHref ?>">
                  <span><?= ['video'=>'▶','pdf'=>'📄','quiz'=>'📝','text'=>'📖'][$l['mapped_type']] ?? '•' ?></span>
                  <span><?= e($l['title']) ?></span>
                  <?php if ($isDone): ?><span class="check">✓</span><?php endif; ?>
                </a>
              <?php endif; ?>
            </li>
          <?php
            $prevDone = $isDone;
          endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>

    <?php if (!empty($evaluationStep) || !empty($certificateStep)): ?>
    <div class="lms-status-topic" style="background:#f9fafb;border-top:2px solid #e5e7eb;">
      <ul>
        <?php if (!empty($evaluationStep)): ?>
          <li class="<?= !empty($evaluationStep['is_locked']) ? 'locked' : '' ?>">
            <?php if (!empty($evaluationStep['is_locked'])): ?>
              <a href="javascript:void(0);" onclick="alert('⚠️ กรุณาเรียนให้จบทุกบทเรียนก่อนทำแบบประเมินนะคะ');">
                <span>📋</span>
                <span><?= e($evaluationStep['title']) ?></span>
                <span class="lock">🔒</span>
              </a>
            <?php else: ?>
              <a href="<?= $evaluationStep['url'] ?>">
                <span>📋</span>
                <span><?= e($evaluationStep['title']) ?></span>
              </a>
            <?php endif; ?>
          </li>
        <?php endif; ?>

        <?php if (!empty($certificateStep)): ?>
          <li class="<?= !empty($certificateStep['is_locked']) ? 'locked' : '' ?>">
            <?php if (!empty($certificateStep['is_locked'])): ?>
              <a href="javascript:void(0);" onclick="alert('⚠️ กรุณาเรียนจบและทำแบบประเมินให้เสร็จก่อนพิมพ์ใบเซอร์นะคะ');">
                <span>🏆</span>
                <span><?= e($certificateStep['title']) ?></span>
                <span class="lock">🔒</span>
              </a>
            <?php else: ?>
              <a href="<?= $certificateStep['url'] ?>">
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
  <div class="lms-status-main">
<?php endif; ?>

<div style="max-width:720px;margin:48px auto;padding:32px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;text-align:center;">
  <div style="display:inline-block;padding:4px 12px;border-radius:999px;background:#eef5ff;color:#1e3a8a;font-size:13px;font-weight:600;margin-bottom:12px;">
    <?= e($statusInfo['badge']) ?>
  </div>
  <h2 style="margin:0 0 10px;color:#111827;"><?= e($headingTitle) ?></h2>
  <p style="margin:0 0 24px;color:#4b5563;line-height:1.6;"><?= e($statusInfo['detail']) ?></p>
  <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;">
    <?php if ($hasLesson): ?>
      <a href="<?= e($firstLessonUrl) ?>" style="display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:#0a7f3f;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">
        ← ย้อนกลับไป<?= e($firstLessonTitle) ?>
      </a>
    <?php endif; ?>

    <?php if ($reason === 'not_purchased'): ?>
      <a href="<?= e($purchaseUrl) ?>" style="display:inline-flex;align-items:center;gap:6px;padding:10px 22px;background:#0a7f3f;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">
        ไปหน้าสั่งซื้อหลักสูตร
      </a>
    <?php elseif ($reason === 'not_found'): ?>
      <a href="<?= url('courses') ?>" style="display:inline-flex;align-items:center;gap:6px;padding:10px 22px;background:#0a7f3f;color:#fff;text-decoration:none;border-radius:8px;font-weight:600;">
        ไปหน้ารวมหลักสูตร
      </a>
    <?php endif; ?>

    <a href="<?= e(url('my-courses?role=learner')) ?>" style="display:inline-flex;align-items:center;gap:6px;padding:10px 20px;background:#f3f4f6;color:#374151;text-decoration:none;border-radius:8px;font-weight:600;">
      ← กลับหน้าหลักสูตรของฉัน
    </a>
  </div>
</div>

<?php if ($hasSidebar): ?>
  </div>
</div>
<?php endif; ?>
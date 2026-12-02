<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : player.php
 * Description  : Course lesson player view with left navigation sidebar
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
 */

/** @var array $batch, $topics, $current, $prevStep, $nextStep, $evaluationStep, $certificateStep, $allLessonsDone, $progressMap, $gate, $overall, $token, $currentUid, $minWatchPct */

$batchLabel = trim((string)($batch['batch_no'] ?? ''));
$dateText   = trim((string)($batch['date_text'] ?? ''));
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
.lms-player{display:grid;grid-template-columns:320px 1fr;gap:0;min-height:calc(100vh - 80px);background:#f8fafb}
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
.lms-topic li.locked a{color:#9ca3af;cursor:not-allowed;background:#f9fafb}
.lms-topic li.locked a:hover{background:#f9fafb}
.lms-main{padding:24px;overflow-y:auto;height:calc(100vh - 80px)}
.lms-content-area{margin-bottom:24px}
.lms-bar{height:8px;background:#e5e7eb;border-radius:4px;overflow:hidden}
.lms-bar>span{display:block;height:100%;background:#0a7f3f;transition:width .3s}
.lms-teaser{position:relative;padding:48px;text-align:center;background:#fff;border-radius:8px}
.lms-teaser .badge{display:inline-block;padding:6px 12px;background:#fef3c7;color:#92400e;border-radius:6px;font-size:13px;margin-bottom:12px}
video{width:100%;max-height:calc(100vh - 350px);background:#000;border-radius:8px;display:block}
.lms-action-group{display:flex;justify-content:center;align-items:center;gap:16px;margin-top:24px;padding-top:16px;border-top:1px dashed #e5e7eb;flex-wrap:wrap}
.btn-nav{display:inline-flex;align-items:center;gap:8px;padding:10px 20px;border-radius:6px;text-decoration:none;font-weight:600;font-size:14px;transition:all 0.2s}
.btn-nav-prev{background:#fff;color:#374151;border:1px solid #d1d5db}
.btn-nav-prev:hover{background:#f3f4f6;color:#0a7f3f;border-color:#0a7f3f}
.btn-nav-prev.disabled{opacity:0.5;cursor:not-allowed;pointer-events:none;background:#f3f4f6;border-color:#e5e7eb;color:#9ca3af}
.btn-nav-next{background:#0a7f3f;color:#fff;border:1px solid #0a7f3f}
.btn-nav-next:hover{background:#086530}
.btn-nav-finish{background:#0284c7;color:#fff;border:1px solid #0284c7}
.btn-nav-finish:hover{background:#0369a1}
.btn-confirm{display:inline-flex;align-items:center;gap:8px;background:#0ea5e9;color:#fff;padding:10px 24px;border-radius:6px;border:none;font-size:15px;font-weight:600;cursor:pointer;transition:0.2s}
.btn-confirm:hover{background:#0284c7;transform:translateY(-1px)}
.btn-confirm:disabled{background:#9ca3af;cursor:not-allowed;transform:none}
@media (max-width:900px){.lms-player{grid-template-columns:1fr}.lms-sidebar,.lms-main{max-height:none;height:auto}}
</style>

<div class="lms-player">
  <aside class="lms-sidebar">
    <div class="lms-sidebar-header">
      <a href="<?= e(url('my-courses?role=learner')) ?>" class="btn-back">← กลับหน้าหลักสูตรของฉัน</a>
      <h4 style="margin:0 0 4px;color:#0a7f3f;"><?= e($batch['course_title']) ?></h4>
      <?php if ($batchTitleLine !== ''): ?>
        <small style="color:#6b7280;display:block;margin-bottom:12px;"><?= e($batchTitleLine) ?></small>
      <?php else: ?>
        <div style="margin-bottom:12px;"></div>
      <?php endif; ?>
      <div style="display:flex;justify-content:space-between;align-items:center;font-size:12px;margin-bottom:6px;color:#4b5563;">
        <span>ความคืบหน้า</span>
        <strong><?= (int)$overall ?>%</strong>
      </div>
      <div class="lms-bar"><span style="width:<?= (int)$overall ?>%"></span></div>
      <?php if (!empty($gate['expires_at']) && $gate['reason'] !== 'expired'): ?>
        <p style="margin:8px 0 0;color:#9ca3af;font-size:11px">เข้าเรียนได้ถึง <?= e(date('d/m/Y', strtotime($gate['expires_at']))) ?></p>
      <?php endif; ?>
    </div>

    <?php if (!$isQuizOnlyCourse): ?>
      <div class="lms-overview-bar">
        <a href="<?= url('learn/' . (int)$batch['id']) . '?overview=1' ?>" class="lms-overview-link">
          <span>🏠</span>
          <span>Overview</span>
        </a>
      </div>
    <?php endif; ?>

    <?php
    $prevDoneForLesson = true;
    foreach ($topics as $topic):
    ?>
      <div class="lms-topic">
        <?php if (!$hasSingleTopic && !empty($topic['title'])): ?>
          <h4><?= e($topic['title']) ?></h4>
        <?php endif; ?>
        <ul>
          <?php foreach ($topic['lessons'] as $l):
            $uid = (string)($l['uid'] ?? '');
            $st = $progressMap[$uid]['status'] ?? '';
            $isDone = ($st === 'completed');
            $isQuiz = (($l['mapped_type'] ?? '') === 'quiz');
            $isQuizLocked = $isQuiz && !$prevDoneForLesson;
            $lessonHref = $isQuiz
                ? url('learn/exam/' . (int)$batch['id'] . '/' . rawurlencode($uid))
                : url('learn/' . (int)$batch['id']) . '?lesson=' . rawurlencode($uid);
          ?>
            <li class="<?= $uid === $currentUid ? 'active' : '' ?> <?= $isQuizLocked ? 'locked' : '' ?>">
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
            $prevDoneForLesson = $isDone;
          endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>

    <?php if ($evaluationStep || $certificateStep): ?>
    <div class="lms-topic" style="background:#f9fafb;border-top:2px solid #e5e7eb;">
      <ul>
        <?php if ($evaluationStep): ?>
          <li class="<?= $currentUid === $evaluationStep['uid'] ? 'active' : '' ?> <?= $evaluationStep['is_locked'] ? 'locked' : '' ?>">
            <?php if ($evaluationStep['is_locked']): ?>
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

        <?php if ($certificateStep): ?>
          <li class="<?= $currentUid === $certificateStep['uid'] ? 'active' : '' ?> <?= $certificateStep['is_locked'] ? 'locked' : '' ?>">
             <?php if ($certificateStep['is_locked']): ?>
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

  <main class="lms-main">
    <div class="lms-content-area">
      <?php if (!$gate['can_play']): ?>
        <div class="lms-teaser">
          <div class="badge"><?= $gate['reason'] === 'expired' ? 'หมดอายุการเข้าถึง' : 'รอการอนุมัติ' ?></div>
          <h2><?= e($current['title'] ?? '') ?></h2>
          <p style="color:#6b7280;margin-top:12px"><?= $gate['reason'] === 'expired' ? 'กรุณาติดต่อผู้ดูแลหลักสูตรเพื่อขอขยายเวลานะคะ' : 'เนื้อหาจะเปิดให้เรียนหลังผู้ดูแลอนุมัติคำสั่งซื้อนะคะ' ?></p>
        </div>
      <?php elseif ($current['mapped_type'] === 'video'): ?>
        <h2 style="margin:0 0 16px"><?= e($current['title']) ?></h2>
        <video id="lms-video" controls preload="metadata" data-batch="<?= (int)$batch['id'] ?>" data-uid="<?= e($current['uid']) ?>" data-progress-url="<?= url('learn/progress') ?>" data-csrf="<?= e(\App\Core\Csrf::token()) ?>" data-resume="<?= (int)($progressMap[$current['uid']]['last_position_sec'] ?? 0) ?>" data-min-pct="<?= $minWatchPct ?>">
          <source src="<?= url('learn/video/' . (int)$batch['id'] . '/' . rawurlencode($current['uid'])) ?>?t=<?= urlencode($token) ?>" type="video/mp4">
        </video>
      <?php elseif ($current['mapped_type'] === 'text'): ?>
        <h2 style="margin:0 0 16px"><?= e($current['title']) ?></h2>
        <div style="background:#fff;padding:24px;border-radius:8px;box-shadow:0 1px 3px rgba(0,0,0,.05);line-height:1.6;color:#374151;white-space:pre-wrap;font-size:16px;">
          <?= e($current['description'] ?? '') ?>
        </div>
      <?php elseif ($current['mapped_type'] === 'pdf'): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
          <h2 style="margin:0"><?= e($current['title']) ?></h2>
          <a href="<?= url('learn/pdf/' . (int)$batch['id'] . '/' . rawurlencode($current['uid'])) ?>?t=<?= urlencode($token) ?>" target="_blank" style="font-size:14px;color:#0a7f3f;text-decoration:underline;">เปิดในหน้าต่างใหม่</a>
        </div>
        <div style="background:#e5e7eb;border-radius:8px;overflow:hidden;height:calc(100vh - 380px);min-height:400px;">
          <iframe src="<?= url('learn/pdf/' . (int)$batch['id'] . '/' . rawurlencode($current['uid'])) ?>?t=<?= urlencode($token) ?>#toolbar=0" width="100%" height="100%" style="border:none;"></iframe>
        </div>
      <?php elseif ($current['mapped_type'] === 'quiz'): ?>
      <div class="lms-teaser">
        <h2>📝 <?= e($current['title']) ?></h2>
        <p style="color:#6b7280;margin-bottom:20px;">แบบทดสอบนี้มี <?= count($current['_config']['questions'] ?? []) ?> ข้อ (เกณฑ์ผ่าน <?= $current['_config']['pass_grade'] ?? 70 ?>%)</p>
        <a href="<?= url('learn/exam/' . (int)$batch['id'] . '/' . rawurlencode($current['uid'])) ?>" class="btn-confirm" style="text-decoration:none;background:#0a7f3f;">เริ่มทำข้อสอบ</a>
      </div>
      <?php else: ?>
         <div class="lms-teaser">
          <h2><?= e($current['title']) ?></h2>
          <p style="color:#6b7280">กรุณากดปุ่มด้านล่างเพื่อดำเนินการต่อนะคะ</p>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($gate['can_play']): ?>
    <div class="lms-action-group">
      <?php if ($prevStep): ?>
        <a href="<?= $prevStep['url'] ?>" class="btn-nav btn-nav-prev">← <?= e($prevStep['title']) ?></a>
      <?php else: ?>
        <span class="btn-nav btn-nav-prev disabled">← บทก่อนหน้า</span>
      <?php endif; ?>

      <?php if (in_array($current['mapped_type'], ['text', 'pdf'])): ?>
        <?php $isDone = ($progressMap[$current['uid']]['status'] ?? '') === 'completed'; ?>
        <button class="btn-confirm" onclick="markComplete('<?= e($current['uid']) ?>', '<?= e($current['mapped_type']) ?>', this, '<?= $nextStep ? $nextStep['url'] : '' ?>')" <?= $isDone ? 'disabled' : '' ?>>
            <?= $isDone ? '✅ อ่านจบแล้ว' : '✅ อ่านจบแล้ว' ?>
        </button>
      <?php endif; ?>

      <?php if ($nextStep && !empty($nextStep['is_locked'])): ?>
        <span class="btn-nav btn-nav-next disabled" style="background:#f3f4f6;color:#9ca3af;border-color:#e5e7eb;">🔒 เรียนให้จบก่อนทำแบบทดสอบ</span>
      <?php elseif ($nextStep): ?>
        <a href="<?= $nextStep['url'] ?>" class="btn-nav <?= $nextStep['type'] === 'certificate' ? 'btn-nav-finish' : 'btn-nav-next' ?>">
          <?= e($nextStep['btn_label']) ?> →
        </a>
      <?php else: ?>
        <a href="<?= e(url('my-courses?role=learner')) ?>" class="btn-nav btn-nav-finish">จบหลักสูตร / กลับหน้าหลักสูตรของฉัน</a>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </main>
</div>

<script src="<?= asset('lms/js/video-tracker.js') ?>"></script>
<script>
function markComplete(uid, type, btnElement, nextUrl) {
    btnElement.innerText = 'กำลังบันทึก...';
    btnElement.disabled = true;
    fetch('<?= url('learn/progress') ?>', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
            'X-CSRF-Token': '<?= e(\App\Core\Csrf::token()) ?>'
        },
        body: `_token=<?= e(\App\Core\Csrf::token()) ?>&batch_id=<?= (int)$batch['id'] ?>&lesson_uid=${encodeURIComponent(uid)}&lesson_type=${encodeURIComponent(type)}&current=100&duration=100`
    })
    .then(res => res.json())
    .then(data => {
        if (data.ok) {
            btnElement.innerText = '✅ อ่านจบแล้ว';
            if (nextUrl && nextUrl !== '') {
                window.location.href = nextUrl;
            } else {
                window.location.reload();
            }
        } else {
            alert('เกิดข้อผิดพลาด: ' + (data.error || 'Unknown'));
            btnElement.innerText = '✅ อ่านจบแล้ว';
            btnElement.disabled = false;
        }
    })
    .catch(() => {
        alert('ไม่สามารถเชื่อมต่อได้นะคะ');
        btnElement.innerText = '✅ อ่านจบแล้ว';
        btnElement.disabled = false;
    });
}
</script>
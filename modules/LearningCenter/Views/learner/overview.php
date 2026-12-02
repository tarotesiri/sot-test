<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : overview.php
 * Description  : Course batch overview page with syllabus and progress
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
 */

/** @var array $batch, $topics, $counts, $syllabusItems, $gate, $overall, $hasCertificate */
/** @var string $startUrl */
/** @var bool $hasStarted */
$summaryParts = [];
if (!empty($counts['video'])) { $summaryParts[] = (int)$counts['video'] . ' วิดีโอ'; }
if (!empty($counts['pdf']))   { $summaryParts[] = (int)$counts['pdf'] . ' เอกสารประกอบ'; }
if (!empty($counts['text']))  { $summaryParts[] = (int)$counts['text'] . ' บทเรียนข้อความ'; }
if (!empty($counts['quiz']))  { $summaryParts[] = (int)$counts['quiz'] . ' แบบทดสอบ'; }
$summaryLine = implode(', ', $summaryParts);
$detailText = trim((string)($batch['description'] ?? '')) !== ''
    ? (string)$batch['description']
    : (string)($batch['course_description'] ?? '');

$typeMeta = [
    'quiz'  => ['label' => 'แบบทดสอบ',     'bg' => '#eff6ff', 'fg' => '#1d4ed8', 'border' => '#bfdbfe'],
    'video' => ['label' => 'วิดีโอ',        'bg' => '#ecfdf5', 'fg' => '#047857', 'border' => '#a7f3d0'],
    'pdf'   => ['label' => 'เอกสารประกอบ', 'bg' => '#fef3c7', 'fg' => '#b45309', 'border' => '#fde68a'],
    'text'  => ['label' => 'เนื้อหา',       'bg' => '#f3f4f6', 'fg' => '#374151', 'border' => '#e5e7eb'],
];
$canPlay = (bool)($gate['can_play'] ?? false);

$certRelPath = ltrim(str_replace(['\\', '/'], DIRECTORY_SEPARATOR, (string)($batch['cert_template'] ?? '')), '\\/');
$certFullPath = ($certRelPath !== '' && defined('BASE_PATH'))
    ? BASE_PATH . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $certRelPath
    : '';
$showCertificateBanner = !empty($hasCertificate) && ($certRelPath !== '' && $certFullPath !== '' && is_file($certFullPath));
?>
<style>
.ov-wrap{max-width:1160px;margin:0 auto;padding:20px 24px 48px}
.ov-notice{display:flex;align-items:center;justify-content:space-between;background:#eef5ff;border:1px solid #bfdbfe;color:#1e3a8a;padding:12px 16px;border-radius:10px;margin-bottom:16px;font-size:14px}
.ov-notice-close{background:none;border:0;color:#1e3a8a;font-size:18px;cursor:pointer;line-height:1;padding:0 4px}
.ov-hero{background:#072452;color:#fff;border-radius:12px;padding:32px 36px;margin-bottom:28px}
.ov-hero-top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.ov-batch-pill{display:inline-flex;align-items:center;gap:6px;background:rgba(255,255,255,.12);color:#e2e8f0;padding:4px 12px;border-radius:999px;font-size:13px}
.ov-back-link{color:#cbd5e1;text-decoration:none;font-size:13px}
.ov-back-link:hover{color:#fff;text-decoration:underline}
.ov-hero h1{margin:0 0 10px;font-size:28px;line-height:1.3;color:#fff}
.ov-hero-sub{margin:0 0 14px;color:#cbd5e1;font-size:15px;line-height:1.6}
.ov-meta{display:flex;flex-wrap:wrap;gap:14px;font-size:14px;color:#e2e8f0;margin-bottom:22px}
.ov-action-row{display:flex;align-items:center;gap:20px;flex-wrap:wrap}
.ov-start-btn{display:inline-flex;align-items:center;gap:8px;background:#1677ff;color:#fff;text-decoration:none;padding:11px 24px;border-radius:8px;font-weight:600;font-size:15px;border:0;cursor:pointer}
.ov-start-btn:hover{background:#0958d9}
.ov-progress-box{flex:1;min-width:220px;display:flex;align-items:center;gap:12px}
.ov-progress-track{flex:1;height:6px;background:rgba(255,255,255,.22);border-radius:999px;overflow:hidden}
.ov-progress-fill{height:100%;background:#38bdf8;border-radius:999px}
.ov-progress-pct{font-size:14px;font-weight:600;color:#fff;min-width:38px;text-align:right}
.ov-section{margin-bottom:28px}
.ov-section h2{margin:0 0 12px;font-size:20px;color:#111827}
.ov-detail-text{margin:0;color:#374151;font-size:15px;line-height:1.7;white-space:pre-line}
.ov-list{display:flex;flex-direction:column;gap:10px}
.ov-item{display:flex;align-items:center;gap:16px;background:#fff;border:1px solid #e5e7eb;border-radius:10px;padding:14px 18px;text-decoration:none;color:inherit;transition:border-color .15s,box-shadow .15s}
a.ov-item:hover{border-color:#93c5fd;box-shadow:0 2px 8px rgba(0,0,0,.04)}
.ov-item.is-locked{background:#f9fafb;color:#9ca3af;cursor:not-allowed;pointer-events:none;user-select:none;opacity:.85}
.ov-item.is-locked .ov-item-title{color:#9ca3af}
.ov-item-num{width:28px;text-align:center;color:#9ca3af;font-weight:600;font-size:15px;flex-shrink:0}
.ov-item-body{flex:1;min-width:0}
.ov-item-badges{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:6px;font-size:12px}
.ov-type-badge{padding:2px 10px;border-radius:6px;font-weight:600;border:1px solid}
.ov-item-title{font-size:15px;font-weight:600;color:#111827}
.ov-item-check{color:#16a34a;font-weight:700;font-size:16px}
.ov-lock-tag{color:#9ca3af;font-size:13px}
</style>

<div class="ov-wrap">
  <?php if ($showCertificateBanner): ?>
    <div class="ov-notice" id="certNotice">
      <span>ⓘ เมื่อเรียนจบทุกบทเรียนในคอร์สนี้ คุณจะได้รับ Certificate</span>
      <button type="button" class="ov-notice-close" onclick="document.getElementById('certNotice').style.display='none'" aria-label="ปิด">&times;</button>
    </div>
  <?php endif; ?>

  <section class="ov-hero">
    <div class="ov-hero-top">
      <span class="ov-batch-pill"><?= e($batch['batch_no'] ?? '') ?><?= !empty($batch['date_text']) ? ' • ' . e($batch['date_text']) : '' ?></span>
      <a href="<?= e(url('my-courses?role=learner')) ?>" class="ov-back-link">← กลับหน้าหลักสูตรของฉัน</a>
    </div>
    <h1><?= e($batch['course_title'] ?? '') ?></h1>
    <?php if (!empty($batch['duration_text']) || !empty($batch['location_text'])): ?>
      <p class="ov-hero-sub">
        <?= e($batch['duration_text'] ?? '') ?>
        <?= (!empty($batch['duration_text']) && !empty($batch['location_text'])) ? ' • ' : '' ?>
        <?= e($batch['location_text'] ?? '') ?>
      </p>
    <?php endif; ?>
    <div class="ov-meta">
      <span><?= (int)($counts['total'] ?? 0) ?> รายการ</span>
      <?php if ($summaryLine !== ''): ?>
        <span>• <?= e($summaryLine) ?></span>
      <?php endif; ?>
    </div>

    <div class="ov-action-row">
      <?php if (!$canPlay): ?>
        <a href="<?= e($startUrl) ?>" class="ov-start-btn"><?= $gate['reason'] === 'expired' ? 'หมดอายุการเข้าถึง' : 'รอการอนุมัติ' ?></a>
      <?php else: ?>
        <a href="<?= e($startUrl) ?>" class="ov-start-btn"><?= $hasStarted ? 'เรียนต่อ' : 'เริ่มเรียน' ?></a>
      <?php endif; ?>
      <div class="ov-progress-box">
        <div class="ov-progress-track"><div class="ov-progress-fill" style="width:<?= (int)$overall ?>%"></div></div>
        <span class="ov-progress-pct"><?= (int)$overall ?>%</span>
      </div>
    </div>
  </section>

  <?php if ($detailText !== ''): ?>
    <section class="ov-section">
      <h2>รายละเอียดคอร์สเรียน</h2>
      <p class="ov-detail-text"><?= e($detailText) ?></p>
    </section>
  <?php endif; ?>

  <section class="ov-section">
    <h2>เนื้อหาคอร์สเรียน (<?= count($syllabusItems) ?> รายการ)</h2>
    <div class="ov-list">
      <?php foreach ($syllabusItems as $it): ?>
        <?php
        $tm = $typeMeta[$it['type']] ?? ['label' => 'บทเรียน', 'bg' => '#f3f4f6', 'fg' => '#374151', 'border' => '#e5e7eb'];
        $isCompleted = !empty($it['is_completed']);
        $canClickItem = $canPlay && $isCompleted;
        ?>
        <?php if ($canClickItem): ?>
          <a href="<?= e($it['url']) ?>" class="ov-item">
            <span class="ov-item-num"><?= (int)$it['no'] ?></span>
            <div class="ov-item-body">
              <div class="ov-item-badges">
                <span class="ov-type-badge" style="background:<?= $tm['bg'] ?>;color:<?= $tm['fg'] ?>;border-color:<?= $tm['border'] ?>"><?= e($tm['label']) ?></span>
                <?php if ($it['type'] === 'quiz' && $it['questions_ct'] > 0): ?>
                  <span style="color:#6b7280"><?= (int)$it['questions_ct'] ?> ข้อ</span>
                <?php elseif ($it['duration_sec'] > 0): ?>
                  <span style="color:#6b7280"><?= max(1, (int)ceil($it['duration_sec'] / 60)) ?> นาที</span>
                <?php endif; ?>
                <?php if (!empty($it['topic_title'])): ?>
                  <span style="color:#9ca3af">• <?= e($it['topic_title']) ?></span>
                <?php endif; ?>
              </div>
              <div class="ov-item-title"><?= e($it['title']) ?></div>
            </div>
            <span class="ov-item-check">✓</span>
          </a>
        <?php else: ?>
          <div class="ov-item is-locked" aria-disabled="true" tabindex="-1">
            <span class="ov-item-num"><?= (int)$it['no'] ?></span>
            <div class="ov-item-body">
              <div class="ov-item-badges">
                <span class="ov-type-badge" style="background:<?= $tm['bg'] ?>;color:<?= $tm['fg'] ?>;border-color:<?= $tm['border'] ?>"><?= e($tm['label']) ?></span>
                <?php if ($it['type'] === 'quiz' && $it['questions_ct'] > 0): ?>
                  <span style="color:#6b7280"><?= (int)$it['questions_ct'] ?> ข้อ</span>
                <?php elseif ($it['duration_sec'] > 0): ?>
                  <span style="color:#6b7280"><?= max(1, (int)ceil($it['duration_sec'] / 60)) ?> นาที</span>
                <?php endif; ?>
                <?php if (!empty($it['topic_title'])): ?>
                  <span style="color:#9ca3af">• <?= e($it['topic_title']) ?></span>
                <?php endif; ?>
              </div>
              <div class="ov-item-title"><?= e($it['title']) ?></div>
            </div>
            <span class="ov-lock-tag">🔒</span>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
</div>
<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : my-courses.php
 * Module       : Auth View (My Courses)
 * Description  : หน้า "หลักสูตรของฉัน" การ์ดแบบรูปโบรชัวร์แนวนอนฝั่งซ้าย ข้อมูลฝั่งขวา
 * ============================================================================
 */

declare(strict_types=1);

$courses            = is_array($courses ?? null) ? $courses : [];
$learnerCourses     = is_array($learnerCourses ?? null) ? $learnerCourses : $courses;
$coordinatorCourses = is_array($coordinatorCourses ?? null) ? $coordinatorCourses : [];
$learningItems      = is_array($learningItems ?? $items ?? null) ? ($learningItems ?? $items) : [];
$activeRoleTab      = (string)($activeRoleTab ?? 'learner');
$isCoordTab         = ($activeRoleTab === 'coordinator');
$searchQuery        = trim((string)($searchQuery ?? ($_GET['q'] ?? '')));
$pagination         = is_array($pagination ?? null) ? $pagination : [];
$currentPage        = max(1, (int)($pagination['current_page'] ?? ($_GET['page'] ?? 1)));
$totalPages         = max(1, (int)($pagination['total_pages'] ?? 1));
$totalItems         = max(0, (int)($pagination['total_items'] ?? ($isCoordTab ? count($coordinatorCourses) : count($learningItems))));
$perPage            = max(1, (int)($pagination['per_page'] ?? ($isCoordTab ? 25 : 10)));

$buildPageUrl = static function (int $targetPage) use ($activeRoleTab, $searchQuery): string {
    $params = ['role' => $activeRoleTab];
    if ($activeRoleTab === 'coordinator' && $searchQuery !== '') {
        $params['q'] = $searchQuery;
    }
    if ($targetPage > 1) {
        $params['page'] = $targetPage;
    }
    return url('my-courses?' . http_build_query($params));
};

$highlightSearch = static function (string $text) use ($searchQuery): string {
    $escapedText = e($text);
    if ($searchQuery === '' || $text === '') {
        return $escapedText;
    }

    $quoted = preg_quote($searchQuery, '/');
    if ($quoted === '') {
        return $escapedText;
    }

    $highlighted = preg_replace_callback(
        '/' . $quoted . '/iu',
        static fn(array $m): string => '<mark class="mc-hl">' . e($m[0]) . '</mark>',
        $text
    );

    return is_string($highlighted) ? $highlighted : $escapedText;
};

$resolveHasCertTemplate = static function (array $it): bool {
    if (!empty($it['has_certificate_template']) || !empty($it['has_cert_template']) || !empty($it['hasCertTemplate'])) {
        return true;
    }
    $certRaw = trim((string)($it['cert_template'] ?? ''));
    if ($certRaw === '') {
        return false;
    }
    $certRel = ltrim(str_replace(['..', '\\'], ['', '/'], $certRaw), '/');
    foreach (['public/uploads/', 'public/', 'storage/uploads/', 'uploads/'] as $pfx) {
        if (str_starts_with($certRel, $pfx)) {
            $certRel = substr($certRel, strlen($pfx));
            break;
        }
    }
    $certRel = ltrim($certRel, '/');
    if ($certRel === '') {
        return false;
    }
    $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 4);
    return is_file($baseDir . '/public/uploads/' . $certRel);
};
?>

<style>
.mc-wrap{max-width:1200px;margin:30px auto;padding:0 15px}
.mc-grid{display:flex;flex-wrap:wrap;gap:20px}
.mc-sidebar{flex:1;min-width:250px;max-width:280px}
.mc-nav-box{background:#fff;border:1px solid #dee2e6;border-radius:6px;overflow:hidden;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075)}
.mc-nav-link{display:block;padding:12px 20px;color:#212529;text-decoration:none;border-top:1px solid #dee2e6}
.mc-nav-link:first-child{border-top:none}
.mc-nav-link.active{background:#0d6efd;color:#fff;font-weight:500}
.mc-nav-link.danger{color:#dc3545}
.mc-main{flex:3;min-width:300px}
.mc-card-panel{background:#fff;border:1px solid #dee2e6;border-radius:6px;padding:25px;box-shadow:0 0.125rem 0.25rem rgba(0,0,0,0.075)}

/* แท็บทรงคางหมู/มุมเฉียง 2 ส่วน แยกสถานะชัดเจน */
.mc-trapezoid-tabs{display:flex;align-items:flex-end;gap:6px;border-bottom:2px solid #0d6efd;margin-bottom:22px;padding-left:4px;flex-wrap:wrap}
.mc-trap-tab{position:relative;display:inline-flex;align-items:center;gap:8px;padding:10px 28px;margin-bottom:-2px;text-decoration:none;font-size:0.92rem;font-weight:600;color:#495057;background:#eef2f6;clip-path:polygon(12px 0%, calc(100% - 12px) 0%, 100% 100%, 0% 100%);transition:background .15s,color .15s}
.mc-trap-tab:hover{background:#dbe4ee;color:#0d6efd}
.mc-trap-tab.active{background:#0d6efd;color:#fff;z-index:2}
.mc-trap-count{display:inline-block;padding:1px 7px;border-radius:999px;font-size:0.78rem;font-weight:700;background:rgba(13,110,253,0.12);color:#0d6efd}
.mc-trap-tab.active .mc-trap-count{background:rgba(255,255,255,0.22);color:#fff}

.mc-learn-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(460px,1fr));gap:16px;margin-bottom:12px}
.mc-course-card{background:#fff;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.05);display:flex;align-items:stretch}
.mc-brochure-box{position:relative;flex:0 0 215px;width:215px;min-width:215px;max-width:215px;height:155px;min-height:155px;max-height:155px;align-self:center;margin-left:10px;border-radius:8px;background:#fff;border:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;overflow:hidden}
.mc-brochure-img{width:100%;height:100%;object-fit:contain;display:block;background:#fff}
.mc-brochure-empty{width:100%;height:100%;background:#e5e8ee;color:#64748b;font-size:14px;font-weight:600;display:flex;align-items:center;justify-content:center;text-align:center;padding:10px}
.mc-batch-badge{position:absolute;top:8px;right:8px;background:rgba(31,41,55,0.88);color:#fff;font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:5px;line-height:1.25;z-index:2}
.mc-card-body{flex:1;padding:14px 16px;display:flex;flex-direction:column;justify-content:space-between;min-width:0}
.mc-course-title{margin:0 0 8px;font-size:15px;color:#111827;line-height:1.4}
.mc-course-title-link{color:#111827;text-decoration:none;transition:color .15s}
.mc-course-title-link:hover{color:#0a7f3f;text-decoration:none}
.mc-schedule-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:6px 12px;padding-bottom:8px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;font-size:12.5px}
.mc-date-item{display:inline-flex;align-items:center;gap:5px;color:#2563eb;font-weight:600}
.mc-time-item{display:inline-flex;align-items:center;gap:5px;color:#059669;font-weight:600}
.mc-progress-track{height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden;margin-bottom:7px}
.mc-progress-fill{height:100%;background:#0a7f3f}
.mc-section-header{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:14px}
.mc-section-title{font-size:15px;font-weight:700;color:#212529;margin:0}
.mc-search-form{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.mc-search-input{padding:7px 12px;border:1px solid #ced4da;border-radius:6px;font-size:0.875rem;min-width:350px;color:#212529}
.mc-search-input:focus{outline:none;border-color:#0d6efd;box-shadow:0 0 0 0.15rem rgba(13,110,253,0.15)}
.mc-btn-search{padding:7px 14px;border:none;border-radius:6px;background:#0d6efd;color:#fff;font-size:0.875rem;font-weight:600;cursor:pointer}
.mc-btn-search:hover{background:#0b5ed7}
.mc-btn-reset{padding:7px 12px;border:1px solid #ced4da;border-radius:6px;background:#fff;color:#495057;text-decoration:none;font-size:0.85rem;font-weight:500}
.mc-btn-reset:hover{background:#f8f9fa}
.mc-coord-table{width:100%;table-layout:fixed;border-collapse:collapse;font-size:0.875rem}
.mc-coord-table th,.mc-coord-table td{padding:9px 8px;border-bottom:1px solid #dee2e6;vertical-align:middle;word-break:break-word}
.mc-coord-table thead th{background:#f8f9fa;border-top:1px solid #dee2e6;border-bottom:2px solid #dee2e6;font-weight:700;color:#212529;font-size:0.82rem}
.mc-col-order{width:10%}
.mc-col-course{width:45%}
.mc-col-attendee{width:16%}
.mc-col-pin{width:10%}
.mc-col-status{width:10%}
.mc-col-doc{width:9%}
.mc-ta-left{text-align:left !important}
.mc-ta-center{text-align:center !important}

.mc-batch-schedule{display:flex;flex-wrap:wrap;align-items:center;gap:3px 10px;font-size:0.8rem;margin-top:4px}
.mc-doc-icon-btn{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:6px;background:#eef5ff;color:#0d6efd;border:1px solid #bfdbfe;text-decoration:none;transition:background .15s,color .15s,border-color .15s}
.mc-doc-icon-btn:hover{background:#0d6efd;color:#fff;border-color:#0d6efd}
.mc-doc-icon-empty{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:6px;background:#f8f9fa;color:#adb5bd;border:1px solid #e9ecef;cursor:default}

.mc-hl{background:#fef08a;color:#111827;padding:0 2px;border-radius:2px;font-weight:inherit}
.mc-pagination-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-top:18px;padding-top:14px;border-top:1px solid #e9ecef;font-size:0.85rem;color:#6c757d}
.mc-page-links{display:flex;flex-wrap:wrap;align-items:center;gap:6px}
.mc-page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border:1px solid #dee2e6;border-radius:6px;background:#fff;color:#212529;text-decoration:none;font-weight:500}
.mc-page-btn:hover{background:#f1f5f9;border-color:#cbd5e1}
.mc-page-btn.active{background:#0d6efd;border-color:#0d6efd;color:#fff;font-weight:600}

@media (max-width:768px){
    .mc-coord-table{table-layout:auto;min-width:760px}
}
@media (max-width:576px){
    .mc-learn-grid{grid-template-columns:1fr}
    .mc-course-card{flex-direction:column}
    .mc-brochure-box{flex:0 0 auto;width:calc(100% - 20px);min-width:0;max-width:none;height:190px;min-height:190px;max-height:190px;margin:10px 10px 0}
    .mc-search-input{min-width:100%}
}
</style>

<div class="mc-wrap">
    <div class="mc-grid">

        <!-- เมนูด้านซ้าย (Sidebar) -->
        <div class="mc-sidebar">
            <div class="mc-nav-box">
                <a href="<?= e(url('dashboard')) ?>" class="mc-nav-link">ภาพรวมระบบ (Overview)</a>
                <a href="<?= e(url('my-orders')) ?>" class="mc-nav-link">คำสั่งซื้อของฉัน</a>
                <a href="<?= e(url('my-courses')) ?>" class="mc-nav-link active">หลักสูตรของฉัน</a>
                <a href="<?= e(url('profile')) ?>" class="mc-nav-link">แก้ไขข้อมูลส่วนตัว</a>
                <a href="<?= e(url('auth/logout')) ?>" class="mc-nav-link danger">ออกจากระบบ</a>
            </div>
        </div>

        <!-- พื้นที่แสดงข้อมูลฝั่งขวา -->
        <div class="mc-main">
            <div class="mc-card-panel">
                <h3 style="margin:0 0 16px;font-weight:700;color:#212529;">หลักสูตรของฉัน</h3>

                <!-- แท็บสลับมุมมอง 2 ส่วน -->
                <div class="mc-trapezoid-tabs" role="tablist">
                    <a href="<?= e(url('my-courses?role=learner')) ?>" role="tab" aria-selected="<?= !$isCoordTab ? 'true' : 'false' ?>" class="mc-trap-tab <?= !$isCoordTab ? 'active' : '' ?>">
                        <span>คอร์สของฉัน</span>
                        <span class="mc-trap-count"><?= count($learnerCourses) ?></span>
                    </a>
                    <a href="<?= e(url('my-courses?role=coordinator')) ?>" role="tab" aria-selected="<?= $isCoordTab ? 'true' : 'false' ?>" class="mc-trap-tab <?= $isCoordTab ? 'active' : '' ?>">
                        <span>หลักสูตรที่สมัครให้ผู้เข้าร่วมอบรม</span>
                        <span class="mc-trap-count"><?= count($coordinatorCourses) ?></span>
                    </a>
                </div>

                <?php if (!$isCoordTab): ?>
                    <div class="mc-section-header">
                        <h4 class="mc-section-title">คอร์สของฉัน</h4>
                        <span style="font-size:0.82rem;color:#6c757d;">แสดงหน้าละ 10 รุ่น</span>
                    </div>
                    <?php if (empty($learningItems)): ?>
                        <div style="text-align:center;padding:36px 16px;color:#6c757d;border-top:1px solid #dee2e6;">
                            ไม่มีหลักสูตรที่ต้องเข้าอบรม
                        </div>
                    <?php else: ?>
                        <div class="mc-learn-grid">
                            <?php foreach ($learningItems as $it): ?>
                                <?php
                                $batchId     = (int)($it['batch_id'] ?? 0);
                                $overviewUrl = url('learn/' . $batchId) . '?overview=1';
                                $canEnter    = !empty($it['can_enter']);
                                $statusKey   = (string) ($it['status_key'] ?? 'ready');
                                $statusLabel = (string) ($it['status_label'] ?? 'พร้อมเข้าเรียน');
                                $btnLabel    = (string) ($it['btn_label'] ?? 'เข้าเรียน');
                                $btnUrl      = (string) ($it['btn_url'] ?? url('learn/' . $batchId));
                                $pct         = (int) ($it['overall_percent'] ?? 0);
                                $lessonCount = (int) ($it['lesson_count'] ?? 0);
                                $brochureUrl = trim((string) ($it['brochure_url'] ?? ''));
                                $batchNo     = trim((string) ($it['batch_no'] ?? ''));
                                $dateText    = trim((string) ($it['date_text'] ?? ''));
                                $timeText    = trim((string) ($it['time_text'] ?? ''));

                                $isFinishedCourse = in_array($statusKey, ['completed', 'waiting_evaluation'], true) || ($lessonCount > 0 && $pct >= 100);
                                if ($canEnter && $isFinishedCourse) {
                                    $hasCertTemplate = $resolveHasCertTemplate($it);
                                    $certUrl         = trim((string)($it['certificate_url'] ?? ''));
                                    if ($certUrl === '') {
                                        $certUrl = url('certificate/' . $batchId);
                                    }
                                    $evalId = (int)($it['evaluation_id'] ?? ($it['eval_id'] ?? ($it['batch_evaluation_id'] ?? 0)));
                                    if ($evalId <= 0 && preg_match('#/learn/evaluation/(\d+)#', (string)($it['btn_url'] ?? ''), $mEval)) {
                                        $evalId = (int)$mEval[1];
                                    }
                                    $evalUrl = trim((string)($it['evaluation_url'] ?? ''));
                                    if ($evalUrl === '' && $evalId > 0) {
                                        $evalUrl = url('learn/evaluation/' . $evalId) . '?batch_id=' . $batchId;
                                    }
                                    $evalDone = isset($it['evaluation_done'])
                                        ? !empty($it['evaluation_done'])
                                        : ($statusKey !== 'waiting_evaluation');
                                    $hasActiveEval = ($evalId > 0 || $evalUrl !== '');

                                    if ($hasActiveEval && !$evalDone) {
                                        if ($evalUrl !== '') {
                                            $btnUrl = $evalUrl;
                                        }
                                        $btnLabel = 'พิมพ์ใบเซอร์';
                                    } elseif ($hasCertTemplate) {
                                        $btnUrl   = $certUrl;
                                        $btnLabel = 'พิมพ์ใบเซอร์';
                                    } elseif ($evalUrl !== '') {
                                        $btnUrl   = $evalUrl;
                                        $btnLabel = 'พิมพ์ใบเซอร์';
                                    }
                                }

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
                                <div class="mc-course-card">
                                    <div class="mc-brochure-box">
                                        <?php if ($batchNo !== ''): ?>
                                            <span class="mc-batch-badge"><?= e($batchNo) ?></span>
                                        <?php endif; ?>
                                        <?php if ($brochureUrl !== ''): ?>
                                            <img src="<?= e($brochureUrl) ?>"
                                                 alt="โบรชัวร์"
                                                 class="mc-brochure-img"
                                                 loading="lazy"
                                                 onerror="this.style.display='none';if(this.nextElementSibling){this.nextElementSibling.style.display='flex';}">
                                            <div class="mc-brochure-empty" style="display:none;">No picture</div>
                                        <?php else: ?>
                                            <div class="mc-brochure-empty">No picture</div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="mc-card-body">
                                        <div>
                                            <h4 class="mc-course-title">
                                                <a href="<?= e($overviewUrl) ?>" class="mc-course-title-link"><?= e($it['course_title']) ?></a>
                                            </h4>
                                            <?php if ($dateText !== '' || $timeText !== ''): ?>
                                                <div class="mc-schedule-row">
                                                    <?php if ($dateText !== ''): ?>
                                                        <span class="mc-date-item">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                                                <line x1="3" y1="10" x2="21" y2="10"></line>
                                                            </svg>
                                                            <span><?= e($dateText) ?></span>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php if ($timeText !== ''): ?>
                                                        <span class="mc-time-item">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <circle cx="12" cy="12" r="10"></circle>
                                                                <polyline points="12 6 12 12 16 14"></polyline>
                                                            </svg>
                                                            <span><?= e($timeText) ?></span>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div>
                                            <div class="mc-progress-track">
                                                <div class="mc-progress-fill" style="width:<?= $pct ?>%"></div>
                                            </div>
                                            <div style="display:flex;justify-content:space-between;gap:8px;font-size:12.5px;color:#6b7280;margin-bottom:10px;">
                                                <span><?= $pct ?>% · <?= $lessonCount ?> รายการ</span>
                                                <span style="color:<?= e($badgeColor) ?>;font-weight:600;"><?= e($badgeText) ?></span>
                                            </div>
                                            <?php if ($canEnter): ?>
                                                <a href="<?= e($btnUrl) ?>"
                                                   style="display:block;text-align:center;padding:8px;background:#0a7f3f;color:#fff;border-radius:6px;text-decoration:none;font-weight:600;font-size:14px;">
                                                    <?= e($btnLabel) ?>
                                                </a>
                                            <?php else: ?>
                                                <span aria-disabled="true"
                                                      style="display:block;text-align:center;padding:8px;background:#d1d5db;color:#fff;border-radius:6px;font-weight:600;font-size:14px;cursor:not-allowed;pointer-events:none;user-select:none;">
                                                    <?= e($btnLabel) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="mc-section-header">
                        <h4 class="mc-section-title">หลักสูตรที่สมัครให้ผู้เข้าร่วมอบรม</h4>
                        <form method="get" action="<?= e(url('my-courses')) ?>" class="mc-search-form">
                            <input type="hidden" name="role" value="coordinator">
                            <input type="text"
                                   name="q"
                                   value="<?= e($searchQuery) ?>"
                                   placeholder="ค้นหาชื่อผู้เข้าอบรม ชื่อหลักสูตร หรือวันที่..."
                                   class="mc-search-input"
                                   aria-label="ค้นหาชื่อผู้เข้าอบรม ชื่อหลักสูตร หรือวันที่">
                            <button type="submit" class="mc-btn-search">ค้นหา</button>
                            <?php if ($searchQuery !== ''): ?>
                                <a href="<?= e(url('my-courses?role=coordinator')) ?>" class="mc-btn-reset">ล้างคำค้น</a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <?php if (empty($courses)): ?>
                        <div style="text-align:center;padding:36px 16px;color:#6c757d;border-top:1px solid #dee2e6;">
                            <?= $searchQuery !== '' ? 'ไม่พบรายการที่ตรงกับคำค้นหา "' . e($searchQuery) . '"' : 'ไม่มีหลักสูตรที่ได้รับอนุมัติให้ผู้สมัครเข้าอบรม' ?>
                        </div>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table class="mc-coord-table">
                                <thead>
                                    <tr>
                                        <th class="mc-col-order mc-ta-left">คำสั่งซื้อ</th>
                                        <th class="mc-col-course mc-ta-left">หลักสูตร / รุ่น วันที่</th>
                                        <th class="mc-col-attendee mc-ta-left">ผู้เข้าอบรม</th>
                                        <th class="mc-col-pin mc-ta-center">รหัส PIN</th>
                                        <th class="mc-col-status mc-ta-center">สถานะ</th>
                                        <th class="mc-col-doc mc-ta-center">เอกสาร</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($courses as $c): ?>
                                        <?php
                                        $pStatus = (string)($c['participation_status'] ?? 'pending');
                                        $pText = match ($pStatus) {
                                            'joined'     => 'เข้าร่วม',
                                            'not_joined' => 'ไม่เข้าร่วม',
                                            default      => 'รอเข้าร่วม',
                                        };
                                        $courseTitle = trim((string)($c['course_title'] ?? ''));
                                        $courseDisplay = $courseTitle !== ''
                                            ? $courseTitle
                                            : ('Course #' . (int)($c['course_id'] ?? 0));
                                        $batchCode = trim((string)($c['batch_code'] ?? ''));
                                        $batchDisplay = $batchCode !== ''
                                            ? $batchCode
                                            : (!empty($c['batch_id']) ? ('Batch #' . (int)$c['batch_id']) : '');

                                        $trainDate = trim((string)($c['batch_date_text'] ?? ''));
                                        $trainTime = trim((string)($c['batch_time_text'] ?? ''));

                                        $attFullName = trim((string)($c['participant_first_name'] ?? '') . ' ' . (string)($c['participant_last_name'] ?? ''));

                                        $docRaw = trim((string)($c['batch_document_file'] ?? ''));
                                        $docClean = ltrim(str_replace(['..', '\\'], ['', '/'], $docRaw), '/');
                                        $docUrl = '';
                                        if ($docClean !== '') {
                                            if (preg_match('#^https?://#i', $docClean)) {
                                                $docUrl = $docClean;
                                            } elseif (str_starts_with($docClean, 'public/') || str_starts_with($docClean, 'storage/')) {
                                                $docUrl = url($docClean);
                                            } else {
                                                $docUrl = url('public/uploads/' . $docClean);
                                            }
                                        }
                                        $docTitle = trim((string)($c['batch_document_title'] ?? ''));
                                        $docDownloadName = $docTitle !== '' ? $docTitle : ($docClean !== '' ? basename($docClean) : 'document');
                                        ?>
                                        <tr>
                                            <td class="mc-ta-left" style="font-weight:700;"><?= $highlightSearch((string)($c['order_no'] ?? '')) ?></td>
                                            <td class="mc-ta-left">
                                                <div style="font-weight:600;color:#212529;"><?= $highlightSearch($courseDisplay) ?></div>
                                                <div class="mc-batch-schedule">
                                                    <?php if ($batchDisplay !== ''): ?>
                                                        <span style="color:#6c757d;font-weight:500;"><?= $highlightSearch($batchDisplay) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($trainDate !== ''): ?>
                                                        <span style="color:#2563eb;font-weight:600;"><?= $highlightSearch($trainDate) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ($trainTime !== ''): ?>
                                                        <span style="color:#059669;font-weight:600;"><?= e($trainTime) ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="mc-ta-left" style="font-weight:500;color:#212529;"><?= $attFullName !== '' ? $highlightSearch($attFullName) : '-' ?></td>
                                            <td class="mc-ta-center" style="font-family:monospace;"><?= e((string)($c['participant_pin_code'] ?? '-')) ?></td>
                                            <td class="mc-ta-center" style="font-weight:600;"><?= e($pText) ?></td>
                                            <td class="mc-ta-center">
                                                <?php if ($docUrl !== ''): ?>
                                                    <a href="<?= e($docUrl) ?>"
                                                       download="<?= e($docDownloadName) ?>"
                                                       title="ดาวน์โหลดเอกสาร: <?= e($docDownloadName) ?>"
                                                       aria-label="ดาวน์โหลดเอกสาร <?= e($docDownloadName) ?>"
                                                       class="mc-doc-icon-btn">
                                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                            <polyline points="7 10 12 15 17 10"></polyline>
                                                            <line x1="12" y1="15" x2="12" y2="3"></line>
                                                        </svg>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="mc-doc-icon-empty" title="ไม่มีไฟล์เอกสารแนบ" aria-label="ไม่มีไฟล์เอกสารแนบ">
                                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                            <polyline points="14 2 14 8 20 8"></polyline>
                                                        </svg>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($totalItems > 0): ?>
                    <div class="mc-pagination-bar">
                        <div>
                            แสดงหน้า <?= $currentPage ?> จาก <?= $totalPages ?> (ทั้งหมด <?= $totalItems ?> รายการ · หน้าละ <?= $perPage ?> รุ่น)
                        </div>
                        <?php if ($totalPages > 1): ?>
                            <div class="mc-page-links">
                                <?php if ($currentPage > 1): ?>
                                    <a href="<?= e($buildPageUrl($currentPage - 1)) ?>" class="mc-page-btn">&laquo; ก่อนหน้า</a>
                                <?php endif; ?>
                                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                    <a href="<?= e($buildPageUrl($p)) ?>" class="mc-page-btn <?= ($p === $currentPage) ? 'active' : '' ?>"><?= $p ?></a>
                                <?php endfor; ?>
                                <?php if ($currentPage < $totalPages): ?>
                                    <a href="<?= e($buildPageUrl($currentPage + 1)) ?>" class="mc-page-btn">ถัดไป &raquo;</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : my-courses.php
 * Module       : Auth View (My Courses)
 * Description  : หน้า "หลักสูตรของฉัน" การ์ดแบบรูปโบรชัวร์สี่เหลี่ยมจัตุรัสฝั่งซ้าย ข้อมูลฝั่งขวา
 * ============================================================================
 */

declare(strict_types=1);

$courses            = is_array($courses ?? null) ? $courses : [];
$learnerCourses     = is_array($learnerCourses ?? null) ? $learnerCourses : $courses;
$coordinatorCourses = is_array($coordinatorCourses ?? null) ? $coordinatorCourses : [];
$learningItems      = is_array($learningItems ?? $items ?? null) ? ($learningItems ?? $items) : [];
$activeRoleTab      = (string)($activeRoleTab ?? 'learner');
$isCoordTab         = ($activeRoleTab === 'coordinator');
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
.mc-brochure-box{position:relative;flex:0 0 auto;aspect-ratio:1 / 1;height:100%;min-height:175px;max-height:215px;background:#fff;border-right:1px solid #e5e7eb;display:flex;align-items:center;justify-content:center;overflow:hidden}
.mc-brochure-img{width:100%;height:100%;object-fit:contain;display:block;background:#fff}
.mc-brochure-empty{width:100%;height:100%;background:#e5e8ee;color:#64748b;font-size:14px;font-weight:600;display:flex;align-items:center;justify-content:center;text-align:center;padding:10px}
.mc-batch-badge{position:absolute;top:8px;right:8px;background:rgba(31,41,55,0.88);color:#fff;font-size:11.5px;font-weight:600;padding:3px 9px;border-radius:5px;line-height:1.25;z-index:2}
.mc-card-body{flex:1;padding:14px 16px;display:flex;flex-direction:column;justify-content:space-between;min-width:0}
.mc-schedule-row{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:6px 12px;padding-bottom:8px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;font-size:12.5px}
.mc-date-item{display:inline-flex;align-items:center;gap:5px;color:#2563eb;font-weight:600}
.mc-time-item{display:inline-flex;align-items:center;gap:5px;color:#059669;font-weight:600}
.mc-progress-track{height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden;margin-bottom:7px}
.mc-progress-fill{height:100%;background:#0a7f3f}
.mc-section-title{font-size:15px;font-weight:700;color:#212529;margin:0 0 12px}

@media (max-width:576px){
    .mc-learn-grid{grid-template-columns:1fr}
    .mc-course-card{flex-direction:column}
    .mc-brochure-box{width:100%;aspect-ratio:1 / 1;height:auto;max-height:none;min-height:220px;border-right:none;border-bottom:1px solid #e5e7eb}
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
                        <span>หลักสูตรที่เข้าอบรม</span>
                        <span class="mc-trap-count"><?= count($learnerCourses) ?></span>
                    </a>
                    <a href="<?= e(url('my-courses?role=coordinator')) ?>" role="tab" aria-selected="<?= $isCoordTab ? 'true' : 'false' ?>" class="mc-trap-tab <?= $isCoordTab ? 'active' : '' ?>">
                        <span>หลักสูตรที่สมัครให้ผู้อื่นเข้าอบรม</span>
                        <span class="mc-trap-count"><?= count($coordinatorCourses) ?></span>
                    </a>
                </div>

                <?php if (!$isCoordTab): ?>
                    <h4 class="mc-section-title">การเรียนรู้ของฉัน</h4>
                    <?php if (empty($learningItems)): ?>
                        <div style="text-align:center;padding:36px 16px;color:#6c757d;border-top:1px solid #dee2e6;">
                            ไม่มีหลักสูตรที่ต้องเข้าอบรม
                        </div>
                    <?php else: ?>
                        <div class="mc-learn-grid">
                            <?php foreach ($learningItems as $it): ?>
                                <?php
                                $canEnter    = !empty($it['can_enter']);
                                $statusKey   = (string) ($it['status_key'] ?? 'ready');
                                $statusLabel = (string) ($it['status_label'] ?? 'พร้อมเข้าเรียน');
                                $btnLabel    = (string) ($it['btn_label'] ?? 'เข้าเรียน');
                                $btnUrl      = (string) ($it['btn_url'] ?? url('learn/' . (int)$it['batch_id']));
                                $pct         = (int) ($it['overall_percent'] ?? 0);
                                $lessonCount = (int) ($it['lesson_count'] ?? 0);
                                $brochureUrl = trim((string) ($it['brochure_url'] ?? ''));
                                $batchNo     = trim((string) ($it['batch_no'] ?? ''));
                                $dateText    = trim((string) ($it['date_text'] ?? ''));
                                $timeText    = trim((string) ($it['time_text'] ?? ''));

                                $dateDisplay = $dateText !== ''
                                    ? (str_starts_with($dateText, 'อบรมวันที่') ? $dateText : 'อบรมวันที่ ' . $dateText)
                                    : '';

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
                                            <h4 style="margin:0 0 8px;font-size:15px;color:#111827;"><?= e($it['course_title']) ?></h4>
                                            <?php if ($dateDisplay !== '' || $timeText !== ''): ?>
                                                <div class="mc-schedule-row">
                                                    <?php if ($dateDisplay !== ''): ?>
                                                        <span class="mc-date-item">
                                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                                                <line x1="3" y1="10" x2="21" y2="10"></line>
                                                            </svg>
                                                            <span><?= e($dateDisplay) ?></span>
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
                    <h4 class="mc-section-title">รายการผู้เข้าอบรมที่สมัครไว้</h4>

                    <?php if (empty($courses)): ?>
                        <div style="text-align:center;padding:36px 16px;color:#6c757d;border-top:1px solid #dee2e6;">
                            ไม่มีหลักสูตรที่ได้รับอนุมัติให้ผู้สมัครเข้าอบรม
                        </div>
                    <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table style="width:100%;border-collapse:collapse;font-size:0.9rem;">
                                <thead>
                                    <tr style="background:#f8f9fa;border-top:1px solid #dee2e6;border-bottom:2px solid #dee2e6;text-align:left;">
                                        <th style="padding:10px 12px;">เลขที่คำสั่งซื้อ</th>
                                        <th style="padding:10px 12px;">หลักสูตร / รุ่น</th>
                                        <th style="padding:10px 12px;">ผู้เข้าอบรม</th>
                                        <th style="padding:10px 12px;text-align:center;">รหัส PIN</th>
                                        <th style="padding:10px 12px;text-align:center;">สถานะการเข้าร่วม</th>
                                        <th style="padding:10px 12px;text-align:center;">เอกสาร</th>
                                        <th style="padding:10px 12px;">วันที่อนุมัติ / รุ่น</th>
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
                                        $dateDisplay = trim((string)($c['batch_approved_at'] ?? $c['approved_at'] ?? $c['batch_date_text'] ?? $c['enrolled_at'] ?? ''));
                                        $attFullName = trim((string)($c['participant_first_name'] ?? '') . ' ' . (string)($c['participant_last_name'] ?? ''));

                                        $docRaw = trim((string)($c['batch_document_file'] ?? ''));
                                        $docClean = ltrim(str_replace(['..', '\\'], ['', '/'], $docRaw), '/');
                                        $docUrl = '';
                                        if ($docClean !== '') {
                                            $docUrl = preg_match('#^https?://#i', $docClean)
                                                ? $docClean
                                                : (str_starts_with($docClean, 'storage/') ? url($docClean) : url('storage/uploads/' . $docClean));
                                        }
                                        $docTitle = trim((string)($c['batch_document_title'] ?? ''));
                                        $docLabel = $docTitle !== '' ? $docTitle : 'ดาวน์โหลดเอกสาร';
                                        ?>
                                        <tr style="border-bottom:1px solid #dee2e6;">
                                            <td style="padding:10px 12px;font-weight:700;"><?= e((string)($c['order_no'] ?? '')) ?></td>
                                            <td style="padding:10px 12px;">
                                                <div style="font-weight:600;color:#212529;"><?= e($courseDisplay) ?></div>
                                                <?php if ($batchDisplay !== ''): ?>
                                                    <div style="font-size:0.8rem;color:#6c757d;margin-top:2px;"><?= e($batchDisplay) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:10px 12px;"><?= e($attFullName !== '' ? $attFullName : '-') ?></td>
                                            <td style="padding:10px 12px;text-align:center;font-family:monospace;"><?= e((string)($c['participant_pin_code'] ?? '-')) ?></td>
                                            <td style="padding:10px 12px;text-align:center;font-weight:600;"><?= e($pText) ?></td>
                                            <td style="padding:10px 12px;text-align:center;">
                                                <?php if ($docUrl !== ''): ?>
                                                    <a href="<?= e($docUrl) ?>" download="<?= e($docTitle !== '' ? $docTitle : basename($docClean)) ?>" style="display:inline-block;padding:5px 10px;border-radius:5px;background:#0d6efd;color:#fff;text-decoration:none;font-size:0.8rem;font-weight:500;">
                                                        <?= e($docLabel) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span style="color:#6c757d;font-size:0.8rem;">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding:10px 12px;color:#6c757d;"><?= e($dateDisplay) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>
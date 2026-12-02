<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : evaluation.php
 * Description  : Learner course and instructor evaluation form view
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.1.0
 * ====================================================================
 */

$batchNo   = trim((string)($batch['batch_no'] ?? $batch['batch_code'] ?? ''));
$dateText  = trim((string)($batch['date_text'] ?? ''));
$timeText  = trim((string)($batch['time_text'] ?? ''));
if ($timeText === '') {
    $stTime = trim((string)($batch['start_time'] ?? ''));
    $enTime = trim((string)($batch['end_time'] ?? ''));
    if ($stTime !== '' && $enTime !== '') {
        $timeText = 'เวลา ' . substr($stTime, 0, 5) . ' - ' . substr($enTime, 0, 5) . ' น.';
    } elseif ($stTime !== '') {
        $timeText = 'เวลา ' . substr($stTime, 0, 5) . ' น.';
    }
}
?>
<style>
    .eval-container { max-width: 900px; margin: 30px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
    .eval-title { text-align: center; color: #0a7f3f; margin-bottom: 12px; }
    .eval-course-info { text-align: center; margin-bottom: 30px; color: #374151; }
    .eval-course-name { font-size: 18px; font-weight: 700; color: #111827; margin-bottom: 6px; line-height: 1.45; }
    .eval-batch-meta { display: inline-flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 6px 14px; font-size: 14px; font-weight: 600; }
    .eval-meta-batch { color: #374151; }
    .eval-meta-date { color: #2563eb; }
    .eval-meta-time { color: #059669; }
    
    .eval-section-title { background: #e0f2fe; padding: 10px 15px; font-weight: bold; border-radius: 4px; margin-top: 20px; margin-bottom: 10px; font-size: 15px; }
    .eval-section-title.instructor { background: #dcfce7; color: #166534; }
    .eval-section-title.course { background: #e0f2fe; color: #075985; }
    
    .eval-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
    .eval-table th, .eval-table td { border: 1px solid #e5e7eb; padding: 10px; font-size: 14px; }
    .eval-table th { background: #f9fafb; text-align: center; font-weight: 600; color: #374151; }
    .eval-table th:first-child, .eval-table td:first-child { text-align: left; }
    
    .eval-textarea { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 4px; font-family: inherit; resize: vertical; box-sizing: border-box; }
    .eval-btn-submit { display: block; width: 100%; max-width: 340px; margin: 30px auto 0; padding: 12px 18px; background: #0a7f3f; color: #fff; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; text-align: center; }
    .eval-btn-submit:hover { background: #086530; }
    
    .eval-identity-box { background: #fffbeb; border: 1px solid #fde68a; padding: 15px; border-radius: 6px; margin-bottom: 20px; }
    .eval-identity-box label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 14px; }
    .eval-identity-box input { width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px; box-sizing: border-box; margin-bottom: 10px;}
</style>

<div class="eval-container">
    <h2 class="eval-title"><?= e($evaluation['title']) ?></h2>
    <div class="eval-course-info">
        <div class="eval-course-name"><?= e($batch['course_title'] ?? '-') ?></div>
        <?php if ($batchNo !== '' || $dateText !== '' || $timeText !== ''): ?>
            <div class="eval-batch-meta">
                <?php if ($batchNo !== ''): ?>
                    <span class="eval-meta-batch"><?= e($batchNo) ?></span>
                <?php endif; ?>
                <?php if ($dateText !== ''): ?>
                    <span class="eval-meta-date"><?= e($dateText) ?></span>
                <?php endif; ?>
                <?php if ($timeText !== ''): ?>
                    <span class="eval-meta-time"><?= e($timeText) ?></span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($userId <= 0): ?>
    <div class="eval-identity-box">
        <p style="margin: 0 0 10px; color: #b45309; font-size: 14px;">⚠️ กรุณายืนยันตัวตนเพื่อส่งแบบประเมิน</p>
        <label>อีเมลผู้เข้าอบรม</label>
        <input type="email" id="attendee_email" placeholder="example@email.com">
        <label>หรือ PIN Code (7 หลัก)</label>
        <input type="text" id="attendee_pin" placeholder="1234567">
    </div>
    <?php endif; ?>

    <form id="eval-form">
        <input type="hidden" name="batch_id" value="<?= (int)($batch['id'] ?? 0) ?>">
        
        <?php 
        $groupedQuestions = [];
        foreach ($questions as $q) {
            $groupedQuestions[$q['group_label']][] = $q;
        }

        $sectionNum = 1;
        foreach ($groupedQuestions as $groupLabel => $qList): 
            $isInstructor = strpos($groupLabel, 'วิทยากร') !== false;
        ?>
            <div class="eval-section-title <?= $isInstructor ? 'instructor' : 'course' ?>">
                ส่วนที่ <?= $sectionNum ?>: <?= e($groupLabel) ?>
            </div>
            
            <table class="eval-table">
                <thead>
                    <tr>
                        <th style="width: 50%;">หัวข้อการประเมิน</th>
                        <th style="width: 12.5%;">4<br>ดีมาก</th>
                        <th style="width: 12.5%;">3<br>ดี</th>
                        <th style="width: 12.5%;">2<br>พอใช้</th>
                        <th style="width: 12.5%;">1<br>ปรับปรุง</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($qList as $q): ?>
                        <?php if ($q['type'] === 'rating_4'): ?>
                            <tr>
                                <td><?= e($q['text']) ?></td>
                                <?php for ($i = 4; $i >= 1; $i--): ?>
                                    <td style="text-align:center;">
                                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $i ?>" <?= !empty($q['required']) ? 'required' : '' ?> style="transform: scale(1.2); cursor: pointer;">
                                    </td>
                                <?php endfor; ?>
                            </tr>
                        <?php elseif ($q['type'] === 'text'): ?>
                            <tr>
                                <td colspan="5">
                                    <div style="margin-bottom: 5px; font-weight: 600;"><?= e($q['text']) ?></div>
                                    <textarea class="eval-textarea" name="answers[<?= $q['id'] ?>]" rows="3" <?= !empty($q['required']) ? 'required' : '' ?>></textarea>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php $sectionNum++; endforeach; ?>

        <button type="submit" class="eval-btn-submit" id="btn-submit">ส่งแบบประเมิน / Print ใบเซอร์</button>
    </form>
</div>

<script>
    const EVAL_SUBMIT_LABEL = 'ส่งแบบประเมิน / Print ใบเซอร์';

    document.getElementById('eval-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-submit');
        btn.innerText = 'กำลังบันทึกและสร้างใบเซอร์...';
        btn.disabled = true;

        const formData = new FormData(this);
        
        <?php if ($userId <= 0): ?>
        formData.append('attendee_email', document.getElementById('attendee_email').value);
        formData.append('attendee_pin', document.getElementById('attendee_pin').value);
        <?php endif; ?>

        formData.append('_token', '<?= \App\Core\Csrf::token() ?>');

        const dataObj = {};
        formData.forEach((value, key) => {
            if (key.includes('[')) {
                const match = key.match(/^answers\[(.*?)\]$/);
                if (match) {
                    if (!dataObj.answers) dataObj.answers = {};
                    dataObj.answers[match[1]] = value;
                }
            } else {
                dataObj[key] = value;
            }
        });

        fetch('<?= url('evaluation/' . $evaluation['id'] . '/submit') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?= \App\Core\Csrf::token() ?>'
            },
            body: JSON.stringify(dataObj)
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                window.location.href = data.certificate_url || data.redirect;
            } else {
                alert(data.error || 'เกิดข้อผิดพลาด');
                btn.innerText = EVAL_SUBMIT_LABEL;
                btn.disabled = false;
            }
        })
        .catch(err => {
            alert('ไม่สามารถเชื่อมต่อได้');
            btn.innerText = EVAL_SUBMIT_LABEL;
            btn.disabled = false;
        });
    });
</script>
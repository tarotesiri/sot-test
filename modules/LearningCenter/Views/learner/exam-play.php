<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : exam-play.php
 * Description  : Interactive learner quiz taking view with timer and submit
 * ====================================================================
 */

declare(strict_types=1);

$config           = is_array($config ?? null) ? $config : [];
$questions        = is_array($questions ?? null) ? $questions : [];
$lesson           = is_array($lesson ?? null) ? $lesson : [];
$batch            = is_array($batch ?? null) ? $batch : [];
$timeLimitMinutes = max(0, (int) ($config['time'] ?? 0));
$qLayout          = (string) ($config['q_layout'] ?? 'คำถามเดียว');
$isShowAll        = ($qLayout === 'แสดงทุกคำถาม');
?>
<div class="lms-shell">
  <?php include __DIR__ . '/_sidebar.php'; ?>
  <div class="lms-content-col">
    <div class="<?= $isShowAll ? 'layout-all' : '' ?>" id="questions-container" style="max-width: 820px; margin: 16px auto;">
      <div style="background: #0a7f3f; color: #fff; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center; gap: 12px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,.08);">
        <div style="font-weight: bold; font-size: 18px;">📝 <?= e((string) ($lesson['title'] ?? '')) ?></div>
        <?php if ($timeLimitMinutes > 0): ?>
          <div id="timer" style="background: #fff; color: #dc2626; padding: 5px 15px; border-radius: 20px; font-weight: bold; font-size: 18px; white-space: nowrap;"><?= $timeLimitMinutes ?>:00</div>
        <?php endif; ?>
      </div>

      <form id="exam-form">
        <?php foreach ($questions as $displayIdx => $q): ?>
          <?php
          $origIdx = $q['_orig_idx'];
          $qType   = (string) ($q['type'] ?? '');
          ?>
          <div class="q-card <?= ($displayIdx === 0 || $isShowAll) ? 'active' : '' ?>"
               data-idx="<?= $displayIdx ?>"
               data-orig-idx="<?= $origIdx ?>"
               data-display-num="<?= $displayIdx + 1 ?>"
               data-q-type="<?= e($qType) ?>"
               style="background: #fff; padding: 25px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,.05); display: <?= ($displayIdx === 0 || $isShowAll) ? 'block' : 'none' ?>;">
            <div style="font-size: 18px; font-weight: 600; margin-bottom: 15px; line-height: 1.5;">
              <?php if (!empty($config['show_q_num'])): ?>
                <span style="color: #0a7f3f;">ข้อ <?= $displayIdx + 1 ?>:</span>
              <?php endif; ?>
              <?= nl2br(e((string) ($q['text'] ?? ''))) ?>
            </div>

            <?php if ($qType === 'ถูก/ผิด'): ?>
              <?php foreach (['ถูก', 'ผิด'] as $opt): ?>
                <label style="display: block; padding: 10px 15px; border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 10px; cursor: pointer;">
                  <input type="radio" name="q_<?= $origIdx ?>" value="<?= $opt ?>" required style="margin-right: 10px; transform: scale(1.2);"> <?= $opt ?>
                </label>
              <?php endforeach; ?>

            <?php elseif ($qType === 'ตัวเลือกเดี่ยว'): ?>
              <?php foreach (($q['answers'] ?? []) as $aIdx => $ans): ?>
                <?php $origAIdx = $ans['_orig_a_idx'] ?? $aIdx; ?>
                <label style="display: block; padding: 10px 15px; border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 10px; cursor: pointer;">
                  <input type="radio" name="q_<?= $origIdx ?>" value="<?= $origAIdx ?>" required style="margin-right: 10px; transform: scale(1.2);"> <?= e((string) ($ans['text'] ?? '')) ?>
                </label>
              <?php endforeach; ?>

            <?php elseif ($qType === 'หลายตัวเลือก'): ?>
              <?php foreach (($q['answers'] ?? []) as $aIdx => $ans): ?>
                <?php $origAIdx = $ans['_orig_a_idx'] ?? $aIdx; ?>
                <label style="display: block; padding: 10px 15px; border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 10px; cursor: pointer;">
                  <input type="checkbox" name="q_<?= $origIdx ?>[]" value="<?= $origAIdx ?>" style="margin-right: 10px; transform: scale(1.2);"> <?= e((string) ($ans['text'] ?? '')) ?>
                </label>
              <?php endforeach; ?>

            <?php elseif ($qType === 'คำถามเปิด/เรียความ'): ?>
              <textarea name="q_<?= $origIdx ?>" rows="4" placeholder="พิมพ์คำตอบของคุณที่นี่..." required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-family: inherit; resize: vertical; box-sizing: border-box;"></textarea>

            <?php elseif ($qType === 'เติมคำในช่องว่าง'): ?>
              <input type="text" name="q_<?= $origIdx ?>" placeholder="พิมพ์คำตอบ..." required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-family: inherit; box-sizing: border-box;">

            <?php elseif ($qType === 'การจับคู่'): ?>
              <p style="font-size: 14px; color: #6b7280; margin-bottom: 15px;">จงเลือกคู่ที่ถูกต้อง</p>
              <?php
              $rightOpts = array_column($q['answers'] ?? [], 'rightText');
              shuffle($rightOpts);
              ?>
              <?php foreach (($q['answers'] ?? []) as $i => $pair): ?>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                  <div style="flex: 1; background: #f9fafb; padding: 10px; border-radius: 6px; border: 1px solid #e5e7eb;"><?= e((string) ($pair['leftText'] ?? '')) ?></div>
                  <div>➡️</div>
                  <div style="flex: 1; background: #f9fafb; padding: 10px; border-radius: 6px; border: 1px solid #e5e7eb;">
                    <select name="q_<?= $origIdx ?>[<?= $i ?>]" style="width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" required>
                      <option value="">-- เลือกคำตอบ --</option>
                      <?php foreach ($rightOpts as $r): ?>
                        <option value="<?= e((string) $r) ?>"><?= e((string) $r) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              <?php endforeach; ?>

            <?php elseif ($qType === 'การเรียงลำดับ'): ?>
              <p style="font-size: 14px; color: #6b7280; margin-bottom: 15px;">จงพิมพ์หมายเลขลำดับที่ถูกต้อง (1, 2, 3...) หน้าข้อความ</p>
              <?php
              $orderOpts = array_column($q['answers'] ?? [], 'text');
              shuffle($orderOpts);
              ?>
              <?php foreach ($orderOpts as $opt): ?>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                  <input type="number" name="order_<?= $origIdx ?>[<?= e((string) $opt) ?>]" min="1" max="<?= count($orderOpts) ?>" style="width: 60px; padding: 8px; text-align: center;" required placeholder="#">
                  <div style="flex: 1; background: #f9fafb; padding: 10px; border-radius: 6px; border: 1px solid #e5e7eb;"><?= e((string) $opt) ?></div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </form>

      <div style="background: #fff; padding: 15px 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,.08); display: flex; justify-content: space-between; align-items: center; margin-top: 20px;">
        <?php if (!$isShowAll): ?>
          <button type="button" id="btn-prev" onclick="changePage(-1)" style="visibility: hidden; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: 600; background: #e5e7eb; color: #374151;">← ข้อก่อนหน้า</button>
          <div id="page-indicator" style="font-weight: 600; color: #6b7280;">1 / <?= count($questions) ?></div>
          <button type="button" id="btn-next" onclick="changePage(1)" style="padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: 600; background: #0a7f3f; color: #fff;">ข้อถัดไป →</button>
        <?php else: ?>
          <div></div>
        <?php endif; ?>

        <button type="button" id="btn-submit" onclick="submitExam()" style="<?= !$isShowAll ? 'display:none;' : '' ?> padding: 12px 30px; border: none; border-radius: 6px; cursor: pointer; font-size: 15px; font-weight: 600; background: #0a7f3f; color: #fff;">ส่งข้อสอบ</button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
    let currentPage = 0;
    const cards = Array.from(document.querySelectorAll('#questions-container .q-card'));
    const totalQuestions = cards.length;
    const layout = <?= json_encode($qLayout, JSON_UNESCAPED_UNICODE) ?>;
    const questionsPerPage = (layout === 'การแบ่งหน้าคำถาม') ? 5 : 1;

    function showPage(pageIndex) {
        if (layout === 'แสดงทุกคำถาม') return;

        cards.forEach((card, idx) => {
            let visible = false;
            if (layout === 'คำถามเดียว') {
                visible = (idx === pageIndex);
            } else if (layout === 'การแบ่งหน้าคำถาม') {
                const start = pageIndex * questionsPerPage;
                const end = start + questionsPerPage;
                visible = (idx >= start && idx < end);
            }
            card.style.display = visible ? 'block' : 'none';
            card.classList.toggle('active', visible);
        });

        const indicator = document.getElementById('page-indicator');
        const btnPrev = document.getElementById('btn-prev');
        const btnNext = document.getElementById('btn-next');
        const btnSubmit = document.getElementById('btn-submit');

        if (layout === 'คำถามเดียว') {
            if (indicator) indicator.innerText = `${pageIndex + 1} / ${totalQuestions}`;
            if (btnPrev) btnPrev.style.visibility = pageIndex === 0 ? 'hidden' : 'visible';
            if (btnNext) btnNext.style.display = (pageIndex === totalQuestions - 1) ? 'none' : 'inline-block';
            if (btnSubmit) btnSubmit.style.display = (pageIndex === totalQuestions - 1) ? 'inline-block' : 'none';
        } else if (layout === 'การแบ่งหน้าคำถาม') {
            const totalPages = Math.ceil(totalQuestions / questionsPerPage);
            if (indicator) indicator.innerText = `หน้า ${pageIndex + 1} / ${totalPages}`;
            if (btnPrev) btnPrev.style.visibility = pageIndex === 0 ? 'hidden' : 'visible';
            if (btnNext) btnNext.style.display = (pageIndex === totalPages - 1) ? 'none' : 'inline-block';
            if (btnSubmit) btnSubmit.style.display = (pageIndex === totalPages - 1) ? 'inline-block' : 'none';
        }
    }

    window.changePage = function (direction) {
        if (layout === 'คำถามเดียว') {
            currentPage += direction;
            if (currentPage < 0) currentPage = 0;
            if (currentPage >= totalQuestions) currentPage = totalQuestions - 1;
        } else if (layout === 'การแบ่งหน้าคำถาม') {
            const totalPages = Math.ceil(totalQuestions / questionsPerPage);
            currentPage += direction;
            if (currentPage < 0) currentPage = 0;
            if (currentPage >= totalPages) currentPage = totalPages - 1;
        }
        showPage(currentPage);
    };

    if (layout !== 'แสดงทุกคำถาม') {
        showPage(0);
    }

    let timeLimit = <?= $timeLimitMinutes ?> * 60;
    let timeSpent = 0;
    let timerInterval = null;

    function startExamTimer() {
        if (timerInterval !== null) return;
        if (timeLimit > 0) {
            const timerEl = document.getElementById('timer');
            timerInterval = setInterval(() => {
                timeLimit--;
                timeSpent++;
                const m = Math.floor(timeLimit / 60);
                const s = timeLimit % 60;
                if (timerEl) {
                    timerEl.innerText = `${m}:${s < 10 ? '0' : ''}${s}`;
                }
                if (timeLimit <= 0) {
                    clearInterval(timerInterval);
                    alert('หมดเวลาทำข้อสอบ! ระบบจะทำการส่งคำตอบอัตโนมัติ');
                    window.submitExam(true);
                }
            }, 1000);
        } else {
            timerInterval = setInterval(() => { timeSpent++; }, 1000);
        }
    }

    startExamTimer();

    function isCardAnswered(card) {
        const origIdx = card.getAttribute('data-orig-idx') || '';
        const qType = card.getAttribute('data-q-type') || '';

        if (qType === 'ถูก/ผิด' || qType === 'ตัวเลือกเดี่ยว') {
            return !!card.querySelector(`input[type="radio"][name="q_${origIdx}"]:checked`);
        }

        if (qType === 'หลายตัวเลือก') {
            return card.querySelectorAll(`input[type="checkbox"][name="q_${origIdx}[]"]:checked`).length > 0;
        }

        if (qType === 'คำถามเปิด/เรียความ') {
            const ta = card.querySelector(`textarea[name="q_${origIdx}"]`);
            return !!(ta && ta.value.trim() !== '');
        }

        if (qType === 'เติมคำในช่องว่าง') {
            const inp = card.querySelector(`input[type="text"][name="q_${origIdx}"]`);
            return !!(inp && inp.value.trim() !== '');
        }

        if (qType === 'การจับคู่') {
            const selects = Array.from(card.querySelectorAll(`select[name^="q_${origIdx}["]`));
            if (selects.length === 0) return true;
            return selects.every(sel => sel.value.trim() !== '');
        }

        if (qType === 'การเรียงลำดับ') {
            const numInputs = Array.from(card.querySelectorAll(`input[type="number"][name^="order_${origIdx}["]`));
            if (numInputs.length === 0) return true;
            return numInputs.every(inp => inp.value.trim() !== '');
        }

        const anyChecked = card.querySelector('input[type="radio"]:checked, input[type="checkbox"]:checked');
        if (anyChecked) return true;
        const anyText = Array.from(card.querySelectorAll('input[type="text"], input[type="number"], textarea'));
        if (anyText.some(el => el.value.trim() !== '')) return true;
        const anySelect = Array.from(card.querySelectorAll('select'));
        if (anySelect.some(el => el.value.trim() === '')) return false;

        return true;
    }

    function findUnansweredQuestions() {
        const missing = [];
        cards.forEach((card, idx) => {
            const answered = isCardAnswered(card);
            card.style.border = answered ? 'none' : '2px solid #dc2626';
            if (!answered) {
                missing.push({
                    idx: idx,
                    num: parseInt(card.getAttribute('data-display-num') || String(idx + 1), 10),
                    el: card
                });
            }
        });
        return missing;
    }

    function jumpToQuestion(idx) {
        if (layout === 'คำถามเดียว') {
            currentPage = idx;
            showPage(currentPage);
        } else if (layout === 'การแบ่งหน้าคำถาม') {
            currentPage = Math.floor(idx / questionsPerPage);
            showPage(currentPage);
        }
        const targetCard = cards[idx];
        if (targetCard) {
            targetCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    window.submitExam = function (forceSubmit = false) {
        if (!forceSubmit) {
            const missing = findUnansweredQuestions();
            if (missing.length > 0) {
                const missingNums = missing.map(m => `ข้อ ${m.num}`).join(', ');
                alert(`กรุณาตอบคำถามให้ครบทุกข้อก่อนส่งข้อสอบค่ะ\nยังไม่สมบูรณ์: ${missingNums}`);
                jumpToQuestion(missing[0].idx);
                return;
            }
            if (!confirm('คุณยืนยันส่งคำตอบ ใช่หรือไม่?')) return;
        }

        const btn = document.getElementById('btn-submit');
        if (btn) {
            btn.innerText = 'กำลังส่ง...';
            btn.disabled = true;
        }

        const form = document.getElementById('exam-form');
        const formData = new FormData(form);
        const answers = {};

        for (const [key, value] of formData.entries()) {
            if (key.startsWith('q_')) {
                if (key.includes('[')) {
                    const match = key.match(/^q_(\d+)\[\]?$/);
                    if (match) {
                        const qIdx = match[1];
                        if (!answers[qIdx]) answers[qIdx] = [];
                        answers[qIdx].push(value);
                    } else {
                        const m2 = key.match(/^q_(\d+)\[(.*?)\]$/);
                        if (m2) {
                            if (!answers[m2[1]]) answers[m2[1]] = {};
                            answers[m2[1]][m2[2]] = value;
                        }
                    }
                } else {
                    answers[key.replace('q_', '')] = value;
                }
            }
        }

        const origIndices = <?= json_encode(array_column($questions, '_orig_idx')) ?>;
        for (let i = 0; i < origIndices.length; i++) {
            const origIdx = origIndices[i];
            const orderInputs = document.querySelectorAll(`input[name^="order_${origIdx}"]`);
            if (orderInputs.length > 0) {
                const orderMap = {};
                orderInputs.forEach(inp => {
                    const m = inp.name.match(/\[(.*?)\]/);
                    if (m && inp.value) {
                        orderMap[m[1]] = parseInt(inp.value, 10);
                    }
                });
                answers[origIdx] = Object.keys(orderMap).sort((a, b) => orderMap[a] - orderMap[b]);
            }
        }

        fetch('<?= url('learn/exam/' . (int) ($batch['id'] ?? 0) . '/' . urlencode((string) ($lesson['uid'] ?? '')) . '/submit') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?= \App\Core\Csrf::token() ?>'
            },
            body: JSON.stringify({ answers: answers, time_spent: timeSpent })
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) {
                window.location.href = data.redirect;
            } else {
                alert(data.error || 'Error');
                if (btn) {
                    btn.innerText = 'ส่งข้อสอบ';
                    btn.disabled = false;
                }
            }
        })
        .catch(() => {
            alert('เชื่อมต่อไม่ได้');
            if (btn) {
                btn.innerText = 'ส่งข้อสอบ';
                btn.disabled = false;
            }
        });
    };
})();
</script>
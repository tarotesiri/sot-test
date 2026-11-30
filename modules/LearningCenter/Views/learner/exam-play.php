<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><?= e($lesson['title']) ?></title>
    <style>
        body { font-family: 'Sarabun', sans-serif; background: #f4f7f6; margin: 0; padding-bottom: 80px; }
        .header { background: #0a7f3f; color: #fff; padding: 15px 20px; position: sticky; top: 0; display: flex; justify-content: space-between; align-items: center; z-index: 100; box-shadow: 0 2px 5px rgba(0,0,0,.1);}
        .timer { background: #fff; color: #dc2626; padding: 5px 15px; border-radius: 20px; font-weight: bold; font-size: 18px; }
        .container { max-width: 800px; margin: 20px auto; padding: 0 20px; }
        .q-card { background: #fff; padding: 25px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,.05); }
        .q-text { font-size: 18px; font-weight: 600; margin-bottom: 15px; line-height: 1.5; }
        .opt { display: block; padding: 10px 15px; border: 1px solid #e5e7eb; border-radius: 6px; margin-bottom: 10px; cursor: pointer; transition: 0.2s; }
        .opt:hover { background: #f0fdf4; border-color: #0a7f3f; }
        .opt input { margin-right: 10px; transform: scale(1.2); }
        .textarea { width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 6px; font-family: inherit; resize: vertical; box-sizing: border-box; }
        .match-row { display: flex; align-items: center; gap: 10px; margin-bottom: 10px; }
        .match-col { flex: 1; background: #f9fafb; padding: 10px; border-radius: 6px; border: 1px solid #e5e7eb; }
        .footer-bar { position: fixed; bottom: 0; left: 0; right: 0; background: #fff; padding: 15px 20px; box-shadow: 0 -2px 10px rgba(0,0,0,.1); display: flex; justify-content: flex-end; }
        .btn-submit { padding: 12px 30px; background: #0a7f3f; color: #fff; border: none; border-radius: 6px; font-size: 16px; font-weight: bold; cursor: pointer; }
    </style>
</head>
<body>

<div class="header">
    <div style="font-weight: bold; font-size: 18px;">📝 <?= e($lesson['title']) ?></div>
    <?php if ($config['time'] > 0): ?>
        <div class="timer" id="timer"><?= $config['time'] ?>:00</div>
    <?php endif; ?>
</div>

<div class="container">
    <form id="exam-form">
        <?php foreach ($questions as $index => $q): ?>
            <div class="q-card">
                <div class="q-text">
                    <?php if (!empty($config['show_q_num'])): ?><?= $index + 1 ?>. <?php endif; ?>
                    <?= nl2br(e($q['text'])) ?>
                </div>

                <!-- 1. ถูก/ผิด -->
                <?php if ($q['type'] === 'ถูก/ผิด'): ?>
                    <?php foreach (['ถูก', 'ผิด'] as $opt): ?>
                        <label class="opt">
                            <input type="radio" name="q_<?= $index ?>" value="<?= $opt ?>" required> <?= $opt ?>
                        </label>
                    <?php endforeach; ?>

                <!-- 2. ตัวเลือกเดี่ยว -->
                <?php elseif ($q['type'] === 'ตัวเลือกเดี่ยว'): ?>
                    <?php foreach ($q['answers'] as $i => $ans): ?>
                        <label class="opt">
                            <input type="radio" name="q_<?= $index ?>" value="<?= $i ?>" required> <?= e($ans['text']) ?>
                        </label>
                    <?php endforeach; ?>

                <!-- 3. หลายตัวเลือก -->
                <?php elseif ($q['type'] === 'หลายตัวเลือก'): ?>
                    <?php foreach ($q['answers'] as $i => $ans): ?>
                        <label class="opt">
                            <input type="checkbox" name="q_<?= $index ?>[]" value="<?= $i ?>"> <?= e($ans['text']) ?>
                        </label>
                    <?php endforeach; ?>

                <!-- 4. คำถามเปิด/เรียงความ -->
                <?php elseif ($q['type'] === 'คำถามเปิด/เรียความ'): ?>
                    <textarea class="textarea" name="q_<?= $index ?>" rows="4" placeholder="พิมพ์คำตอบของคุณที่นี่..." required></textarea>

                <!-- 5. เติมคำในช่องว่าง -->
                <?php elseif ($q['type'] === 'เติมคำในช่องว่าง'): ?>
                    <input type="text" class="textarea" name="q_<?= $index ?>" placeholder="พิมพ์คำตอบ..." required>

                <!-- 6. การจับคู่ (ใช้ Dropdown เลือกจับคู่) -->
                <?php elseif ($q['type'] === 'การจับคู่'): ?>
                    <p style="font-size: 14px; color: #6b7280; margin-bottom: 15px;">จงเลือกคู่ที่ถูกต้อง</p>
                    <?php 
                        // เตรียมฝั่งขวาแบบสลับ
                        $rightOpts = array_column($q['answers'], 'rightText');
                        shuffle($rightOpts);
                    ?>
                    <?php foreach ($q['answers'] as $i => $pair): ?>
                        <div class="match-row">
                            <div class="match-col"><?= e($pair['leftText']) ?></div>
                            <div>➡️</div>
                            <div class="match-col">
                                <select name="q_<?= $index ?>[<?= $i ?>]" style="width: 100%; padding: 8px; border: 1px solid #d1d5db; border-radius: 4px;" required>
                                    <option value="">-- เลือกคำตอบ --</option>
                                    <?php foreach ($rightOpts as $r): ?>
                                        <option value="<?= e($r) ?>"><?= e($r) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    <?php endforeach; ?>

                <!-- 7. การเรียงลำดับ (ใช้ Number Input) -->
                <?php elseif ($q['type'] === 'การเรียงลำดับ'): ?>
                    <p style="font-size: 14px; color: #6b7280; margin-bottom: 15px;">จงพิมพ์หมายเลขลำดับที่ถูกต้อง (1, 2, 3...) หน้าข้อความ</p>
                    <?php 
                        $orderOpts = array_column($q['answers'], 'text');
                        shuffle($orderOpts); // สลับการแสดงผล
                    ?>
                    <?php foreach ($orderOpts as $opt): ?>
                        <div class="match-row">
                            <input type="number" name="order_<?= $index ?>[<?= e($opt) ?>]" min="1" max="<?= count($orderOpts) ?>" style="width: 60px; padding: 8px; text-align: center;" required placeholder="#">
                            <div class="match-col"><?= e($opt) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </form>
</div>

<div class="footer-bar">
    <button type="button" class="btn-submit" onclick="submitExam()">ส่งข้อสอบ</button>
</div>

<script>
    // จัดการ Timer
    let timeLimit = <?= (int)$config['time'] ?> * 60; // แปลงนาทีเป็นวินาที
    let timeSpent = 0;
    
    if (timeLimit > 0) {
        const timerEl = document.getElementById('timer');
        const interval = setInterval(() => {
            timeLimit--;
            timeSpent++;
            const m = Math.floor(timeLimit / 60);
            const s = timeLimit % 60;
            timerEl.innerText = `${m}:${s < 10 ? '0' : ''}${s}`;
            
            if (timeLimit <= 0) {
                clearInterval(interval);
                alert('หมดเวลาทำข้อสอบ! ระบบจะทำการส่งคำตอบอัตโนมัติ');
                submitExam();
            }
        }, 1000);
    }

    // ส่งข้อสอบ
    function submitExam() {
        if (!confirm('คุณต้องการส่งข้อสอบใช่หรือไม่? เมื่อส่งแล้วจะไม่สามารถแก้ไขได้อีก')) return;
        
        const btn = document.querySelector('.btn-submit');
        btn.innerText = 'กำลังส่ง...';
        btn.disabled = true;

        const form = document.getElementById('exam-form');
        const formData = new FormData(form);
        const answers = {};

        // แปลง FormData เป็น Object แบบซ้อนกัน
        for (let [key, value] of formData.entries()) {
            if (key.startsWith('q_')) {
                if (key.includes('[')) {
                    // หลายตัวเลือก หรือ จับคู่ (Array)
                    const match = key.match(/^q_(\d+)\[\]?$/);
                    if (match) {
                        const qIdx = match[1];
                        if (!answers[qIdx]) answers[qIdx] = [];
                        answers[qIdx].push(value);
                    } else {
                         const m2 = key.match(/^q_(\d+)\[(.*?)\]$/);
                         if(m2) {
                             if (!answers[m2[1]]) answers[m2[1]] = {};
                             answers[m2[1]][m2[2]] = value;
                         }
                    }
                } else {
                    answers[key.replace('q_', '')] = value;
                }
            }
        }

        // จัดการการเรียงลำดับ (แปลงเป็น Array ตามลำดับ)
        for (let i = 0; i < <?= count($questions) ?>; i++) {
            if (document.querySelector(`input[name^="order_${i}"]`)) {
                let orderMap = {};
                document.querySelectorAll(`input[name^="order_${i}"]`).forEach(inp => {
                    const text = inp.name.match(/\[(.*?)\]/)[1];
                    orderMap[text] = parseInt(inp.value);
                });
                // เรียงจากน้อยไปมาก
                const sorted = Object.keys(orderMap).sort((a, b) => orderMap[a] - orderMap[b]);
                answers[i] = sorted;
            }
        }

        fetch('<?= url('learn/exam/' . $batch['id'] . '/' . $lesson['uid'] . '/submit') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': '<?= \App\Core\Csrf::token() ?>'
            },
            body: JSON.stringify({ answers: answers, time_spent: timeSpent })
        })
        .then(res => res.json())
        .then(data => {
            if (data.ok) { window.location.href = data.redirect; }
            else { alert(data.error || 'Error'); btn.innerText = 'ส่งข้อสอบ'; btn.disabled = false; }
        })
        .catch(err => { alert('เชื่อมต่อไม่ได้'); btn.innerText = 'ส่งข้อสอบ'; btn.disabled = false; });
    }
</script>

</body>
</html>
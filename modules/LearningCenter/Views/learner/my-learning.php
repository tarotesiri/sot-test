<div style="max-width:1100px;margin:32px auto;padding:0 16px">
  <h1 style="color:#0a7f3f;margin-bottom:24px">การเรียนรู้ของฉัน</h1>
  <?php if (empty($items)): ?>
    <div style="background:#fff;padding:48px;text-align:center;border-radius:8px">
      <p style="color:#6b7280">ยังไม่มีหลักสูตรที่ลงทะเบียน</p>
      <a href="<?= url('courses') ?>" class="btn" style="display:inline-block;margin-top:16px;padding:10px 20px;background:#0a7f3f;color:#fff;border-radius:6px;text-decoration:none">ดูหลักสูตรทั้งหมด</a>
    </div>
  <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(300px,1fr));gap:16px">
      <?php foreach ($items as $it): ?>
        <div style="background:#fff;border-radius:8px;padding:20px;box-shadow:0 1px 3px rgba(0,0,0,.05)">
          <h3 style="margin:0 0 8px;font-size:16px"><?= e($it['course_title']) ?></h3>
          <p style="color:#6b7280;font-size:13px;margin:0 0 12px">
            <?= e($it['batch_no']) ?> · <?= e($it['date_text'] ?? '') ?>
          </p>
          <div style="height:6px;background:#e5e7eb;border-radius:3px;overflow:hidden;margin-bottom:8px">
            <div style="height:100%;background:#0a7f3f;width:<?= (int)$it['overall_percent'] ?>%"></div>
          </div>
          <div style="display:flex;justify-content:space-between;font-size:13px;color:#6b7280;margin-bottom:12px">
            <span><?= (int)$it['overall_percent'] ?>% · <?= (int)$it['lesson_count'] ?> บท</span>
            <span><?= $it['is_approved'] ? '✅ อนุมัติแล้ว' : '⏳ รออนุมัติ' ?></span>
          </div>
          <a href="<?= url('learn/' . (int)$it['batch_id']) ?>"
             style="display:block;text-align:center;padding:8px;background:<?= $it['is_approved'] ? '#0a7f3f' : '#d1d5db' ?>;color:#fff;border-radius:6px;text-decoration:none;font-weight:600">
            <?= $it['is_approved'] ? 'เข้าเรียน' : 'ดูเนื้อหา' ?>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
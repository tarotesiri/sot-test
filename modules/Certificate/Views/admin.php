<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : admin.php
 *    Description : หน้าจัดการใบเซอร์สำหรับผู้ดูแลระบบ
 * ============================================================================
 *    Author : TaRote SiRi
 *    Email : *******.***@*****.***
 *    Created Date : 2026-12-01
 *    Version : 1.0.0
 *    License : Proprietary (ใช้ภายในองค์กร ********* เท่านั้น)
 * ============================================================================
**/
?>
<div style="padding: 20px;">
    <h2>จัดการใบเซอร์ทั้งหมด</h2>
    <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background: #eee;">
                <th>ID</th>
                <th>เลขที่ใบเซอร์</th>
                <th>ชื่อผู้เรียน</th>
                <th>หลักสูตร</th>
                <th>วันที่ออก</th>
                <th>จัดการ</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($certs as $c): ?>
            <tr>
                <td><?= $c['id'] ?></td>
                <td><?= e($c['certificate_no']) ?></td>
                <td><?= e($c['student_name']) ?></td>
                <td><?= e($c['course_title']) ?></td>
                <td><?= thai_date($c['issue_date']) ?></td>
                <td>
                    <form method="POST" action="<?= route('admin.certificate.delete', ['id' => $c['id']]) ?>" onsubmit="return confirm('ยืนยันการลบ? ผู้เรียนจะต้องกดปริ้นใหม่');" style="display:inline;">
                        <?= csrf_field() ?>
                        <button type="submit" style="color: red; cursor: pointer;">ลบ</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
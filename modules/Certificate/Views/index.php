<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : index.php
 *    Description : หน้าแสดงปุ่มขอใบเซอร์สำหรับผู้เรียน (พร้อม Loading Overlay)
 * ============================================================================
**/
?>
<div style="text-align: center; padding: 50px; position: relative;">
    <h2>ขอแสดงความยินดี! คุณเรียนจบหลักสูตรแล้ว</h2>
    <p>หลักสูตร: <?= e($enrollment['course_title']) ?></p>
    
    <form id="printForm" method="POST" action="<?= route('certificate.generate', ['enrollment_id' => $enrollment['id']]) ?>" style="margin-top: 20px;">
        <?= csrf_field() ?>
        <button type="submit" id="btnPrint" style="padding: 15px 30px; font-size: 18px; background: #4CAF50; color: white; border: none; border-radius: 5px; cursor: pointer;">
            ปริ้นใบเซอร์ (Print)
        </button>
    </form>
</div>

<!-- Overlay แสดงสถานะกำลังโหลด -->
<div id="loadingOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.9); z-index: 9999; text-align: center; padding-top: 20vh;">
    <div style="display: inline-block; width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #4CAF50; border-radius: 50%; animation: spin 1s linear infinite;"></div>
    <h3 style="margin-top: 20px; color: #333;">ระบบกำลังสร้างใบเซอร์...</h3>
    <p style="color: #666;">กรุณารอสักครู่ (ห้ามปิดหน้านี้)</p>
</div>

<style>
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>

<script>
    document.getElementById('printForm').addEventListener('submit', function() {
        // เมื่อกดปุ่ม ให้เปลี่ยนข้อความบนปุ่ม และแสดง Overlay
        var btn = document.getElementById('btnPrint');
        btn.disabled = true;
        btn.innerText = 'กำลังประมวลผล...';
        btn.style.background = '#999';
        
        document.getElementById('loadingOverlay').style.display = 'block';
    });
</script>
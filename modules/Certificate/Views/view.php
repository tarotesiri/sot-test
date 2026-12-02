<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : view.php
 *    Description : หน้าแสดงรูปใบเซอร์และปุ่มดาวน์โหลด
 * ============================================================================
 *    Author : TaRote SiRi
 *    Email : *******.***@*****.***
 *    Created Date : 2026-12-01
 *    Version : 1.0.0
 *    License : Proprietary (ใช้ภายในองค์กร ********* เท่านั้น)
 * ============================================================================
**/
?>
<div style="text-align: center; padding: 30px; background: #f9f9f9; min-height: 100vh;">
    <h2>ใบเซอร์ของคุณ</h2>
    <p>สามารถกดปุ่มด้านล่างเพื่อดาวน์โหลด หรือคลิกขวาที่รูปแล้ว Save Image As...</p>
    
    <div style="margin: 20px auto; max-width: 800px; border: 1px solid #ddd; box-shadow: 0 4px 8px rgba(0,0,0,0.1);">
        <img src="<?= url($cert['file_path']) ?>" alt="Certificate" style="width: 100%; height: auto; display: block;">
    </div>

    <a href="<?= route('certificate.download', ['id' => $cert['id']]) ?>" style="padding: 12px 24px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; font-size: 16px;">
        Download Image
    </a>
</div>
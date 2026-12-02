<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : evaluation-success.php
 * Description  : Confirmation page displayed after evaluation submission
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
 */
?>
<style>
    .success-container { max-width: 500px; margin: 50px auto; background: #fff; padding: 40px; border-radius: 8px; text-align: center; box-shadow: 0 4px 15px rgba(0,0,0,.1); }
    .success-icon { font-size: 60px; margin-bottom: 20px; }
    .success-title { color: #0a7f3f; margin-bottom: 10px; }
    .success-desc { color: #6b7280; margin-bottom: 30px; }
    .success-btn { display: inline-block; padding: 10px 20px; background: #0a7f3f; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; }
    .success-btn:hover { background: #086530; }
</style>

<div class="success-container">
    <div class="success-icon">🎉</div>
    <h2 class="success-title">ขอบคุณสำหรับการประเมิน</h2>
    <p class="success-desc">ระบบได้บันทึกผลการประเมินของท่านเรียบร้อยแล้ว</p>
    <a href="<?= e(url('my-courses?role=learner')) ?>" class="success-btn">กลับหน้าหลักสูตรของฉัน</a>
</div>
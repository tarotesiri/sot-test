<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : routes.php
 * Description  : Defines learner learning, streaming, exam, and evaluation routes
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter;

use App\Core\Router;
use Modules\LearningCenter\Controllers\Learner\MyLearningController;
use Modules\LearningCenter\Controllers\Learner\PlayerController;
use Modules\LearningCenter\Controllers\Learner\StreamController;
use Modules\LearningCenter\Controllers\Learner\ProgressController;
use Modules\LearningCenter\Controllers\Learner\EvaluationController;

return function (Router $r): void {
    // เช็ค Login แบบง่ายๆ (ถ้าไม่ล็อกอินให้Redirect)
    $authCheck = function($request) {
        if (empty($_SESSION['user_id'])) {
            if (function_exists('redirect')) { redirect(url('auth/login')); exit; }
            header('Location: ' . url('auth/login')); exit;
        }
        return null;
    };

    $r->group('/learn', function (Router $r) use ($authCheck) {
        // หน้าแรกของ Learning Center (My Learning)
        $r->get('/', [MyLearningController::class, 'index'], 'learn.index')
          ->middleware($authCheck);
        // หน้าเข้าเรียน (Player)
        $r->get('/{batchId:\d+}', [PlayerController::class, 'show'], 'learn.player')
          ->middleware($authCheck);
        // API สำหรับ Stream Video/PDF
        $r->get('/video/{batchId:\d+}/{uid}', [StreamController::class, 'video'], 'learn.video');
        $r->get('/pdf/{batchId:\d+}/{uid}', [StreamController::class, 'pdf'], 'learn.pdf');
        // API สำหรับบันทึก Progress (POST)
        $r->post('/progress', [ProgressController::class, 'update'], 'learn.progress');
        
        // ---------------------------------------------------------
        // Module 9: Exam Routes
        // ---------------------------------------------------------
        // หน้าต่างแนะนำก่อนเริ่มสอบ
        $r->get('/exam/{batchId:\d+}/{uid}', [\Modules\LearningCenter\Controllers\Learner\ExamController::class, 'show'], 'exam.show')->middleware($authCheck);
        // หน้าทำข้อสอบจริง
        $r->get('/exam/{batchId:\d+}/{uid}/start', [\Modules\LearningCenter\Controllers\Learner\ExamController::class, 'start'], 'exam.start')->middleware($authCheck);
        // ประมวลผลส่งข้อสอบ
        $r->post('/exam/{batchId:\d+}/{uid}/submit', [\Modules\LearningCenter\Controllers\Learner\ExamController::class, 'submit'], 'exam.submit');
        // หน้าสรุปผลสอบ
        $r->get('/exam/{batchId:\d+}/{uid}/result/{attemptId:\d+}', [\Modules\LearningCenter\Controllers\Learner\ExamController::class, 'result'], 'exam.result')->middleware($authCheck);
        // สำหรับคอร์ส Live (เข้าสอบตรงๆ ไม่ผ่าน Player)
        $r->get('/exam-live/{batchId:\d+}', [\Modules\LearningCenter\Controllers\Learner\ExamController::class, 'startLive'], 'exam.start_live')->middleware($authCheck);
        $r->get('/exam/{batchId:\d+}/{uid}/answer-key', [\Modules\LearningCenter\Controllers\Learner\ExamController::class, 'answerKey'], 'exam.answer_key')->middleware($authCheck);
        
        // ---------------------------------------------------------
        // Module 10: Evaluation & Survey Routes
        // ---------------------------------------------------------
        $r->get('/evaluation/{id:\d+}', [\Modules\LearningCenter\Controllers\Learner\EvaluationController::class, 'show'], 'evaluation.show');
        $r->post('/evaluation/{id:\d+}/submit', [\Modules\LearningCenter\Controllers\Learner\EvaluationController::class, 'submit'], 'evaluation.submit');
        $r->get('/evaluation/{id:\d+}/success', [\Modules\LearningCenter\Controllers\Learner\EvaluationController::class, 'success'], 'evaluation.success');
    });
};
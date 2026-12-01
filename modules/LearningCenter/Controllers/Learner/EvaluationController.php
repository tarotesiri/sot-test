<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : EvaluationController.php
 * Description  : Displays and submits learner course evaluation forms
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;

final class EvaluationController extends Controller
{
    public function show(string $id): string
    {
        $evaluationId = (int) $id;
        $batchId = (int) $this->request()->input('batch_id', 0);

        // 1. ดึงข้อมูลแบบประเมิน
        $evaluation = $this->db()->fetch(
            'SELECT * FROM {prefix}evaluations WHERE id = ? AND is_active = 1 LIMIT 1',
            [$evaluationId]
        );

        if (!$evaluation) {
            http_response_code(404); exit('ไม่พบแบบประเมินนี้ หรือถูกปิดใช้งาน');
        }

        // 2. ดึงข้อมูลหลักสูตร/รุ่น
        $batch = $this->db()->fetch(
            'SELECT b.*, c.title AS course_title 
             FROM {prefix}course_batches b 
             JOIN {prefix}courses c ON c.id = b.course_id 
             WHERE b.id = ? LIMIT 1',
            [$batchId]
        );

        $questions = json_decode($evaluation['questions_json'], true) ?: [];
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        return $this->view('LearningCenter::learner/evaluation', [
            'title'      => $evaluation['title'],
            'evaluation' => $evaluation,
            'batch'      => $batch,
            'questions'  => $questions,
            'userId'     => $userId,
        ]); // ★ ลบ null ออก เพื่อให้ระบบดึง Layout หลักของเว็บมาใช้
    }

    public function submit(string $id): never
    {
        $evaluationId = (int) $id;
        $batchId = (int) $this->request()->input('batch_id', 0);
        $answers = $this->request()->input('answers', []);

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $email  = trim((string) $this->request()->input('attendee_email', ''));
        $pin    = trim((string) $this->request()->input('attendee_pin', ''));
        
        // ตรวจสอบตัวตน
        if ($userId <= 0) {
            if ($email === '' && $pin === '') {
                $this->json(['ok' => false, 'error' => 'กรุณาระบุอีเมลหรือ PIN Code ของท่านเพื่อยืนยันตัวตน']);
            }
            
            $participant = $this->db()->fetch(
                'SELECT learner_user_id, first_name, last_name, email 
                 FROM {prefix}participants 
                 WHERE (email = ? OR pin_code = ?) LIMIT 1',
                [$email, $pin]
            );

            if (!$participant) {
                $this->json(['ok' => false, 'error' => 'ไม่พบข้อมูลผู้เข้าอบรมนี้ในระบบ']);
            }
            $userId = (int) $participant['learner_user_id'];
            $attendeeName = $participant['first_name'] . ' ' . $participant['last_name'];
            $attendeeEmail = $participant['email'];
        } else {
            $user = $this->db()->fetch('SELECT firstname, lastname, email FROM {prefix}users WHERE id = ?', [$userId]);
            $attendeeName = ($user['firstname'] ?? '') . ' ' . ($user['lastname'] ?? '');
            $attendeeEmail = $user['email'] ?? '';
        }

        // ตรวจสอบว่าทำไปแล้วหรือยัง
        $exists = $this->db()->fetch(
            'SELECT id FROM {prefix}evaluation_submissions WHERE evaluation_id = ? AND batch_id = ? AND (user_id = ? OR attendee_email = ?) LIMIT 1',
            [$evaluationId, $batchId, $userId, $attendeeEmail]
        );

        if ($exists) {
            $this->json(['ok' => false, 'error' => 'คุณได้ทำแบบประเมินนี้ไปแล้ว']);
        }

        // คำนวณคะแนน
        $eval = $this->db()->fetch('SELECT questions_json, code FROM {prefix}evaluations WHERE id = ?', [$evaluationId]);
        $questions = json_decode($eval['questions_json'], true) ?: [];

        $instructorScoreSum = 0; $instructorScoreCount = 0;
        $courseScoreSum = 0; $courseScoreCount = 0;
        $commentCourse = ''; $commentInstructor = ''; $commentGeneral = '';

        foreach ($questions as $q) {
            $qId = $q['id'];
            $val = $answers[$qId] ?? null;

            if ($q['type'] === 'text') {
                if ($q['target'] === 'course') $commentCourse .= $val . "\n";
                if ($q['target'] === 'instructor') $commentInstructor .= $val . "\n";
                if ($q['target'] === 'general') $commentGeneral .= $val . "\n";
            } elseif ($q['type'] === 'rating_4' && $val !== null) {
                $score = (int) $val;
                if ($q['target'] === 'instructor') {
                    $instructorScoreSum += $score; $instructorScoreCount++;
                } elseif ($q['target'] === 'course') {
                    $courseScoreSum += $score; $courseScoreCount++;
                }
            }
        }

        $avgInstructor = $instructorScoreCount > 0 ? round($instructorScoreSum / $instructorScoreCount, 2) : 0;
        $avgCourse = $courseScoreCount > 0 ? round($courseScoreSum / $courseScoreCount, 2) : 0;
        $totalCount = $instructorScoreCount + $courseScoreCount;
        $avgOverall = $totalCount > 0 ? round(($instructorScoreSum + $courseScoreSum) / $totalCount, 2) : 0;

        // บันทึก
        $this->db()->insert('evaluation_submissions', [
            'batch_evaluation_id' => (int)$eval['code'] ?: $evaluationId, 
            'course_id'           => $batchId > 0 ? ($this->db()->value('SELECT course_id FROM {prefix}course_batches WHERE id = ?', [$batchId])) : 0,
            'batch_id'            => $batchId,
            'evaluation_id'       => $evaluationId,
            'user_id'             => $userId,
            'attendee_name'       => $attendeeName,
            'attendee_email'      => $attendeeEmail,
            'submission_scope'    => 'individual',
            'respondent_count'    => 1,
            'answers_json'        => json_encode($answers, JSON_UNESCAPED_UNICODE),
            'avg_course_score'    => $avgCourse,
            'avg_instructor_score'=> $avgInstructor,
            'avg_overall_score'   => $avgOverall,
            'comment_course'      => trim($commentCourse),
            'comment_instructor'  => trim($commentInstructor),
            'comment_general'     => trim($commentGeneral),
            'submitted_at'        => date('Y-m-d H:i:s')
        ]);

        $this->json(['ok' => true, 'redirect' => url('my-courses?role=learner')]);
    }

    public function success(string $id): string
    {
        return $this->view('LearningCenter::learner/evaluation-success', [
            'title' => 'ขอบคุณสำหรับการประเมิน'
        ]); // ★ ใช้ Layout หลัก
    }
}
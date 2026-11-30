<?php
declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;
use Modules\LearningCenter\Services\EnrollmentGate;
use Modules\LearningCenter\Services\TopicsParser;

final class ExamController extends Controller
{
    // หน้าแนะนำก่อนเริ่มสอบ
    public function show(string $batchId, string $uid): string
    {
        $batchId = (int) $batchId;
        $userId  = (int) ($_SESSION['user_id'] ?? 0);
        
        $gate = (new EnrollmentGate($this->db(), $this->app->settings()))->check($userId, $batchId);
        if (!$gate['can_play']) { exit('Access Denied'); }

        $batch = $this->db()->fetch('SELECT b.*, c.title AS course_title FROM {prefix}course_batches b JOIN {prefix}courses c ON c.id = b.course_id WHERE b.id = ? LIMIT 1', [$batchId]);
        $topics = TopicsParser::parse($batch['topics_json']);
        $lesson = TopicsParser::findLesson($topics, $uid);
        
        if (!$lesson || $lesson['mapped_type'] !== 'quiz') { exit('ไม่พบแบบทดสอบ'); }

        $config = $lesson['_config'];
        
        // นับจำนวนครั้งที่สอบไปแล้ว
        $attempts = (int) $this->db()->value('SELECT COUNT(*) FROM {prefix}exam_attempts WHERE user_id = ? AND batch_id = ? AND lesson_uid = ?', [$userId, $batchId, $uid]);
        $maxAttempts = (int)($config['attempts'] ?? 0);
        
        if ($maxAttempts > 0 && $attempts >= $maxAttempts) {
            return $this->view('LearningCenter::learner/exam-limit', ['lesson' => $lesson, 'batch' => $batch, 'attempts' => $attempts, 'max' => $maxAttempts]);
        }

        return $this->view('LearningCenter::learner/exam-start', [
            'batch' => $batch, 'lesson' => $lesson, 'config' => $config, 'attempts' => $attempts
        ]);
    }

    // หน้าทำข้อสอบ
    public function start(string $batchId, string $uid): string
    {
        $batchId = (int) $batchId;
        $userId  = (int) ($_SESSION['user_id'] ?? 0);
        
        $batch = $this->db()->fetch('SELECT * FROM {prefix}course_batches WHERE id = ? LIMIT 1', [$batchId]);
        $topics = TopicsParser::parse($batch['topics_json']);
        $lesson = TopicsParser::findLesson($topics, $uid);
        $config = $lesson['_config'];
        
        $questions = $config['questions'] ?? [];
        
        // จัดการการสุ่มข้อสอบ (q_sort)
        if (($config['q_sort'] ?? '') === 'สุ่ม' || ($config['q_sort'] ?? '') === 'random') {
            shuffle($questions);
        }

        return $this->view('LearningCenter::learner/exam-play', [
            'batch' => $batch, 'lesson' => $lesson, 'config' => $config, 'questions' => $questions
        ], null); // ใช้ null เพื่อให้เป็น Full Screen
    }

    // ประมวลผลข้อสอบ
    public function submit(string $batchId, string $uid): never
    {
        $batchId = (int) $batchId;
        $userId  = (int) ($_SESSION['user_id'] ?? 0);
        $payload = json_decode(file_get_contents('php://input'), true); // รับ JSON
        
        $userAnswers = $payload['answers'] ?? [];
        $timeSpent = (int) ($payload['time_spent'] ?? 0);

        $batch = $this->db()->fetch('SELECT * FROM {prefix}course_batches WHERE id = ? LIMIT 1', [$batchId]);
        $topics = TopicsParser::parse($batch['topics_json']);
        $lesson = TopicsParser::findLesson($topics, $uid);
        $config = $lesson['_config'];
        
        // ดึงคำถามชุดเดิม (ไม่สลับ) เพื่อตรวจคำตอบ
        $originalQuestions = $config['questions'] ?? [];
        
        $score = $this->calculateScore($originalQuestions, $userAnswers);
        $isPassed = ($score >= (float)($config['pass_grade'] ?? 70)) ? 1 : 0;

        // บันทึกประวัติ
        $this->db()->insert('exam_attempts', [
            'user_id' => $userId, 'batch_id' => $batchId, 'lesson_uid' => $uid,
            'score' => $score, 'is_passed' => $isPassed,
            'answers_json' => json_encode($userAnswers, JSON_UNESCAPED_UNICODE),
            'started_at' => date('Y-m-d H:i:s', time() - $timeSpent),
            'submitted_at' => date('Y-m-d H:i:s')
        ]);
        $attemptId = $this->db()->lastInsertId();

        // อัปเดต Progress (ถ้าสอบผ่าน ให้ติ๊กถูกใน M8)
        if ($isPassed) {
            $this->db()->query(
                'INSERT INTO {prefix}lms_progress (user_id, batch_id, lesson_uid, lesson_type, status, progress_percent, completed_at) 
                 VALUES (?, ?, ?, "quiz", "completed", 100, NOW()) 
                 ON DUPLICATE KEY UPDATE status="completed", progress_percent=100, completed_at=NOW()',
                [$userId, $batchId, $uid]
            );
        }

        $this->json(['ok' => true, 'redirect' => url('learn/exam/' . $batchId . '/' . $uid . '/result/' . $attemptId)]);
    }

    // หน้าผลสอบ
    public function result(string $batchId, string $uid, string $attemptId): string
    {
        $attempt = $this->db()->fetch('SELECT * FROM {prefix}exam_attempts WHERE id = ? AND user_id = ?', [(int)$attemptId, (int)$_SESSION['user_id']]);
        if (!$attempt) { exit('ไม่พบผลสอบ'); }

        $batch = $this->db()->fetch('SELECT b.*, c.title AS course_title FROM {prefix}course_batches b JOIN {prefix}courses c ON c.id = b.course_id WHERE b.id = ?', [(int)$batchId]);
        $topics = TopicsParser::parse($batch['topics_json']);
        $lesson = TopicsParser::findLesson($topics, $uid);
        $config = $lesson['_config'];
        $questions = $config['questions'] ?? [];
        $userAnswers = json_decode($attempt['answers_json'], true) ?: [];

        return $this->view('LearningCenter::learner/exam-result', [
            'batch' => $batch, 'lesson' => $lesson, 'config' => $config, 
            'attempt' => $attempt, 'questions' => $questions, 'userAnswers' => $userAnswers
        ]);
    }

    // ฟังก์ชันตรวจคะแนน (รองรับ 7 ประเภท)
    private function calculateScore(array $questions, array $userAnswers): float
    {
        $totalQ = count($questions);
        if ($totalQ === 0) return 0;
        
        $correctCount = 0;
        $scorePerQ = 100 / $totalQ;

        foreach ($questions as $index => $q) {
            $ans = $userAnswers[$index] ?? null;
            $type = $q['type'];
            $isCorrect = false;

            if ($type === 'ถูก/ผิด') {
                if ($ans === $q['answers'][0]) $isCorrect = true;
            } 
            elseif ($type === 'ตัวเลือกเดี่ยว') {
                if ($ans !== null && isset($q['answers'][$ans]) && $q['answers'][$ans]['correct'] === true) $isCorrect = true;
            }
            elseif ($type === 'หลายตัวเลือก') {
                if (is_array($ans)) {
                    $correctIndices = [];
                    foreach ($q['answers'] as $i => $a) { if ($a['correct']) $correctIndices[] = $i; }
                    sort($ans); sort($correctIndices);
                    if ($ans === $correctIndices) $isCorrect = true;
                }
            }
            elseif ($type === 'เติมคำในช่องว่าง') {
                if ($ans !== null && trim(mb_strtolower($ans)) === trim(mb_strtolower($q['answers'][0]))) $isCorrect = true;
            }
            elseif ($type === 'การจับคู่') {
                if (is_array($ans)) {
                    $allCorrect = true;
                    foreach ($q['answers'] as $i => $pair) {
                        if (!isset($ans[$i]) || $ans[$i] !== $pair['rightText']) { $allCorrect = false; break; }
                    }
                    if ($allCorrect) $isCorrect = true;
                }
            }
            elseif ($type === 'การเรียงลำดับ') {
                if (is_array($ans)) {
                    $originalOrder = array_column($q['answers'], 'text');
                    if ($ans === $originalOrder) $isCorrect = true;
                }
            }
            elseif ($type === 'คำถามเปิด/เรียความ') {
                // ไม่ตรวจอัตโนมัติ ให้ 0 คะแนน (หรือจะให้คะแนนก็ได้ตามต้องการ)
                $isCorrect = false; 
            }

            if ($isCorrect) $correctCount++;
        }

        return round($correctCount * $scorePerQ, 2);
    }
    
    // สำหรับคอร์ส Live (ไม่มี Player)
    public function startLive(string $batchId): never
    {
        $batchId = (int) $batchId;
        $batch = $this->db()->fetch('SELECT * FROM {prefix}course_batches WHERE id = ?', [$batchId]);
        $topics = TopicsParser::parse($batch['topics_json']);
        
        // หา Quiz ตัวแรกในคอร์ส
        foreach ($topics as $topic) {
            foreach ($topic['lessons'] as $l) {
                if ($l['mapped_type'] === 'quiz') {
                    redirect(url('learn/exam/' . $batchId . '/' . $l['uid'])); exit;
                }
            }
        }
        exit('ไม่พบแบบทดสอบในหลักสูตรนี้');
    }
}
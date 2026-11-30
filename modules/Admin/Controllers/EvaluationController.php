<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : EvaluationController.php
 * Description  : Admin Controller for Module 10 (Evaluations & Batch Binding)
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 2.0.1
 * ====================================================================
**/
declare(strict_types=1);

namespace Modules\Admin\Controllers;

use Modules\Admin\Support\AdminHelper as H;
use PDO;
use ReflectionProperty;
use RuntimeException;
use Throwable;

final class EvaluationController extends AdminBaseController
{
    private function pdo(): PDO
    {
        $db = $this->db();
        if ($db instanceof PDO) {
            return $db;
        }
        if (is_object($db)) {
            if (method_exists($db, 'pdo') && $db->pdo() instanceof PDO) {
                return $db->pdo();
            }
            if (method_exists($db, 'getPdo') && $db->getPdo() instanceof PDO) {
                return $db->getPdo();
            }
            if (property_exists($db, 'pdo')) {
                $rp = new ReflectionProperty($db, 'pdo');
                $val = $rp->getValue($db);
                if ($val instanceof PDO) {
                    return $val;
                }
            }
        }
        throw new RuntimeException('ไม่สามารถดึงออบเจ็กต์ PDO จาก Database ได้');
    }

    private function tbl(string $name): string
    {
        if (method_exists(H::class, 'table')) {
            return (string)H::table($name);
        }
        $prefix = (defined('DB_PREFIX') && is_string(DB_PREFIX) && DB_PREFIX !== '')
            ? DB_PREFIX
            : 'sot_';
        return $prefix . ltrim($name, '_');
    }

    public function index(): string
    {
        $this->admGuard();
        $pdo = $this->pdo();

        $tEval    = $this->tbl('evaluations');
        $tBind    = $this->tbl('batch_evaluations');
        $tSub     = $this->tbl('evaluation_submissions');
        $tCourses = $this->tbl('courses');
        $tBatches = $this->tbl('course_batches');

        $evals = $pdo->query(
            "SELECT e.*,
                    (SELECT COUNT(*) FROM `{$tBind}` be WHERE be.evaluation_id = e.id AND be.is_active = 1) AS bound_batches_count,
                    (SELECT COUNT(*) FROM `{$tSub}` s WHERE s.evaluation_id = e.id) AS submissions_count
             FROM `{$tEval}` e
             ORDER BY e.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $bindings = $pdo->query(
            "SELECT be.*,
                    e.code AS eval_code,
                    e.title AS eval_title,
                    c.title AS course_title,
                    b.batch_no,
                    b.date_text,
                    (SELECT COUNT(*) FROM `{$tSub}` s WHERE s.batch_evaluation_id = be.id AND s.submission_scope = 'individual') AS individual_count,
                    (SELECT COALESCE(SUM(s.respondent_count), 0) FROM `{$tSub}` s WHERE s.batch_evaluation_id = be.id AND s.submission_scope = 'batch_summary') AS zoom_summary_respondents
             FROM `{$tBind}` be
             INNER JOIN `{$tEval}` e ON e.id = be.evaluation_id
             INNER JOIN `{$tCourses}` c ON c.id = be.course_id
             INNER JOIN `{$tBatches}` b ON b.id = be.batch_id
             ORDER BY be.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $courses = $pdo->query(
            "SELECT id, title FROM `{$tCourses}` ORDER BY id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        $batches = $pdo->query(
            "SELECT id, course_id, batch_no, date_text, status FROM `{$tBatches}` ORDER BY course_id DESC, id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);

        return $this->admPage('evaluations/index', [
            'evals'    => $evals,
            'bindings' => $bindings,
            'courses'  => $courses,
            'batches'  => $batches,
        ], 'คลังแบบประเมิน Master', 'evaluations');
    }

    public function form(int|string $id = 0): string
    {
        $this->admGuard();
        $pdo = $this->pdo();

        $eid = (int)$id;
        $tEval = $this->tbl('evaluations');
        $isNew = ($eid <= 0);

        $eval = [
            'id'             => 0,
            'code'           => 'EVAL-' . date('Ymd') . '-' . random_int(100, 999),
            'title'          => '',
            'eval_type'      => 'course_instructor',
            'description'    => 'สเกล 1-4',
            'questions_json' => '[]',
            'is_active'      => 1,
        ];

        if (!$isNew) {
            $stmt = $pdo->prepare("SELECT * FROM `{$tEval}` WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $eid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $eval = $row;
            } else {
                $isNew = true;
            }
        }

        $questions = H::decodeJsonSafe($eval['questions_json'] ?? '[]');
        if (!is_array($questions)) {
            $questions = [];
        }

        return $this->admPage('evaluations/form', [
            'eval'      => $eval,
            'questions' => $questions,
            'isNew'     => $isNew,
        ], $isNew ? 'สร้างแบบประเมิน Master ใหม่' : 'แก้ไขแบบประเมิน Master', 'evaluations');
    }

    public function save(int|string $id = 0): void
    {
        $this->admGuard();
        $pdo = $this->pdo();

        $eid = (int)$id;

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            H::redirect('admin/evaluations');
        }

        $tEval       = $this->tbl('evaluations');
        $code        = trim((string)($_POST['code'] ?? ''));
        $title       = trim((string)($_POST['title'] ?? ''));
        $evalType    = (string)($_POST['eval_type'] ?? 'course_instructor');
        $description = trim((string)($_POST['description'] ?? 'สเกล 1-4'));
        $isActive    = isset($_POST['is_active']) ? 1 : 0;

        $allowedEvalTypes = [
            'course_instructor',
            'course_instructor_interpreter',
            'instructor_only',
            'course_only',
            'interpreter_only',
        ];
        if (!in_array($evalType, $allowedEvalTypes, true)) {
            $evalType = 'course_instructor';
        }

        if ($code === '' || $title === '') {
            H::flash('error', 'กรุณากรอกรหัสแบบประเมินและชื่อแบบประเมินให้ครบถ้วน');
            H::redirect($eid > 0 ? "admin/evaluations/{$eid}/edit" : 'admin/evaluations/create');
        }

        $qTargets  = $_POST['q_target'] ?? [];
        $qTypes    = $_POST['q_type'] ?? [];
        $qTexts    = $_POST['q_text'] ?? [];
        $qOptions  = $_POST['q_options'] ?? [];
        $qRequired = $_POST['q_required'] ?? [];

        $allowedTargets = ['instructor', 'course', 'interpreter'];
        $groupLabels = [
            'instructor'  => 'ความคิดเห็นเกี่ยวกับวิทยากร',
            'course'      => 'ความคิดเห็นเกี่ยวกับหลักสูตร',
            'interpreter' => 'ล่าม',
        ];

        $questions = [];
        foreach ($qTexts as $idx => $rawText) {
            $text = trim((string)$rawText);
            if ($text === '') {
                continue;
            }
            $target = (string)($qTargets[$idx] ?? 'instructor');
            if (!in_array($target, $allowedTargets, true)) {
                $target = 'instructor';
            }

            $qType = (string)($qTypes[$idx] ?? 'rating_4');
            if (!in_array($qType, ['rating_4', 'choice', 'text'], true)) {
                $qType = 'rating_4';
            }

            $optionsList = [];
            if ($qType === 'choice') {
                $rawOpt = trim((string)($qOptions[$idx] ?? ''));
                $optionsList = array_values(array_filter(
                    array_map('trim', explode(',', $rawOpt)),
                    static fn(string $v): bool => $v !== ''
                ));
            }

            $item = [
                'id'          => 'q_' . ($idx + 1),
                'group'       => $target,
                'group_label' => $groupLabels[$target],
                'target'      => $target,
                'type'        => $qType,
                'text'        => $text,
                'options'     => $optionsList,
                'required'    => isset($qRequired[$idx]) && (string)$qRequired[$idx] === '1' ? 1 : 0,
            ];
            if ($qType === 'rating_4') {
                $item['scale_text'] = 'สเกล 1-4';
            }
            $questions[] = $item;
        }

        $questionsJson = json_encode($questions, JSON_UNESCAPED_UNICODE);

        try {
            if ($eid > 0) {
                $stmt = $pdo->prepare(
                    "UPDATE `{$tEval}`
                     SET code = :code,
                         title = :title,
                         eval_type = :eval_type,
                         description = :description,
                         questions_json = :questions_json,
                         is_active = :is_active
                     WHERE id = :id"
                );
                $stmt->execute([
                    ':code'           => $code,
                    ':title'          => $title,
                    ':eval_type'      => $evalType,
                    ':description'    => $description !== '' ? $description : 'สเกล 1-4',
                    ':questions_json' => $questionsJson,
                    ':is_active'      => $isActive,
                    ':id'             => $eid,
                ]);
                H::flash('success', 'อัปเดตแบบประเมิน Master เรียบร้อยแล้ว');
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO `{$tEval}` (code, title, eval_type, description, questions_json, is_active)
                     VALUES (:code, :title, :eval_type, :description, :questions_json, :is_active)"
                );
                $stmt->execute([
                    ':code'           => $code,
                    ':title'          => $title,
                    ':eval_type'      => $evalType,
                    ':description'    => $description !== '' ? $description : 'สเกล 1-4',
                    ':questions_json' => $questionsJson,
                    ':is_active'      => $isActive,
                ]);
                H::flash('success', 'สร้างแบบประเมิน Master ใหม่เรียบร้อยแล้ว');
            }
        } catch (Throwable $e) {
            H::flash('error', 'บันทึกไม่สำเร็จ: ' . $e->getMessage());
        }

        H::redirect('admin/evaluations');
    }

    public function bindBatch(): void
    {
        $this->admGuard();
        $pdo = $this->pdo();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            H::redirect('admin/evaluations');
        }

        $tBind    = $this->tbl('batch_evaluations');
        $tBatches = $this->tbl('course_batches');

        $courseId     = (int)($_POST['course_id'] ?? 0);
        $batchId      = (int)($_POST['batch_id'] ?? 0);
        $evaluationId = (int)($_POST['evaluation_id'] ?? 0);
        $deliveryMode = (string)($_POST['delivery_mode'] ?? 'online_lms');
        $instructor   = trim((string)($_POST['instructor_name'] ?? ''));
        $reqBefore    = isset($_POST['is_required_before_quiz_cert']) ? 1 : 0;
        $reqLessons   = isset($_POST['require_all_lessons_done']) ? 1 : 0;
        $isActive     = isset($_POST['is_active']) ? 1 : 0;

        if (!in_array($deliveryMode, ['online_lms', 'live_zoom', 'hybrid'], true)) {
            $deliveryMode = 'online_lms';
        }

        if ($deliveryMode === 'live_zoom' && !isset($_POST['force_lessons_for_zoom'])) {
            $reqLessons = 0;
        }

        if ($courseId <= 0 || $batchId <= 0 || $evaluationId <= 0) {
            H::flash('error', 'กรุณาเลือกหลักสูตร รุ่นอบรม และแบบประเมิน Master ให้ครบถ้วน');
            H::redirect('admin/evaluations');
        }

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO `{$tBind}`
                    (course_id, batch_id, evaluation_id, delivery_mode, is_required_before_quiz_cert, require_all_lessons_done, instructor_name, is_active)
                 VALUES
                    (:course_id, :batch_id, :evaluation_id, :delivery_mode, :req_before, :req_lessons, :instructor_name, :is_active)
                 ON DUPLICATE KEY UPDATE
                    course_id = VALUES(course_id),
                    delivery_mode = VALUES(delivery_mode),
                    is_required_before_quiz_cert = VALUES(is_required_before_quiz_cert),
                    require_all_lessons_done = VALUES(require_all_lessons_done),
                    instructor_name = VALUES(instructor_name),
                    is_active = VALUES(is_active)"
            );
            $stmt->execute([
                ':course_id'       => $courseId,
                ':batch_id'        => $batchId,
                ':evaluation_id'   => $evaluationId,
                ':delivery_mode'   => $deliveryMode,
                ':req_before'      => $reqBefore,
                ':req_lessons'     => $reqLessons,
                ':instructor_name' => $instructor !== '' ? $instructor : null,
                ':is_active'       => $isActive,
            ]);

            $updBatch = $pdo->prepare("UPDATE `{$tBatches}` SET evaluation_id = :eval_id WHERE id = :batch_id");
            $updBatch->execute([
                ':eval_id'  => $evaluationId,
                ':batch_id' => $batchId,
            ]);

            H::flash('success', 'ผูกแบบประเมินเข้ากับรุ่นอบรมเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            H::flash('error', 'เกิดข้อผิดพลาดในการผูกแบบประเมิน: ' . $e->getMessage());
        }

        H::redirect('admin/evaluations');
    }

    public function storeZoomBatchSummary(): void
    {
        $this->admGuard();
        $pdo = $this->pdo();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            H::redirect('admin/evaluations');
        }

        $tBind = $this->tbl('batch_evaluations');
        $tSub  = $this->tbl('evaluation_submissions');

        $bindingId       = (int)($_POST['batch_evaluation_id'] ?? 0);
        $respondentCount = max(1, (int)($_POST['respondent_count'] ?? 1));
        $avgCourse       = min(4.0, max(0.0, (float)($_POST['avg_course_score'] ?? 0)));
        $avgInstructor   = min(4.0, max(0.0, (float)($_POST['avg_instructor_score'] ?? 0)));
        $avgInterpreter  = min(4.0, max(0.0, (float)($_POST['avg_interpreter_score'] ?? 0)));
        $commentCourse   = trim((string)($_POST['comment_course'] ?? ''));
        $commentInst     = trim((string)($_POST['comment_instructor'] ?? ''));
        $commentInterp   = trim((string)($_POST['comment_interpreter'] ?? ''));
        $commentGeneral  = trim((string)($_POST['comment_general'] ?? ''));

        $stmt = $pdo->prepare("SELECT * FROM `{$tBind}` WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $bindingId]);
        $binding = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$binding) {
            H::flash('error', 'ไม่พบข้อมูลการผูกแบบประเมินของรุ่นนี้');
            H::redirect('admin/evaluations');
        }

        $scores = array_filter(
            [$avgCourse, $avgInstructor, $avgInterpreter],
            static fn(float $v): bool => $v > 0
        );
        $avgOverall = count($scores) > 0 ? round(array_sum($scores) / count($scores), 2) : 0.00;

        $answersPayload = json_encode([
            'source'                => 'live_zoom_batch_summary',
            'scale_text'            => 'สเกล 1-4',
            'respondent_count'      => $respondentCount,
            'avg_course_score'      => $avgCourse,
            'avg_instructor_score'  => $avgInstructor,
            'avg_interpreter_score' => $avgInterpreter,
            'avg_overall_score'     => $avgOverall,
            'comment_interpreter'   => $commentInterp,
        ], JSON_UNESCAPED_UNICODE);

        $ins = $pdo->prepare(
            "INSERT INTO `{$tSub}`
                (batch_evaluation_id, course_id, batch_id, evaluation_id, user_id, attendee_name, submission_scope, respondent_count, answers_json, avg_course_score, avg_instructor_score, avg_overall_score, comment_course, comment_instructor, comment_general)
             VALUES
                (:be_id, :course_id, :batch_id, :eval_id, NULL, :att_name, :scope, :resp_count, :answers_json, :avg_course, :avg_inst, :avg_overall, :c_course, :c_inst, :c_gen)"
        );
        $ins->execute([
            ':be_id'        => $bindingId,
            ':course_id'    => (int)$binding['course_id'],
            ':batch_id'     => (int)$binding['batch_id'],
            ':eval_id'      => (int)$binding['evaluation_id'],
            ':att_name'     => 'สรุปรวมทั้งรุ่น (Live Zoom)',
            ':scope'        => 'batch_summary',
            ':resp_count'   => $respondentCount,
            ':answers_json' => $answersPayload,
            ':avg_course'   => $avgCourse,
            ':avg_inst'     => $avgInstructor,
            ':avg_overall'  => $avgOverall,
            ':c_course'     => $commentCourse !== '' ? $commentCourse : null,
            ':c_inst'       => $commentInst !== '' ? $commentInst : null,
            ':c_gen'        => $commentGeneral !== '' ? $commentGeneral : null,
        ]);

        H::flash('success', 'บันทึกผลประเมินสรุปรวมทั้งรุ่น (Live Zoom) เรียบร้อยแล้ว');
        H::redirect('admin/evaluations');
    }

    public function unbindBatch(int|string $bindingId): void
    {
        $this->admGuard();
        $pdo = $this->pdo();

        $bid = (int)$bindingId;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $tBind = $this->tbl('batch_evaluations');
            $stmt = $pdo->prepare("DELETE FROM `{$tBind}` WHERE id = :id");
            $stmt->execute([':id' => $bid]);
            H::flash('success', 'ลบการผูกแบบประเมินออกจากรุ่นเรียบร้อยแล้ว');
        }
        H::redirect('admin/evaluations');
    }
}
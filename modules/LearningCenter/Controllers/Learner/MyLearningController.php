<?php
declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Learner;

use App\Core\Controller;
use Modules\LearningCenter\Services\ProgressCalculator;
use Modules\LearningCenter\Services\TopicsParser;

final class MyLearningController extends Controller
{
    public function index(): string
    {
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        // ดึง batch ที่ enrolled (ทั้ง approved และรออนุมัติ)
        $rows = $this->db()->fetchAll(
            'SELECT e.batch_id, e.learner_user_id,
                    b.batch_no, b.date_text, b.topics_json,
                    c.title AS course_title, c.type AS course_type, c.slug,
                    oi.batch_approval_status, oi.batch_approved_at
             FROM {prefix}enrollments e
             JOIN {prefix}course_batches b ON b.id = e.batch_id
             JOIN {prefix}courses c ON c.id = e.course_id
             LEFT JOIN {prefix}order_items oi
               ON oi.order_id  = e.order_id
              AND oi.course_id = e.course_id
              AND oi.batch_id  = e.batch_id
             WHERE e.learner_user_id = ?
             ORDER BY e.created_at DESC',
            [$userId]
        );

        $progressCalc = new ProgressCalculator($this->db());
        $items = [];
        foreach ($rows as $r) {
            $topics = TopicsParser::parse($r['topics_json']);
            $progress = $progressCalc->forBatch($userId, (int) $r['batch_id']);
            $r['overall_percent'] = $progressCalc->overall($progress, $topics);
            $r['lesson_count'] = TopicsParser::countLessons($topics)['total'];
            $r['is_approved'] = ($r['batch_approval_status'] ?? '') === 'approved';
            $items[] = $r;
        }

        return $this->view('LearningCenter::learner/my-learning', [
            'title' => 'การเรียนรู้ของฉัน',
            'items' => $items,
        ]);
    }
}
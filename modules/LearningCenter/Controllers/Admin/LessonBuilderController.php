<?php
declare(strict_types=1);

namespace Modules\LearningCenter\Controllers\Admin;

use App\Core\Controller;
use Modules\LearningCenter\Services\TopicsParser;

final class LessonBuilderController extends Controller
{
    /**
     * แสดงหน้าจัดการเนื้อหาบทเรียน (Lesson Builder)
     * หมายเหตุ: รับ $batchId เป็น string เพื่อป้องกัน Error TypeError จาก Router
     */
    public function show(string $batchId): string
    {
        // 1. แปลง ID เป็นตัวเลข
        $batchId = (int) $batchId;

        // 2. ตรวจสอบสิทธิ์ขั้นต้น (ถ้าไม่ใช่ Admin ให้ดีดออก)
        $role = $_SESSION['user_role'] ?? 'user';
        if ($role !== 'admin') {
            if (function_exists('abort')) {
                abort(403, 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้ (Admin Only)');
            }
            http_response_code(403);
            exit('Access Denied: Admin Only');
        }

        // 3. ดึงข้อมูลรุ่น (Batch) และชื่อหลักสูตร (Course) จาก Database
        $batch = $this->db()->fetch(
            'SELECT b.*, c.title AS course_title, c.type AS course_type
             FROM {prefix}course_batches b
             JOIN {prefix}courses c ON c.id = b.course_id
             WHERE b.id = ? LIMIT 1',
            [$batchId]
        );
        
        if (!$batch) {
            if (function_exists('abort')) {
                abort(404, 'ไม่พบข้อมูลหลักสูตรรุ่นนี้');
            }
            http_response_code(404);
            exit('Batch not found');
        }

        // 4. แปลงข้อมูล topics_json ให้อยู่ในรูปแบบ Array ที่พร้อมใช้งาน
        // (ใช้ TopicsParser ที่เราอัปเดตไปก่อนหน้านี้)
        $topics = TopicsParser::parse($batch['topics_json']);
        $lessonStats = TopicsParser::countLessons($topics);

        // 5. ส่งข้อมูลไปยัง View
        return $this->view('LearningCenter::admin/lesson-builder', [
            'title'       => 'จัดการเนื้อหา: ' . $batch['course_title'],
            'batch'       => $batch,
            'topics'      => $topics,
            'lessonStats' => $lessonStats,
        ], null); // ใส่ null เพื่อไม่ให้ดึง Layout หลักของเว็บมาใช้ (หรือจะเปลี่ยนเป็น 'layout' ก็ได้)
    }
}
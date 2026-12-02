<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : CertificateController.php
 *    Description : ควบคุมการทำงานของระบบใบเซอร์ (เพิ่มระบบ Quick Print)
 * ============================================================================
 *    Author : TaRote SiRi
 *    Email : *******.***@*****.***
 *    Created Date : 2026-12-01
 *    Version : 1.0.0
 *    License : Proprietary (ใช้ภายในองค์กร ********* เท่านั้น)
 * ============================================================================
**/
declare(strict_types=1);

namespace Modules\Certificate\Controllers;

use App\Core\Controller;
use Modules\Certificate\Models\CertificateModel;
use Modules\Certificate\Services\CertificateGenerator;

class CertificateController extends Controller
{
    // หน้าปกติ (ปุ่มเขียว)
    public function index($enrollment_id): string
    {
        $enrollment_id = (int) $enrollment_id;
        $user_id = (int) ($_SESSION['user_id'] ?? 0);
        
        $enrollment = $this->db()->fetch("
            SELECT e.*, c.title as course_title, cb.cert_template, cb.cert_settings, cb.evaluation_id
            FROM {prefix}enrollments e
            JOIN {prefix}courses c ON c.id = e.course_id
            JOIN {prefix}course_batches cb ON cb.id = e.batch_id
            WHERE e.id = ? AND e.learner_user_id = ?
        ", [$enrollment_id, $user_id]);

        abort_unless($enrollment !== null, 404, 'ไม่พบข้อมูลการลงทะเบียน หรือไม่ใช่สิทธิ์ของคุณ');

        $this->checkEligibility($user_id, $enrollment);

        $model = new CertificateModel($this->db());
        $cert = $model->findBy('enrollment_id', $enrollment_id);

        if ($cert) {
            redirect(route('certificate.view', ['id' => $cert['id']]));
        }

        return $this->view('Certificate::index', ['enrollment' => $enrollment]);
    }

    // หน้าปริ้นด่วน (ข้ามปุ่มเขียว สร้างรูปและแสดงเลย)
    public function quickPrint($enrollment_id): string
    {
        $enrollment_id = (int) $enrollment_id;
        $user_id = (int) ($_SESSION['user_id'] ?? 0);
        
        $enrollment = $this->db()->fetch("
            SELECT e.*, c.title as course_title, cb.cert_template, cb.cert_settings, cb.evaluation_id
            FROM {prefix}enrollments e
            JOIN {prefix}courses c ON c.id = e.course_id
            JOIN {prefix}course_batches cb ON cb.id = e.batch_id
            WHERE e.id = ? AND e.learner_user_id = ?
        ", [$enrollment_id, $user_id]);

        abort_unless($enrollment !== null, 404, 'ไม่พบข้อมูลการลงทะเบียน');

        $this->checkEligibility($user_id, $enrollment);

        $cert = $this->getOrCreateCertificate($enrollment_id, $user_id, $enrollment);
        return $this->view('Certificate::view', ['cert' => $cert]);
    }

    // หน้าปกติ (กดปุ่ม POST)
    public function generate($enrollment_id)
    {
        $enrollment_id = (int) $enrollment_id;
        $user_id = (int) ($_SESSION['user_id'] ?? 0);
        
        $enrollment = $this->db()->fetch("
            SELECT e.*, c.title as course_title, cb.cert_template, cb.cert_settings, cb.evaluation_id
            FROM {prefix}enrollments e
            JOIN {prefix}courses c ON c.id = e.course_id
            JOIN {prefix}course_batches cb ON cb.id = e.batch_id
            WHERE e.id = ? AND e.learner_user_id = ?
        ", [$enrollment_id, $user_id]);

        abort_unless($enrollment !== null, 404);

        $cert = $this->getOrCreateCertificate($enrollment_id, $user_id, $enrollment);
        redirect(route('certificate.view', ['id' => $cert['id']]));
    }

    // -----------------------------------------------------
    // Helper Functions
    // -----------------------------------------------------

    private function checkEligibility($user_id, $enrollment)
    {
        // 1. เช็คว่าสอบผ่านหรือยัง
        $passedExam = $this->db()->exists("
            SELECT 1 FROM {prefix}exam_attempts 
            WHERE user_id = ? AND batch_id = ? AND is_passed = 1
        ", [$user_id, $enrollment['batch_id']]);

        abort_unless($passedExam, 403, 'คุณยังสอบไม่ผ่าน หรือยังไม่ได้ทำแบบทดสอบ');

        // 2. เช็คแบบประเมิน: ถ้า evaluation_id > 0 แสดงว่ามีแบบประเมิน ต้องบังคับให้ทำ
        if ((int)($enrollment['evaluation_id'] ?? 0) > 0) {
            $doneEvaluation = $this->db()->exists("
                SELECT 1 FROM {prefix}evaluation_submissions 
                WHERE user_id = ? AND batch_id = ?
            ", [$user_id, $enrollment['batch_id']]);
            
            abort_unless($doneEvaluation, 403, 'คุณยังไม่ได้ทำแบบประเมิน ไม่สามารถออกใบเซอร์ได้');
        }
    }

    private function getOrCreateCertificate($enrollment_id, $user_id, $enrollment): array
    {
        $model = new CertificateModel($this->db());
        
        // ถ้ามีใบเซอร์แล้ว คืนค่าเลย
        if ($existing = $model->findBy('enrollment_id', $enrollment_id)) {
            return $existing;
        }

        // ดึงชื่อจากตาราง participants
        $participant = $this->db()->fetch("
            SELECT CONCAT_WS(' ', prefix_name, first_name, last_name) as student_name 
            FROM {prefix}participants 
            WHERE id = ?
        ", [$enrollment['participant_id']]);

        $student_name = $participant['student_name'] ?? 'ไม่ระบุชื่อ';

        // ออกเลขใบเซอร์
        $cert_no = $this->db()->transaction(function($db) {
            $prefix = 'CERT';
            $year = date('Y') + 543; 
            
            $db->query("INSERT INTO {prefix}certificate_sequences (prefix, year, last_number) 
                        VALUES (?, ?, 1) 
                        ON DUPLICATE KEY UPDATE last_number = last_number + 1", [$prefix, $year]);
            
            $seq = $db->value("SELECT last_number FROM {prefix}certificate_sequences WHERE prefix = ? AND year = ?", [$prefix, $year]);
            return $prefix . '-' . $year . '-' . str_pad((string)$seq, 5, '0', STR_PAD_LEFT);
        });

        $issue_date = date('Y-m-d');
        
        try {
            $generator = new CertificateGenerator();
            $filePath = $generator->render([
                'certificate_no' => $cert_no,
                'student_name'   => $student_name,
                'course_title'   => $enrollment['course_title'],
                'issue_date'     => $issue_date,
                'template_path'  => $enrollment['cert_template'],
                'cert_settings'  => $enrollment['cert_settings']
            ]);
        } catch (\Throwable $e) {
            die("Generator Error: " . $e->getMessage()); 
        }

        $id = $model->create([
            'enrollment_id' => $enrollment_id,
            'user_id'       => $user_id,
            'course_id'     => $enrollment['course_id'],
            'certificate_no'=> $cert_no,
            'student_name'  => $student_name,
            'course_title'  => $enrollment['course_title'],
            'issue_date'    => $issue_date,
            'file_path'     => $filePath,
            'generated_at'  => date('Y-m-d H:i:s')
        ]);

        return $model->find($id);
    }

    public function show($id): string
    {
        $id = (int) $id;
        $cert = (new CertificateModel($this->db()))->find($id);
        abort_unless($cert !== null, 404);

        // ★ เพิ่มการเช็คสิทธิ์: ต้องเป็นเจ้าของใบเซอร์เท่านั้น (หรือเป็น Admin)
        $user_id = (int) ($_SESSION['user_id'] ?? 0);
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin'; // สมมติว่าพี่เก็บ role ใน session
        
        if ($cert['user_id'] !== $user_id && !$isAdmin) {
            abort(403, 'คุณไม่มีสิทธิ์เข้าถึงใบเซอร์ของผู้อื่น');
        }

        return $this->view('Certificate::view', ['cert' => $cert]);
    }

    public function download($id)
    {
        $id = (int) $id;
        $cert = (new CertificateModel($this->db()))->find($id);
        abort_unless($cert !== null, 404);

        // ★ เพิ่มการเช็คสิทธิ์เช่นเดียวกัน
        $user_id = (int) ($_SESSION['user_id'] ?? 0);
        $isAdmin = ($_SESSION['role'] ?? '') === 'admin';
        
        if ($cert['user_id'] !== $user_id && !$isAdmin) {
            abort(403, 'คุณไม่มีสิทธิ์ดาวน์โหลดใบเซอร์ของผู้อื่น');
        }

        $fullPath = BASE_PATH . '/public/' . ltrim($cert['file_path'], '/');
        if (is_file($fullPath)) {
            header('Content-Type: image/png');
            header('Content-Disposition: attachment; filename="' . $cert['certificate_no'] . '.png"');
            header('Content-Length: ' . filesize($fullPath));
            readfile($fullPath);
            exit;
        }
        abort(404, 'ไม่พบไฟล์รูปภาพ');
    }

    public function adminIndex(): string
    {
        $certs = $this->db()->fetchAll("SELECT * FROM {prefix}certificates ORDER BY id DESC");
        return $this->view('Certificate::admin', ['certs' => $certs]);
    }

    public function adminDelete($id)
    {
        $id = (int) $id;
        $model = new CertificateModel($this->db());
        $cert = $model->find($id);
        if ($cert) {
            $fullPath = BASE_PATH . '/public/' . ltrim($cert['file_path'], '/');
            if (is_file($fullPath)) unlink($fullPath);
            $model->deleteById($id);
            flash('success', 'ลบใบเซอร์เรียบร้อยแล้ว');
        }
        back('/admin/certificates');
    }
}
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
        ]);
    }

    public function submit(string $id): never
    {
        $evaluationId = (int) $id;
        $batchId = (int) $this->request()->input('batch_id', 0);
        $answers = $this->request()->input('answers', []);

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        $email  = trim((string) $this->request()->input('attendee_email', ''));
        $pin    = trim((string) $this->request()->input('attendee_pin', ''));

        $attendeeName = '';
        $attendeeEmail = '';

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
            $attendeeName = trim((string)($participant['first_name'] ?? '') . ' ' . (string)($participant['last_name'] ?? ''));
            $attendeeEmail = (string)($participant['email'] ?? '');
        } else {
            $user = $this->db()->fetch('SELECT firstname, lastname, email FROM {prefix}users WHERE id = ?', [$userId]);
            $attendeeName = trim((string)($user['firstname'] ?? '') . ' ' . (string)($user['lastname'] ?? ''));
            $attendeeEmail = (string)($user['email'] ?? '');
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
        $questions = json_decode($eval['questions_json'] ?? '[]', true) ?: [];

        $instructorScoreSum = 0; $instructorScoreCount = 0;
        $courseScoreSum = 0; $courseScoreCount = 0;
        $commentCourse = ''; $commentInstructor = ''; $commentGeneral = '';

        foreach ($questions as $q) {
            $qId = $q['id'] ?? '';
            $val = $answers[$qId] ?? null;
            $type = $q['type'] ?? '';
            $target = $q['target'] ?? '';

            if ($type === 'text') {
                if ($target === 'course') $commentCourse .= $val . "\n";
                if ($target === 'instructor') $commentInstructor .= $val . "\n";
                if ($target === 'general') $commentGeneral .= $val . "\n";
            } elseif ($type === 'rating_4' && $val !== null) {
                $score = (int) $val;
                if ($target === 'instructor') {
                    $instructorScoreSum += $score; $instructorScoreCount++;
                } elseif ($target === 'course') {
                    $courseScoreSum += $score; $courseScoreCount++;
                }
            }
        }

        $avgInstructor = $instructorScoreCount > 0 ? round($instructorScoreSum / $instructorScoreCount, 2) : 0;
        $avgCourse = $courseScoreCount > 0 ? round($courseScoreSum / $courseScoreCount, 2) : 0;
        $totalCount = $instructorScoreCount + $courseScoreCount;
        $avgOverall = $totalCount > 0 ? round(($instructorScoreSum + $courseScoreSum) / $totalCount, 2) : 0;

        $courseId = $batchId > 0
            ? (int) ($this->db()->value('SELECT course_id FROM {prefix}course_batches WHERE id = ?', [$batchId]) ?? 0)
            : 0;

        // บันทึกผลแบบประเมิน
        $this->db()->insert('evaluation_submissions', [
            'batch_evaluation_id'  => (int)($eval['code'] ?? 0) ?: $evaluationId,
            'course_id'            => $courseId,
            'batch_id'             => $batchId,
            'evaluation_id'        => $evaluationId,
            'user_id'              => $userId,
            'attendee_name'        => $attendeeName,
            'attendee_email'       => $attendeeEmail,
            'submission_scope'     => 'individual',
            'respondent_count'     => 1,
            'answers_json'         => json_encode($answers, JSON_UNESCAPED_UNICODE),
            'avg_course_score'     => $avgCourse,
            'avg_instructor_score' => $avgInstructor,
            'avg_overall_score'    => $avgOverall,
            'comment_course'       => trim($commentCourse),
            'comment_instructor'   => trim($commentInstructor),
            'comment_general'      => trim($commentGeneral),
            'submitted_at'         => date('Y-m-d H:i:s'),
        ]);

        // สร้างรูปใบเซอร์ความคมชัดสูง เก็บไฟล์ และบันทึกสถานะ + ลิงก์รูป
        $certRecord = $this->createAndStoreCertificateImage($batchId, $courseId, $userId, $attendeeName);
        $certViewUrl = url('certificate/' . $batchId);

        $this->json([
            'ok'              => true,
            'certificate_url' => $certViewUrl,
            'certificate_img' => $certRecord['image_url'] ?? '',
            'redirect'        => $certViewUrl,
        ]);
    }

    /**
     * สร้างรูปใบเซอร์ความคมชัดสูง เก็บเป็นไฟล์รูป และบันทึกสถานะ + ลิงก์รูปลงฐานข้อมูล
     * (หากสร้างไว้แล้ว จะคงไฟล์และข้อมูลเดิมไว้ไม่สร้างซ้ำ)
     *
     * @return array{status:string, image_path:string, image_url:string}
     */
    private function createAndStoreCertificateImage(int $batchId, int $courseId, int $userId, string $attendeeName): array
    {
        $baseDir = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 4);
        $relDir  = 'public/uploads/certificates';
        $absDir  = $baseDir . '/' . $relDir;

        if (!is_dir($absDir)) {
            @mkdir($absDir, 0775, true);
        }

        $fileName = sprintf('cert_b%d_u%d.png', max(0, $batchId), max(0, $userId));
        $absFile  = $absDir . '/' . $fileName;
        $relFile  = $relDir . '/' . $fileName;
        $imgUrl   = url($relFile);

        // ตรวจสอบว่ามีไฟล์ใบเซอร์อยู่แล้วหรือไม่ (หากมีแล้วให้คงข้อมูลเดิมไว้)
        if (!is_file($absFile) || filesize($absFile) === 0) {
            $batchRow = $batchId > 0
                ? ($this->db()->fetch(
                    'SELECT b.*, c.title AS course_title
                     FROM {prefix}course_batches b
                     LEFT JOIN {prefix}courses c ON c.id = b.course_id
                     WHERE b.id = ? LIMIT 1',
                    [$batchId]
                ) ?: [])
                : [];

            $courseTitle = trim((string)($batchRow['course_title'] ?? ''));
            $batchNo     = trim((string)($batchRow['batch_no'] ?? ''));
            $dateText    = trim((string)($batchRow['date_text'] ?? ''));

            // ความละเอียดสูงระดับ A4 แนวนอน (~300 DPI: 3508 x 2480 px)
            $width  = 3508;
            $height = 2480;

            $tplRaw = trim((string)($batchRow['cert_template'] ?? ''));
            $canvas = null;

            if ($tplRaw !== '') {
                $tplRel = ltrim(str_replace(['..', '\\'], ['', '/'], $tplRaw), '/');
                foreach (['public/uploads/', 'public/', 'storage/uploads/', 'uploads/'] as $pfx) {
                    if (str_starts_with($tplRel, $pfx)) {
                        $tplRel = substr($tplRel, strlen($pfx));
                        break;
                    }
                }
                $tplPath = $baseDir . '/public/uploads/' . ltrim($tplRel, '/');
                if (is_file($tplPath) && function_exists('imagecreatefromstring')) {
                    $rawImg = @file_get_contents($tplPath);
                    if ($rawImg !== false) {
                        $srcImg = @imagecreatefromstring($rawImg);
                        if ($srcImg !== false) {
                            $srcW = imagesx($srcImg);
                            $srcH = imagesy($srcImg);
                            $canvas = imagecreatetruecolor($width, $height);
                            imagealphablending($canvas, true);
                            imagesavealpha($canvas, true);
                            imagecopyresampled($canvas, $srcImg, 0, 0, 0, 0, $width, $height, $srcW, $srcH);
                            imagedestroy($srcImg);
                        }
                    }
                }
            }

            if ($canvas === null && function_exists('imagecreatetruecolor')) {
                $canvas = imagecreatetruecolor($width, $height);
                $bgWhite = imagecolorallocate($canvas, 255, 255, 255);
                $borderGreen = imagecolorallocate($canvas, 10, 127, 63);
                $goldAccent = imagecolorallocate($canvas, 202, 138, 4);
                imagefilledrectangle($canvas, 0, 0, $width, $height, $bgWhite);
                imagerectangle($canvas, 90, 90, $width - 90, $height - 90, $borderGreen);
                imagerectangle($canvas, 115, 115, $width - 115, $height - 115, $goldAccent);
            }

            if ($canvas !== null && function_exists('imagepng')) {
                $darkText = imagecolorallocate($canvas, 17, 24, 39);
                $greenText = imagecolorallocate($canvas, 10, 127, 63);
                $mutedText = imagecolorallocate($canvas, 75, 85, 99);

                // ค้นหาไฟล์ฟอนต์ภาษาไทยหากมีในโปรเจกต์
                $fontCandidates = [
                    $baseDir . '/public/fonts/THSarabunNew-Bold.ttf',
                    $baseDir . '/public/fonts/Sarabun-Bold.ttf',
                    $baseDir . '/storage/fonts/Sarabun-Bold.ttf',
                    'C:/Windows/Fonts/angsa.ttf',
                    'C:/Windows/Fonts/cordia.ttf',
                ];
                $ttfFont = '';
                foreach ($fontCandidates as $fc) {
                    if (is_file($fc)) {
                        $ttfFont = $fc;
                        break;
                    }
                }

                $drawCentered = static function ($img, int $size, int $y, int $color, string $text, string $fontPath): void {
                    if ($text === '') {
                        return;
                    }
                    if ($fontPath !== '' && function_exists('imagettftext')) {
                        $bbox = imagettfbbox($size, 0, $fontPath, $text);
                        if ($bbox !== false) {
                            $textW = abs($bbox[2] - $bbox[0]);
                            $x = (int) max(140, (imagesx($img) - $textW) / 2);
                            imagettftext($img, $size, 0, $x, $y, $color, $fontPath, $text);
                            return;
                        }
                    }
                    $fontId = 5;
                    $x = (int) max(140, (imagesx($img) - (strlen($text) * imagefontwidth($fontId))) / 2);
                    imagestring($img, $fontId, $x, $y, $text, $color);
                };

                $drawCentered($canvas, 72, 620, $greenText, 'CERTIFICATE OF COMPLETION', $ttfFont);
                $drawCentered($canvas, 54, 780, $mutedText, 'เกียรติบัตรฉบับนี้ให้ไว้เพื่อแสดงว่า', $ttfFont);
                $drawCentered($canvas, 92, 980, $darkText, $attendeeName !== '' ? $attendeeName : ('User #' . $userId), $ttfFont);
                $drawCentered($canvas, 56, 1180, $darkText, $courseTitle, $ttfFont);
                $metaLine = trim($batchNo . ($dateText !== '' ? '  ' . $dateText : ''));
                if ($metaLine !== '') {
                    $drawCentered($canvas, 44, 1320, $mutedText, $metaLine, $ttfFont);
                }

                imagepng($canvas, $absFile, 3);
                imagedestroy($canvas);
            }
        }

        // บันทึกสถานะและลิงก์รูปลงฐานข้อมูล (รองรับตาราง/คอลัมน์ที่มีอยู่จริง)
        $this->persistCertificateRecord($batchId, $courseId, $userId, $relFile, $imgUrl);

        return [
            'status'    => 'issued',
            'image_path' => $relFile,
            'image_url'  => $imgUrl,
        ];
    }

    private function persistCertificateRecord(int $batchId, int $courseId, int $userId, string $relFile, string $imgUrl): void
    {
        if ($userId <= 0 || $batchId <= 0) {
            return;
        }

        // 1) อัปเดตตาราง enrollments หากมีคอลัมน์สถานะหรือลิงก์ใบเซอร์
        try {
            $cols = $this->db()->fetchAll('SHOW COLUMNS FROM {prefix}enrollments');
            $colNames = array_column($cols, 'Field');
            $set = [];
            $params = [];

            foreach (['certificate_status', 'cert_status'] as $stCol) {
                if (in_array($stCol, $colNames, true)) {
                    $set[] = "`{$stCol}` = 'issued'";
                }
            }
            foreach (['certificate_url', 'certificate_image', 'cert_image_url', 'cert_file'] as $urlCol) {
                if (in_array($urlCol, $colNames, true)) {
                    $set[] = "`{$urlCol}` = ?";
                    $params[] = str_ends_with($urlCol, '_url') ? $imgUrl : $relFile;
                }
            }
            if (in_array('certificate_issued_at', $colNames, true)) {
                $set[] = "`certificate_issued_at` = NOW()";
            }

            if (!empty($set)) {
                $params[] = $userId;
                $params[] = $batchId;
                $this->db()->execute(
                    'UPDATE {prefix}enrollments SET ' . implode(', ', $set) . ' WHERE learner_user_id = ? AND batch_id = ?',
                    $params
                );
            }
        } catch (\Throwable) {
            // ข้ามหากโครงสร้างตารางไม่มีคอลัมน์เหล่านี้
        }

        // 2) อัปเดตตาราง order_attendees หากมีคอลัมน์ใบเซอร์
        try {
            $cols = $this->db()->fetchAll('SHOW COLUMNS FROM {prefix}order_attendees');
            $colNames = array_column($cols, 'Field');
            $set = [];
            $params = [];

            if (in_array('certificate_status', $colNames, true)) {
                $set[] = "`certificate_status` = 'issued'";
            }
            foreach (['certificate_url', 'certificate_image', 'cert_image_url', 'cert_file'] as $urlCol) {
                if (in_array($urlCol, $colNames, true)) {
                    $set[] = "`{$urlCol}` = ?";
                    $params[] = str_ends_with($urlCol, '_url') ? $imgUrl : $relFile;
                }
            }

            if (!empty($set) && in_array('user_id', $colNames, true)) {
                $params[] = $userId;
                $this->db()->execute(
                    'UPDATE {prefix}order_attendees SET ' . implode(', ', $set) . ' WHERE user_id = ?',
                    $params
                );
            }
        } catch (\Throwable) {
            // ข้ามหากโครงสร้างตารางไม่มีคอลัมน์เหล่านี้
        }

        // 3) บันทึกลงตาราง certificates หากมีอยู่แล้ว (อัปเดตเฉพาะแถวที่ยังไม่มีไฟล์รูปเพื่อคงข้อมูลเดิมไว้)
        try {
            $cols = $this->db()->fetchAll('SHOW COLUMNS FROM {prefix}certificates');
            $colNames = array_column($cols, 'Field');
            if (!empty($colNames) && in_array('user_id', $colNames, true) && in_array('batch_id', $colNames, true)) {
                $existing = $this->db()->fetch(
                    'SELECT * FROM {prefix}certificates WHERE user_id = ? AND batch_id = ? LIMIT 1',
                    [$userId, $batchId]
                );

                $fileCol = in_array('image_path', $colNames, true) ? 'image_path'
                    : (in_array('file_path', $colNames, true) ? 'file_path'
                    : (in_array('cert_image', $colNames, true) ? 'cert_image' : ''));
                $urlCol  = in_array('image_url', $colNames, true) ? 'image_url'
                    : (in_array('cert_url', $colNames, true) ? 'cert_url' : '');

                if (!$existing) {
                    $insertData = [
                        'user_id'  => $userId,
                        'batch_id' => $batchId,
                    ];
                    if (in_array('course_id', $colNames, true)) {
                        $insertData['course_id'] = $courseId;
                    }
                    if (in_array('status', $colNames, true)) {
                        $insertData['status'] = 'issued';
                    }
                    if ($fileCol !== '') {
                        $insertData[$fileCol] = $relFile;
                    }
                    if ($urlCol !== '') {
                        $insertData[$urlCol] = $imgUrl;
                    }
                    if (in_array('created_at', $colNames, true)) {
                        $insertData['created_at'] = date('Y-m-d H:i:s');
                    }
                    $this->db()->insert('certificates', $insertData);
                } else {
                    $currentFile = $fileCol !== '' ? trim((string)($existing[$fileCol] ?? '')) : '';
                    if ($currentFile === '') {
                        $updSet = [];
                        $updParams = [];
                        if (in_array('status', $colNames, true)) {
                            $updSet[] = "`status` = 'issued'";
                        }
                        if ($fileCol !== '') {
                            $updSet[] = "`{$fileCol}` = ?";
                            $updParams[] = $relFile;
                        }
                        if ($urlCol !== '') {
                            $updSet[] = "`{$urlCol}` = ?";
                            $updParams[] = $imgUrl;
                        }
                        if (!empty($updSet)) {
                            $updParams[] = (int)$existing['id'];
                            $this->db()->execute(
                                'UPDATE {prefix}certificates SET ' . implode(', ', $updSet) . ' WHERE id = ?',
                                $updParams
                            );
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // ข้ามหากยังไม่มีตาราง certificates
        }
    }

    public function success(string $id): string
    {
        return $this->view('LearningCenter::learner/evaluation-success', [
            'title' => 'ขอบคุณสำหรับการประเมิน'
        ]);
    }
}
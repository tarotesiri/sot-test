<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name : CourseController.php
 * Description : Course Controller (Supports video_mp4 [clip_vdo only] & document_pdf in topics_json + Draft Recovery + Permanent UID + Single Learn URL)
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 5.27.2-safe-draft-uid
 * ====================================================================
**/
declare(strict_types=1);

namespace Modules\Admin\Controllers;

use Modules\Admin\Models\CategoryAdminModel;
use Modules\Admin\Models\CourseAdminModel;
use Modules\Admin\Models\BatchAdminModel;
use Modules\Admin\Models\SettingAdminModel;
use Modules\Admin\Support\AdminHelper as H;
use Modules\Admin\Support\Uploader;
use PDO;
use RuntimeException;
use Throwable;

final class CourseController extends AdminBaseController
{
    private const PER_PAGE = 20;
    private const MAX_MP4_BYTES = 524288000; // 500 MB ต่อ 1 คลิป (ปรับตาม php.ini ได้)
    private const MAX_PDF_BYTES = 52428800;  // 50 MB ต่อ 1 ไฟล์ PDF
    private const DRAFT_SESSION_KEY = '_sot_batch_draft';

    private function admCourses(): CourseAdminModel { return new CourseAdminModel($this->db()); }
    private function admCategories(): CategoryAdminModel { return new CategoryAdminModel($this->db()); }
    private function admBatches(): BatchAdminModel { return new BatchAdminModel($this->db()); }
    private function admSettings(): SettingAdminModel { return new SettingAdminModel($this->db()); }

    private function pdoHandle(): ?PDO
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
        }
        return null;
    }

    private function tableName(string $name): string
    {
        if (method_exists(H::class, 'table')) {
            return (string)H::table($name);
        }
        $prefix = (defined('DB_PREFIX') && is_string(DB_PREFIX) && DB_PREFIX !== '')
            ? DB_PREFIX
            : 'sot_';
        return $prefix . ltrim($name, '_');
    }

    private function batchHasColumn(string $column): bool
    {
        static $cols = null;
        if ($cols === null) {
            $cols = [];
            $pdo = $this->pdoHandle();
            if ($pdo instanceof PDO) {
                try {
                    $tBatches = $this->tableName('course_batches');
                    foreach ($pdo->query("SHOW COLUMNS FROM `{$tBatches}`")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                        if (!empty($row['Field'])) {
                            $cols[(string)$row['Field']] = true;
                        }
                    }
                } catch (Throwable) {}
            }
        }
        return isset($cols[$column]);
    }

    private function iniSizeToBytes(string $val): int
    {
        $trimmed = trim($val);
        if ($trimmed === '') {
            return 0;
        }
        $last = strtolower(substr($trimmed, -1));
        $num = (float)$trimmed;
        return match ($last) {
            'g' => (int)round($num * 1024 * 1024 * 1024),
            'm' => (int)round($num * 1024 * 1024),
            'k' => (int)round($num * 1024),
            default => (int)round($num),
        };
    }

    private function saveBatchDraft(int $courseId, int $batchId, array $payload): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $key = $courseId . ':' . $batchId;
        $_SESSION[self::DRAFT_SESSION_KEY][$key] = [
            'saved_at' => time(),
            'data'     => $payload,
        ];
    }

    private function pullBatchDraft(int $courseId, int $batchId): ?array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            @session_start();
        }
        $key = $courseId . ':' . $batchId;
        $entry = $_SESSION[self::DRAFT_SESSION_KEY][$key] ?? null;
        unset($_SESSION[self::DRAFT_SESSION_KEY][$key]);
        if (!is_array($entry) || !is_array($entry['data'] ?? null)) {
            return null;
        }
        if ((time() - (int)($entry['saved_at'] ?? 0)) > 1800) {
            return null;
        }
        return $entry['data'];
    }

    private function buildTopicsJsonFromPost(array $post): string
    {
        $topicTitles = is_array($post['topic_title'] ?? null) ? $post['topic_title'] : [];
        $topicSummaries = is_array($post['topic_summary'] ?? null) ? $post['topic_summary'] : [];
        $topicsData = [];

        foreach ($topicTitles as $i => $rawTitle) {
            $tTitle = trim((string)$rawTitle);
            if ($tTitle === '') {
                continue;
            }
            $tSum = trim((string)($topicSummaries[$i] ?? ''));
            $lNames = is_array($post['lesson_title'][$i] ?? null) ? $post['lesson_title'][$i] : [];
            $lTypes = is_array($post['lesson_type'][$i] ?? null) ? $post['lesson_type'][$i] : [];
            $lDescs = is_array($post['lesson_desc'][$i] ?? null) ? $post['lesson_desc'][$i] : [];
            $lUids  = is_array($post['lesson_uid'][$i] ?? null) ? $post['lesson_uid'][$i] : [];
            $lessons = [];

            foreach ($lNames as $j => $rawLName) {
                $lName = trim((string)$rawLName);
                if ($lName === '') {
                    continue;
                }
                $uidVal = trim((string)($lUids[$j] ?? ''));
                if ($uidVal === '') {
                    $uidVal = bin2hex(random_bytes(8));
                }
                $lessons[] = [
                    'uid'         => $uidVal,
                    'title'       => $lName,
                    'type'        => (string)($lTypes[$j] ?? 'lesson') ?: 'lesson',
                    'description' => (string)($lDescs[$j] ?? ''),
                ];
            }

            $topicsData[] = [
                'title'   => $tTitle,
                'summary' => $tSum,
                'lessons' => $lessons,
            ];
        }

        return json_encode($topicsData, JSON_UNESCAPED_UNICODE) ?: '[]';
    }

    private function mergeDraftIntoBatch(array $batch, ?array $draft): array
    {
        if (!is_array($draft) || $draft === []) {
            return $batch;
        }
        $fields = [
            'batch_no', 'date_start', 'date_text', 'time_text', 'duration_text',
            'location_text', 'description', 'document_title', 'evaluation_id', 'survey_id',
            'price_type', 'payment_type', 'price_1', 'price_2', 'price_3', 'price_4',
            'status_1', 'status_2', 'status_3', 'status_4',
            'capacity_1', 'capacity_2', 'capacity_3', 'capacity_4',
            'remark', 'status', 'published_at',
        ];
        foreach ($fields as $f) {
            if (array_key_exists($f, $draft)) {
                $batch[$f] = $draft[$f];
            }
        }
        foreach (['limit_enabled_1', 'limit_enabled_2', 'limit_enabled_3', 'limit_enabled_4'] as $limKey) {
            if (array_key_exists($limKey, $draft)) {
                $batch[$limKey] = !empty($draft[$limKey]) ? 1 : 0;
            }
        }
        if (!empty($draft['topics_json']) && is_string($draft['topics_json'])) {
            $batch['topics_json'] = $draft['topics_json'];
        }
        $certSet = H::decodeJsonSafe($batch['cert_settings'] ?? '');
        if (!is_array($certSet)) {
            $certSet = ['name_x' => 100, 'name_y' => 200, 'date_x' => 100, 'date_y' => 300];
        }
        if (isset($draft['cert_name_x'])) { $certSet['name_x'] = (int)$draft['cert_name_x']; }
        if (isset($draft['cert_name_y'])) { $certSet['name_y'] = (int)$draft['cert_name_y']; }
        if (isset($draft['cert_date_x'])) { $certSet['date_x'] = (int)$draft['cert_date_x']; }
        if (isset($draft['cert_date_y'])) { $certSet['date_y'] = (int)$draft['cert_date_y']; }
        $batch['cert_settings'] = json_encode($certSet, JSON_UNESCAPED_UNICODE);

        return $batch;
    }

    private function masterEvaluationOptions(): array
    {
        $pdo = $this->pdoHandle();
        if (!$pdo instanceof PDO) {
            return [];
        }
        try {
            $tEval = $this->tableName('evaluations');
            $stmt = $pdo->query("SELECT id, code, title, eval_type, is_active FROM `{$tEval}` ORDER BY is_active DESC, id DESC");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
            return is_array($rows) ? $rows : [];
        } catch (Throwable) {
            return [];
        }
    }

    private function admEditable(string $id): array
    {
        $course = ctype_digit($id) ? $this->admCourses()->find((int) $id) : null;
        if ($course === null || ($course['status'] ?? '') === 'trashed') {
            H::flash('error', 'ไม่พบหลักสูตร');
            H::redirect('admin/courses');
        }
        return $course;
    }

    private function isClipVdoCourse(array $course): bool
    {
        return (string)($course['type'] ?? '') === 'clip_vdo';
    }

    public function batchLearnUrl(int $courseId, int $batchId, string $itemUid = ''): string
    {
        $baseUrl = H::url('learn/batch/' . $courseId . '/' . $batchId);
        if ($itemUid !== '') {
            $sep = str_contains($baseUrl, '?') ? '&' : '?';
            return $baseUrl . $sep . 'item=' . urlencode($itemUid);
        }
        return $baseUrl;
    }

    public function index(): string
    {
        $this->admGuard();
        $filters = ['q' => H::query('q'), 'status' => H::query('status')];
        $m = $this->admCourses();
        return $this->admPage('courses/index', [
            'result' => $m->paginate($filters, max(1, H::inInt('page', 1)), self::PER_PAGE),
            'filters' => $filters,
            'counts' => $m->statusCounts(),
        ], 'จัดการหลักสูตร', 'courses');
    }

    public function create(): string
    {
        $this->admGuard();
        $form = H::pullForm();
        return $this->admPage('courses/form', [
            'course' => [
                'id' => 0, 
                'title' => '', 
                'slug' => '', 
                'type' => 'live_online', 
                'summary' => '', 
                'status' => 'draft', 
                'cover_image' => '',
                'category_ids' => '[]',
                'published_at' => date('Y-m-d H:i:s')
            ],
            'isNew' => true, 'old' => $form['old'], 'errors' => $form['errors'], 'categories' => $this->admCategories()->options(),
        ], 'เพิ่มหลักสูตร', 'course_new');
    }

    public function store(): void
    {
        $this->admGuard();
        [$data, $errors] = $this->admCollect(0, null);
        if ($errors !== []) {
            H::keepForm(H::post(), $errors);
            H::flash('error', 'กรุณาตรวจสอบข้อมูล');
            H::redirect('admin/courses/create');
        }
        $id = $this->admCourses()->create($data, []);
        H::flash('success', 'บันทึกสำเร็จ: เพิ่มหลักสูตรใหม่เรียบร้อยแล้ว');
        H::redirect('admin/courses/' . $id . '/edit');
    }

    public function edit(string $id): string
    {
        $this->admGuard();
        $course = $this->admEditable($id);
        $form = H::pullForm();
        return $this->admPage('courses/form', [
            'course' => $course, 'isNew' => false, 'old' => $form['old'], 'errors' => $form['errors'],
            'categories' => $this->admCategories()->options(), 'batches' => $this->admBatches()->items((int)$course['id']),
        ], 'แก้ไขหลักสูตร', 'courses');
    }

    public function update(string $id): void
    {
        $this->admGuard();
        $course = $this->admEditable($id);
        $cid = (int) $course['id'];
        [$data, $errors] = $this->admCollect($cid, $course);
        if ($errors !== []) {
            H::keepForm(H::post(), $errors);
            H::flash('error', 'กรุณาตรวจสอบข้อมูล');
            H::redirect('admin/courses/' . $cid . '/edit');
        }
        $this->admCourses()->update($cid, $data, []);
        H::flash('success', 'บันทึกสำเร็จ: อัปเดตข้อมูลหลักสูตรเรียบร้อยแล้ว');
        H::redirect('admin/courses/' . $cid . '/edit');
    }

    public function trash(string $id): void
    {
        $this->admGuard();
        if (ctype_digit($id)) { $this->admCourses()->trash((int)$id); }
        H::flash('success', 'ย้ายไปถังขยะแล้ว');
        H::redirect('admin/courses');
    }

    public function restore(string $id): void
    {
        $this->admGuard();
        if (ctype_digit($id)) { $this->admCourses()->restore((int)$id); }
        H::flash('success', 'กู้คืนแล้ว');
        H::redirect('admin/trash');
    }

    public function destroy(string $id): void
    {
        $this->admGuard();
        if (H::in('confirm') === '1' && ctype_digit($id)) { $this->admCourses()->forceDelete((int)$id); }
        H::flash('success', 'ลบถาวรแล้ว');
        H::redirect('admin/trash');
    }

    /* ======================== จัดการรุ่น (Batches) ======================== */
    public function createBatch(string $id): string
    {
        $this->admGuard();
        $course = $this->admEditable($id);
        $batch = $this->defaultBatch();
        $settings = $this->admSettings();
        
        $defaultPaymentDays = (int) $settings->get('default_payment_days', '20');
        $certSet = [
            'name_x' => 100, 'name_y' => 200, 'date_x' => 100, 'date_y' => 300,
        ];
        $batch['cert_settings'] = json_encode($certSet);
        $batch['published_at'] = date('Y-m-d H:i:s');
        $batch = $this->mergeDraftIntoBatch($batch, $this->pullBatchDraft((int)$course['id'], 0));

        return $this->admPage('courses/batch_form', [
            'course' => $course,
            'batch' => $batch,
            'isNew' => true,
            'isClipVdo' => $this->isClipVdoCourse($course),
            'defaultPaymentDays' => $defaultPaymentDays,
            'masterEvaluations' => $this->masterEvaluationOptions(),
        ], 'เพิ่มรุ่นอบรม', 'courses');
    }

    public function editBatch(string $id, string $bid): string
    {
        $this->admGuard();
        $course = $this->admEditable($id);
        $batch = ctype_digit($bid) ? $this->admBatches()->find((int)$bid, (int)$course['id']) : null;
        if (!$batch) { H::flash('error', 'ไม่พบรุ่นอบรม'); H::redirect('admin/courses/' . $course['id'] . '/edit'); }
        
        $batch = $this->mergeDraftIntoBatch($batch, $this->pullBatchDraft((int)$course['id'], (int)$batch['id']));
        $settings = $this->admSettings();
        $defaultPaymentDays = (int) $settings->get('default_payment_days', '20');

        return $this->admPage('courses/batch_form', [
            'course' => $course,
            'batch' => $batch,
            'isNew' => false,
            'isClipVdo' => $this->isClipVdoCourse($course),
            'defaultPaymentDays' => $defaultPaymentDays,
            'masterEvaluations' => $this->masterEvaluationOptions(),
        ], 'แก้ไขรุ่นอบรม', 'courses');
    }

    public function storeBatch(string $id): void
    {
        $this->admGuard();
        $course = $this->admEditable($id);
        $cid = (int) $course['id'];
        $redirectUrl = 'admin/courses/' . $cid . '/batches/create';

        $postMax = $this->iniSizeToBytes((string)ini_get('post_max_size'));
        $contentLen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($postMax > 0 && $contentLen > $postMax) {
            H::flash('error', 'ขนาดข้อมูลที่ส่งเกินลิมิต post_max_size ของเซิร์ฟเวอร์ (' . ini_get('post_max_size') . ') กรุณาเพิ่มค่าใน php.ini');
            H::redirect($redirectUrl);
        }

        [$data, $errors] = $this->admCollectBatch(null, $cid, $this->isClipVdoCourse($course));
        if ($errors !== []) {
            $draft = $data;
            $draft['cert_name_x'] = H::inInt('cert_name_x');
            $draft['cert_name_y'] = H::inInt('cert_name_y');
            $draft['cert_date_x'] = H::inInt('cert_date_x');
            $draft['cert_date_y'] = H::inInt('cert_date_y');
            $this->saveBatchDraft($cid, 0, $draft);
            foreach ($errors as $e) { H::flash('error', $e); }
            H::redirect($redirectUrl);
        }

        try {
            $data['course_id'] = $cid;
            $this->admBatches()->create($data);
        } catch (Throwable $e) {
            $this->saveBatchDraft($cid, 0, $data);
            H::flash('error', 'บันทึกรุ่นไม่สำเร็จ: ' . $e->getMessage());
            H::redirect($redirectUrl);
        }

        H::flash('success', 'บันทึกสำเร็จ: เพิ่มรุ่นอบรมเรียบร้อยแล้ว');
        H::redirect('admin/courses/' . $cid . '/edit');
    }

    public function updateBatch(string $id, string $bid): void
    {
        $this->admGuard();
        $course = $this->admEditable($id);
        $cid = (int) $course['id'];
        $bId = ctype_digit($bid) ? (int)$bid : 0;
        $oldBatch = $this->admBatches()->find($bId, $cid);
        if (!$oldBatch) { H::flash('error', 'ไม่พบรุ่นอบรม'); H::redirect('admin/courses/' . $cid . '/edit'); }

        $redirectUrl = 'admin/courses/' . $cid . '/batches/' . $bId . '/edit';
        $postMax = $this->iniSizeToBytes((string)ini_get('post_max_size'));
        $contentLen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($postMax > 0 && $contentLen > $postMax) {
            $draft = $_POST;
            $draft['topics_json'] = $this->buildTopicsJsonFromPost($_POST);
            $this->saveBatchDraft($cid, $bId, $draft);
            H::flash('error', 'ขนาดข้อมูลที่ส่งเกินลิมิต post_max_size (' . ini_get('post_max_size') . ') ระบบเก็บข้อมูลร่างไว้ให้แล้ว กรุณาเพิ่มค่าใน php.ini แล้วกดบันทึกอีกครั้ง');
            H::redirect($redirectUrl);
        }

        [$data, $errors] = $this->admCollectBatch($oldBatch, $cid, $this->isClipVdoCourse($course));
        if ($errors !== []) {
            $draft = $data;
            $draft['cert_name_x'] = H::inInt('cert_name_x');
            $draft['cert_name_y'] = H::inInt('cert_name_y');
            $draft['cert_date_x'] = H::inInt('cert_date_x');
            $draft['cert_date_y'] = H::inInt('cert_date_y');
            $this->saveBatchDraft($cid, $bId, $draft);
            foreach ($errors as $e) { H::flash('error', $e); }
            H::redirect($redirectUrl);
        }

        try {
            $this->admBatches()->update($bId, $data);
        } catch (Throwable $e) {
            $this->saveBatchDraft($cid, $bId, $data);
            H::flash('error', 'อัปเดตรุ่นไม่สำเร็จ: ' . $e->getMessage());
            H::redirect($redirectUrl);
        }

        H::flash('success', 'บันทึกสำเร็จ: อัปเดตข้อมูลรุ่นอบรมเรียบร้อยแล้ว');
        H::redirect('admin/courses/' . $cid . '/edit');
    }

    public function copyBatch(string $id, string $bid): void
    {
        $this->admGuard();
        $cid = (int) $this->admEditable($id)['id'];
        $bId = ctype_digit($bid) ? (int)$bid : 0;
        $oldBatch = $this->admBatches()->find($bId, $cid);
        if (!$oldBatch) { 
            H::flash('error', 'ไม่พบรุ่นอบรมที่ต้องการคัดลอก'); 
            H::redirect('admin/courses/' . $cid . '/edit'); 
        }

        $newData = $oldBatch;
        unset($newData['id'], $newData['created_at'], $newData['updated_at']);
        $newData['batch_no'] = $oldBatch['batch_no'] . ' (คัดลอก)';
        $newData['brochure_image'] = null;
        $newData['gallery_images'] = null;
        $newData['document_file'] = null;
        $newData['document_title'] = null;
        $newData['cert_template'] = null;
        $newData['published_at'] = date('Y-m-d H:i:s');

        $topics = H::decodeJsonSafe($oldBatch['topics_json'] ?? '');
        foreach ($topics as &$top) {
            if (!is_array($top)) continue;
            foreach (($top['lessons'] ?? []) as &$les) {
                if (!is_array($les)) continue;
                // สร้าง UID ใหม่ให้ทุกรายการ (รวมถึงแบบทดสอบ) เพื่อไม่ให้ซ้ำกับรุ่นเดิม
                $les['uid'] = bin2hex(random_bytes(8));

                $lType = (string)($les['type'] ?? '');
                if (in_array($lType, ['video_mp4', 'document_pdf'], true)) {
                    $cfg = $this->decodeLessonConfig($les['description'] ?? '');
                    $cfg['file_path'] = '';
                    $cfg['file_name'] = '';
                    $cfg['file_size'] = 0;
                    $les['description'] = json_encode($cfg, JSON_UNESCAPED_UNICODE);
                }
            }
            unset($les);
        }
        unset($top);
        $newData['topics_json'] = json_encode($topics, JSON_UNESCAPED_UNICODE);

        $this->admBatches()->create($newData);
        H::flash('success', 'บันทึกสำเร็จ: คัดลอกรุ่นอบรมและสร้าง UID ใหม่เรียบร้อยแล้ว');
        H::redirect('admin/courses/' . $cid . '/edit');
    }

    public function deleteBatch(string $id, string $bid): void
    {
        $this->admGuard();
        $cid = (int) $this->admEditable($id)['id'];
        if (ctype_digit($bid)) {
            $oldBatch = $this->admBatches()->find((int)$bid, $cid);
            if ($oldBatch) {
                Uploader::delete($oldBatch['brochure_image'] ?? null);
                Uploader::delete($oldBatch['cert_template'] ?? null);
                Uploader::delete($oldBatch['document_file'] ?? null);
                $this->deleteMediaFilesFromTopics($oldBatch['topics_json'] ?? '');
            }
            $this->admBatches()->delete((int)$bid);
        }
        H::flash('success', 'ลบรุ่นอบรมแล้ว');
        H::redirect('admin/courses/' . $cid . '/edit');
    }

    private function admCollect(int $exceptId, mixed $oldCourse): array
    {
        $m = $this->admCourses();
        $errors = [];
        $title = H::in('title', 250);
        $slugIn = H::in('slug', 250);
        $type = H::in('type');
        $status = H::in('status');
        $categoryIds = H::inArray('category_ids');
        $publishedAt = H::in('published_at');

        if ($title === '') { $errors['title'] = 'กรุณากรอกชื่อหลักสูตร'; }

        if ($slugIn !== '') {
            $slug = H::slugify($slugIn, 240);
        } elseif (is_array($oldCourse) && !empty($oldCourse['slug'])) {
            $slug = $oldCourse['slug'];
        } else {
            $slug = $m->uniqueSlug(H::slugify($title, 200) ?: 'course', $exceptId);
        }

        $cover = is_array($oldCourse) ? ($oldCourse['cover_image'] ?? '') : '';
        if (H::in('remove_cover') === '1') {
            Uploader::delete($cover);
            $cover = '';
        }

        try {
            if (isset($_FILES['cover_img']) && $_FILES['cover_img']['error'] === UPLOAD_ERR_OK) {
                if ($cover) { Uploader::delete($cover); }
                $cover = Uploader::upload($_FILES['cover_img'], 'courses/covers', 5242880, ['jpg', 'png', 'webp']);
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $data = [
            'title' => $title,
            'slug' => $slug,
            'category_id' => !empty($categoryIds) ? (int)$categoryIds[0] : null,
            'category_ids' => json_encode($categoryIds),
            'type' => (is_array($oldCourse) && !empty($oldCourse['type'])) ? $oldCourse['type'] : ($type ?: 'live_online'),
            'summary' => H::in('summary'),
            'description' => H::in('description'),
            'cover_image' => $cover !== '' ? $cover : null,
            'status' => $status ?: 'draft',
            'published_at' => $publishedAt !== '' ? date('Y-m-d H:i:s', strtotime($publishedAt)) : date('Y-m-d H:i:s'),
        ];
        return [$data, $errors];
    }

    private function defaultBatch(): array
    {
        return [
            'id' => 0, 'batch_no' => 'รุ่นที่ 1', 'date_start' => null, 'date_text' => '', 'time_text' => '', 'duration_text' => '',
            'location_text' => '', 'description' => '', 'topics_json' => '', 'brochure_image' => '', 'gallery_images' => '',
            'document_file' => '', 'document_title' => '', 'evaluation_id' => 0, 'survey_id' => 0,
            'cert_template' => '', 'cert_settings' => '', 'price_type' => 'member_split', 'payment_type' => 'single',
            'price_1' => 0, 'price_2' => 0, 'price_3' => 0, 'price_4' => 0,
            'status_1' => 'open', 'status_2' => 'open', 'status_3' => 'open', 'status_4' => 'open',
            'limit_enabled_1' => 0, 'limit_enabled_2' => 0, 'limit_enabled_3' => 0, 'limit_enabled_4' => 0,
            'capacity_1' => 0, 'capacity_2' => 0, 'capacity_3' => 0, 'capacity_4' => 0, 'remark' => '', 'status' => 'open',
        ];
    }

    private function decodeLessonConfig(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && trim($raw) !== '') {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                return $dec;
            }
        }
        return [];
    }

    private function collectExistingMediaPaths(mixed $topicsJson): array
    {
        $paths = [];
        foreach (H::decodeJsonSafe($topicsJson) as $top) {
            if (!is_array($top)) continue;
            foreach (($top['lessons'] ?? []) as $les) {
                if (!is_array($les)) continue;
                $cfg = $this->decodeLessonConfig($les['description'] ?? '');
                $fp = trim((string)($cfg['file_path'] ?? ''));
                if ($fp !== '') {
                    $paths[$fp] = true;
                }
            }
        }
        return $paths;
    }

    private function deleteMediaFilesFromTopics(mixed $topicsJson): void
    {
        foreach (array_keys($this->collectExistingMediaPaths($topicsJson)) as $fp) {
            Uploader::delete($fp);
        }
    }

    private function extractLessonUploadedFile(int $tIdx, int $lIdx): ?array
    {
        if (!isset($_FILES['lesson_media_file']) || !is_array($_FILES['lesson_media_file']['name'] ?? null)) {
            return null;
        }
        $err = $_FILES['lesson_media_file']['error'][$tIdx][$lIdx] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return [
            'name'     => (string)($_FILES['lesson_media_file']['name'][$tIdx][$lIdx] ?? ''),
            'type'     => (string)($_FILES['lesson_media_file']['type'][$tIdx][$lIdx] ?? ''),
            'tmp_name' => (string)($_FILES['lesson_media_file']['tmp_name'][$tIdx][$lIdx] ?? ''),
            'error'    => (int)$err,
            'size'     => (int)($_FILES['lesson_media_file']['size'][$tIdx][$lIdx] ?? 0),
        ];
    }

    private function admCollectBatch(?array $old, int $courseId = 0, bool $isClipVdo = false): array
    {
        $errors = [];
        $batchNo = H::in('batch_no', 100);
        if ($batchNo === '') { $errors[] = 'กรุณาระบุชื่อรุ่น'; }

        $priceType = H::in('price_type');
        $paymentType = H::in('payment_type');

        $p1 = H::inFloat('price_1');
        $p2 = H::inFloat('price_2');
        $p3 = H::inFloat('price_3');
        $p4 = H::inFloat('price_4');
        $publishedAt = H::in('published_at');

        $selectedEvalId = H::inInt('evaluation_id');
        if ($selectedEvalId <= 0) {
            $selectedEvalId = H::inInt('master_evaluation_id');
        }
        if ($selectedEvalId <= 0) {
            $selectedEvalId = H::inInt('survey_id');
        }

        $brochure = $old['brochure_image'] ?? '';
        if (H::in('remove_brochure') === '1') { Uploader::delete($brochure); $brochure = ''; }

        $docFile = $old['document_file'] ?? '';
        if (H::in('remove_doc') === '1') { Uploader::delete($docFile); $docFile = ''; }

        $certTemp = $old['cert_template'] ?? '';
        if (H::in('remove_cert') === '1') { Uploader::delete($certTemp); $certTemp = ''; }

        try {
            if (isset($_FILES['brochure_img']) && $_FILES['brochure_img']['error'] === UPLOAD_ERR_OK) {
                if ($brochure) { Uploader::delete($brochure); }
                $brochure = Uploader::upload($_FILES['brochure_img'], 'courses/brochures', 5242880, ['jpg', 'png', 'webp', 'pdf']);
            }
            if (isset($_FILES['doc_file']) && $_FILES['doc_file']['error'] === UPLOAD_ERR_OK) {
                if ($docFile) { Uploader::delete($docFile); }
                $docFile = Uploader::upload($_FILES['doc_file'], 'courses/docs', 20971520, ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'zip']);
            }
            if (isset($_FILES['cert_file']) && $_FILES['cert_file']['error'] === UPLOAD_ERR_OK) {
                if ($certTemp) { Uploader::delete($certTemp); }
                $certTemp = Uploader::upload($_FILES['cert_file'], 'courses/certs', 10485760, ['jpg', 'png', 'webp', 'pdf']);
            }
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }

        $existingGalleries = [];
        if ($old && !empty($old['gallery_images'])) {
            $existingGalleries = H::decodeJsonSafe($old['gallery_images']);
        }
        $removeGalleryImages = H::inArray('remove_gallery');
        $galleries = [];
        foreach ($existingGalleries as $gImg) {
            if (in_array($gImg, $removeGalleryImages, true)) {
                Uploader::delete($gImg);
            } else {
                $galleries[] = $gImg;
            }
        }

        if (isset($_FILES['gallery_imgs'])) {
            $files = $_FILES['gallery_imgs'];
            for ($i = 0; $i < count($files['name'] ?? []); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    try {
                        $singleFile = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                        $galleries[] = Uploader::upload($singleFile, 'courses/gallery', 5242880, ['jpg', 'png', 'webp']);
                    } catch (Throwable) {}
                }
            }
        }

        $oldMediaMap = $this->collectExistingMediaPaths($old['topics_json'] ?? '');
        $keptMediaMap = [];

        $topicTitles = H::inArray('topic_title');
        $topicSummaries = H::inArray('topic_summary');
        $topicsData = [];
        $subDirBase = 'courses/lessons/c' . max(0, $courseId);

        for ($i = 0; $i < count($topicTitles); $i++) {
            $tTitle = trim((string)($topicTitles[$i] ?? ''));
            if ($tTitle === '') {
                continue;
            }
            $tSum = trim((string)($topicSummaries[$i] ?? ''));
            $lNames = $_POST['lesson_title'][$i] ?? [];
            $lTypes = $_POST['lesson_type'][$i] ?? [];
            $lDescs = $_POST['lesson_desc'][$i] ?? [];
            $lUids  = $_POST['lesson_uid'][$i] ?? [];
            $lessons = [];

            for ($j = 0; $j < count($lNames); $j++) {
                $lName = trim((string)($lNames[$j] ?? ''));
                if ($lName === '') {
                    continue;
                }
                $lType = (string)($lTypes[$j] ?? 'lesson');
                $rawDesc = (string)($lDescs[$j] ?? '');
                $uploadFile = $this->extractLessonUploadedFile((int)$i, (int)$j);

                // คง UID ถาวรของบทเรียนและแบบทดสอบ (ไม่เจนใหม่ตอนบันทึกซ้ำ)
                $submittedUid = trim((string)($lUids[$j] ?? ''));
                $existingUid = '';
                
                if ($submittedUid !== '') {
                    $existingUid = $submittedUid;
                } elseif ($old && !empty($old['topics_json'])) {
                    $oldTopics = H::decodeJsonSafe($old['topics_json']);
                    foreach ($oldTopics as $oTop) {
                        foreach ($oTop['lessons'] ?? [] as $oLes) {
                            if (($oLes['title'] ?? '') === $lName && ($oLes['type'] ?? '') === $lType) {
                                $existingUid = (string)($oLes['uid'] ?? '');
                                break 2;
                            }
                        }
                    }
                }
                if ($existingUid === '') {
                    $existingUid = bin2hex(random_bytes(8));
                }

                if ($lType === 'video_mp4' && !$isClipVdo) {
                    $errors[] = 'บทเรียนคลิปวิดีโอ (.mp4) ใช้ได้เฉพาะหลักสูตรประเภท clip_vdo เท่านั้น';
                    continue;
                }

                if (($lType === 'video_mp4' && $isClipVdo) || $lType === 'document_pdf') {
                    $cfg = $this->decodeLessonConfig($rawDesc);
                    $existingPath = trim((string)($cfg['file_path'] ?? ''));
                    $existingName = trim((string)($cfg['file_name'] ?? ''));
                    $existingSize = (int)($cfg['file_size'] ?? 0);

                    if ($uploadFile !== null) {
                        if ($uploadFile['error'] !== UPLOAD_ERR_OK) {
                            $errors[] = 'อัปโหลดไฟล์บทเรียน "' . $lName . '" ไม่สำเร็จ (รหัสข้อผิดพลาด ' . $uploadFile['error'] . ')';
                        } else {
                            $ext = strtolower(pathinfo($uploadFile['name'], PATHINFO_EXTENSION));
                            try {
                                if ($lType === 'video_mp4') {
                                    if ($ext !== 'mp4') {
                                        throw new RuntimeException('บทเรียนคลิปวิดีโอ "' . $lName . '" รองรับเฉพาะไฟล์ .mp4 เท่านั้น');
                                    }
                                    $savedPath = Uploader::upload($uploadFile, $subDirBase . '/mp4', self::MAX_MP4_BYTES, ['mp4']);
                                } else {
                                    if ($ext !== 'pdf') {
                                        throw new RuntimeException('บทเรียนเอกสาร "' . $lName . '" รองรับเฉพาะไฟล์ .pdf เท่านั้น');
                                    }
                                    $savedPath = Uploader::upload($uploadFile, $subDirBase . '/pdf', self::MAX_PDF_BYTES, ['pdf']);
                                }

                                if ($existingPath !== '' && $existingPath !== $savedPath) {
                                    Uploader::delete($existingPath);
                                }
                                $existingPath = $savedPath;
                                $existingName = basename((string)$uploadFile['name']);
                                $existingSize = (int)($uploadFile['size'] ?? 0);
                            } catch (Throwable $e) {
                                $errors[] = $e->getMessage();
                            }
                        }
                    }

                    if ($existingPath !== '') {
                        $keptMediaMap[$existingPath] = true;
                    }

                    $normalizedCfg = $lType === 'video_mp4'
                        ? [
                            'file_path'     => $existingPath,
                            'file_name'     => $existingName,
                            'file_size'     => $existingSize,
                            'duration_sec'  => max(0, (int)($cfg['duration_sec'] ?? 0)),
                            'min_watch_pct' => min(100, max(1, (int)($cfg['min_watch_pct'] ?? 95))),
                        ]
                        : [
                            'file_path'          => $existingPath,
                            'file_name'          => $existingName,
                            'file_size'          => $existingSize,
                            'require_scroll_end' => !empty($cfg['require_scroll_end']) ? 1 : 1,
                            'require_confirm'    => !empty($cfg['require_confirm']) ? 1 : 1,
                        ];

                    $lessons[] = [
                        'uid'         => $existingUid,
                        'title'       => $lName,
                        'type'        => $lType,
                        'description' => json_encode($normalizedCfg, JSON_UNESCAPED_UNICODE),
                    ];
                } else {
                    $lessons[] = [
                        'uid'         => $existingUid,
                        'title'       => $lName,
                        'type'        => $lType !== '' ? $lType : 'lesson',
                        'description' => $rawDesc,
                    ];
                }
            }

            $topicsData[] = ['title' => $tTitle, 'summary' => $tSum, 'lessons' => $lessons];
        }

        if ($errors === []) {
            foreach (array_keys($oldMediaMap) as $oldPath) {
                if (!isset($keptMediaMap[$oldPath])) {
                    Uploader::delete($oldPath);
                }
            }
        }

        $certSettings = [
            'name_x' => H::inInt('cert_name_x'),
            'name_y' => H::inInt('cert_name_y'),
            'date_x' => H::inInt('cert_date_x'),
            'date_y' => H::inInt('cert_date_y'),
        ];
        
        $dateStartRaw = H::in('date_start', 20);
        $dateStart = null;
        if ($dateStartRaw !== '') {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $dateStartRaw);
            if ($dt && $dt->format('Y-m-d') === $dateStartRaw) {
                $dateStart = $dateStartRaw;
            } else {
                $errors[] = 'รูปแบบวันที่เริ่มอบรมวันแรกไม่ถูกต้อง';
            }
        }

        $data = [
            'batch_no' => $batchNo,
            'date_start' => $dateStart,
            'date_text' => H::in('date_text', 255) ?: null,
            'time_text' => H::in('time_text', 150) ?: null,
            'duration_text' => H::in('duration_text', 150) ?: null,
            'location_text' => H::in('location_text', 255) ?: null,
            'description' => H::in('description'),
            'topics_json' => json_encode($topicsData, JSON_UNESCAPED_UNICODE),
            'brochure_image' => $brochure !== '' ? $brochure : null,
            'gallery_images' => json_encode($galleries),
            'document_file' => $docFile !== '' ? $docFile : null,
            'document_title' => H::in('document_title', 255) ?: null,
            'cert_template' => $certTemp !== '' ? $certTemp : null,
            'cert_settings' => json_encode($certSettings),
            'price_type' => $priceType,
            'payment_type' => $paymentType,
            'price_1' => $p1,
            'price_2' => $priceType === 'member_split' ? $p2 : 0.00,
            'price_3' => $paymentType === 'days_before' ? $p3 : 0.00,
            'price_4' => ($priceType === 'member_split' && $paymentType === 'days_before') ? $p4 : 0.00,
            'status_1' => H::in('status_1') ?: 'open',
            'status_2' => H::in('status_2') ?: 'open',
            'status_3' => H::in('status_3') ?: 'open',
            'status_4' => H::in('status_4') ?: 'open',
            'limit_enabled_1' => H::inInt('limit_enabled_1'),
            'limit_enabled_2' => H::inInt('limit_enabled_2'),
            'limit_enabled_3' => H::inInt('limit_enabled_3'),
            'limit_enabled_4' => H::inInt('limit_enabled_4'),
            'capacity_1' => H::inInt('capacity_1'),
            'capacity_2' => H::inInt('capacity_2'),
            'capacity_3' => H::inInt('capacity_3'),
            'capacity_4' => H::inInt('capacity_4'),
            'remark' => H::in('remark') ?: null,
            'status' => H::in('status') ?: 'open',
            'published_at' => $publishedAt !== '' ? date('Y-m-d H:i:s', strtotime($publishedAt)) : date('Y-m-d H:i:s'),
        ];

        if ($this->batchHasColumn('evaluation_id')) {
            $data['evaluation_id'] = $selectedEvalId;
        }
        if ($this->batchHasColumn('survey_id')) {
            $data['survey_id'] = $selectedEvalId;
        }

        return [$data, $errors];
    }
    
    public function batches(): string
    {
        $this->admGuard();
        $filters = [
            'q'      => H::query('q'),
            'status' => H::query('status'),
        ];
        $items = $this->admBatches()->allItems($filters['q'], $filters['status']);

        return $this->admPage('courses/batches', [
            'batches' => $items,
            'filters' => $filters,
        ], 'หลักสูตร/รุ่นที่จัดอบรม', 'batches');
    }
}
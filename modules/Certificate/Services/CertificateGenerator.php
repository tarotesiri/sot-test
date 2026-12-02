<?php
/**
 *  ============================================================================
 *    Project Name : SIAM Online Training
 *    File Name : CertificateGenerator.php
 *    Description : บริการสร้างภาพใบเซอร์ (ดึงพิกัด X,Y จาก cert_settings ของ Batch)
 * ============================================================================
 *    Author : TaRote SiRi
 *    Email : *******.***@*****.***
 *    Created Date : 2026-12-01
 *    Version : 1.0.0
 *    License : Proprietary (ใช้ภายในองค์กร ********* เท่านั้น)
 * ============================================================================
**/
declare(strict_types=1);

namespace Modules\Certificate\Services;

class CertificateGenerator
{
    public function render(array $data): string
    {
        $scale = (int) setting('default_cert_image_scale', 2);
        $bgPath = BASE_PATH . '/public/uploads/' . ltrim($data['template_path'], '/');
        
        $ext = strtolower(pathinfo($bgPath, PATHINFO_EXTENSION));
        $src = ($ext === 'png') ? @imagecreatefrompng($bgPath) : @imagecreatefromjpeg($bgPath);
        
        if (!$src) {
            throw new \RuntimeException("ไม่พบไฟล์พื้นหลัง หรืออ่านไฟล์ไม่ได้: {$bgPath}");
        }

        $w = imagesx($src) * $scale;
        $h = imagesy($src) * $scale;
        
        $img = imagecreatetruecolor($w, $h);
        imagealphablending($img, true);
        imagecopyresampled($img, $src, 0,0,0,0, $w,$h, imagesx($src),imagesy($src));
        
        $fontPath = BASE_PATH . '/public/uploads/fonts/Sarabun-Regular.ttf';
        
        // ถอดรหัส JSON cert_settings จาก Batch (ถ้ามี)
        $layout = [];
        if (!empty($data['cert_settings'])) {
            $layout = json_decode($data['cert_settings'], true) ?: [];
        }

        // ดึงพิกัด (ถ้าใน Batch ไม่มี ให้ใช้ค่า Default จาก Settings กลาง)
        $nameX = $layout['name_x'] ?? (int) setting('default_cert_name_x', 450);
        $nameY = $layout['name_y'] ?? (int) setting('default_cert_name_y', 450);
        $dateX = $layout['date_x'] ?? (int) setting('default_cert_date_x', 440);
        $dateY = $layout['date_y'] ?? (int) setting('default_cert_date_y', 1175);
        
        $noX = (int) setting('default_cert_no_x', 440);
        $noY = (int) setting('default_cert_no_y', 1200);

        $fields = [
            'student_name' => [
                'x' => $nameX, 
                'y' => $nameY, 
                'size' => (int) setting('default_cert_font_size_name', 48), 
                'color' => '#000000'
            ],
            'issue_date' => [
                'x' => $dateX, 
                'y' => $dateY, 
                'size' => (int) setting('default_cert_font_size_date', 24), 
                'color' => '#333333'
            ],
            'certificate_no' => [
                'x' => $noX, 
                'y' => $noY, 
                'size' => (int) setting('default_cert_font_size_no', 24), 
                'color' => '#333333'
            ]
        ];

        foreach ($fields as $key => $conf) {
            $text = $data[$key] ?? '';
            if ($key === 'issue_date') {
                $text = function_exists('thai_date') ? thai_date($text) : $text;
            }
            
            $rgb = $this->hexToRgb($conf['color']);
            $color = imagecolorallocate($img, $rgb[0], $rgb[1], $rgb[2]);
            
            imagettftext(
                $img,
                $conf['size'] * $scale,
                0,
                $conf['x'] * $scale,
                $conf['y'] * $scale,
                $color,
                $fontPath,
                $text
            );
        }

        $dir = BASE_PATH . '/public/uploads/certificates/' . date('Y') . '/';
        if (!is_dir($dir)) mkdir($dir, 0777, true);
        
        $fileName = $data['certificate_no'] . '.png';
        $filePath = 'uploads/certificates/' . date('Y') . '/' . $fileName;
        
        imagepng($img, BASE_PATH . '/public/' . $filePath, 9);
        imagedestroy($img);
        imagedestroy($src);

        return $filePath;
    }

    private function hexToRgb(string $hex): array {
        $hex = ltrim($hex, '#');
        if (strlen($hex) == 3) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        return [hexdec(substr($hex,0,2)), hexdec(substr($hex,2,2)), hexdec(substr($hex,4,2))];
    }
}
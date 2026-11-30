<?php
/**
 * ============================================================================
 * Project Name : SIAM Online Training (SOT LMS)
 * File Name    : DocumentService.php
 * Module       : Cart / Module 6 - Quotation & Invoice Service
 * Description  : ออกเลขที่เอกสารรายปี (QUO-YYXXXX / IVE-YYXXXX) รองรับ DB Prefix
 *                ดึงยอดเงินจริงจากตาราง orders (total_subtotal, total_vat,
 *                total_wht, grand_total, vat_rate, wht_rate) โดยไม่เดาตัวเลข
 *                โหลดข้อมูลรุ่น/วันที่อบรม ผู้เข้าอบรม และความต้องการพิเศษภาพรวม
 *                (orders.special_requirements) เข้าสู่ PDF ทั้ง QUO และ IVE
 *                จัดรูปแบบที่อยู่ตามเงื่อนไขจังหวัด แปลงตัวเลขเป็นอักษรไทย
 *                คำนวณวันครบกำหนดชำระ (-20 วัน) สร้าง PDF ด้วย TCPDF และส่งอีเมล
 * ============================================================================
 */

declare(strict_types=1);

namespace Modules\Cart\Services;

use App\Core\Env;
use DateTimeImmutable;
use DateTimeZone;
use PDO;
use RuntimeException;
use TCPDF;
use Throwable;

class DocumentService
{
    private PDO $pdo;
    private ?string $tablePrefix = null;
    /** @var array<string, string>|null */
    private ?array $dotEnvCache = null;

    public function __construct(mixed $pdoOrDb)
    {
        if ($pdoOrDb instanceof PDO) {
            $this->pdo = $pdoOrDb;
            return;
        }

        if (is_object($pdoOrDb)) {
            foreach (['pdo', 'getPdo', 'getConnection', 'connection'] as $method) {
                if (method_exists($pdoOrDb, $method)) {
                    $conn = $pdoOrDb->{$method}();
                    if ($conn instanceof PDO) {
                        $this->pdo = $conn;
                        return;
                    }
                }
            }
            if (isset($pdoOrDb->pdo) && $pdoOrDb->pdo instanceof PDO) {
                $this->pdo = $pdoOrDb->pdo;
                return;
            }
        }

        throw new RuntimeException('DocumentService ต้องการออบเจกต์ PDO');
    }

    private function formatDisplayOrderNo(?string $rawOrderNo): string
    {
        return trim((string)$rawOrderNo);
    }

    public static function isBangkokProvince(string $province): bool
    {
        $p = trim($province);
        if ($p === '') {
            return false;
        }
        return str_contains($p, 'กรุงเทพ') || mb_strtolower($p, 'UTF-8') === 'bangkok';
    }

    /**
     * จัดรูปแบบที่อยู่สำหรับเอกสาร PDF และหน้าแสดงผล:
     * - กรุงเทพ / กรุงเทพมหานคร: แขวง... เขต... ไม่มี จ.
     * - จังหวัดอื่น: ต.... อ.... จ....
     *
     * @param array<string, mixed> $order
     */
    public function formatOrderAddress(array $order): string
    {
        $invSnap = is_array($order['invoice_snapshot'] ?? null) ? $order['invoice_snapshot'] : [];
        $src = array_merge($invSnap, $order);

        $rawStreet = trim((string)($src['inv_address'] ?? $src['address'] ?? ''));
        $district  = trim((string)($src['inv_district'] ?? $src['district'] ?? ''));
        $amphoe    = trim((string)($src['inv_amphoe'] ?? $src['amphoe'] ?? ''));
        $province  = trim((string)($src['inv_province'] ?? $src['province'] ?? ''));
        $zipcode   = trim((string)($src['inv_zipcode'] ?? $src['zipcode'] ?? ''));

        $street = $this->sanitizeStreetAddress($rawStreet, $district, $amphoe, $province, $zipcode);

        if ($street !== '' || $district !== '' || $amphoe !== '' || $province !== '' || $zipcode !== '') {
            $isBkk = self::isBangkokProvince($province);
            $parts = [];

            if ($street !== '') {
                $parts[] = $street;
            }
            if ($district !== '') {
                $parts[] = $isBkk ? ('แขวง' . $district) : ('ต.' . $district);
            }
            if ($amphoe !== '') {
                $parts[] = $isBkk ? ('เขต' . $amphoe) : ('อ.' . $amphoe);
            }
            if ($province !== '') {
                $parts[] = $isBkk ? $province : ('จ.' . $province);
            }
            if ($zipcode !== '') {
                $parts[] = $zipcode;
            }

            return implode(' ', $parts);
        }

        $fallback = trim((string)($src['full_address'] ?? ''));
        if ($fallback === '') {
            return '';
        }

        $isBkk = self::isBangkokProvince($fallback);
        if ($isBkk) {
            $fallback = str_replace(
                ['ต./แขวง ', 'ต./แขวง', 'แขวง ', 'อ./เขต ', 'อ./เขต', 'เขต ', 'จ. '],
                ['แขวง', 'แขวง', 'แขวง', 'เขต', 'เขต', 'เขต', ''],
                $fallback
            );
        } else {
            $fallback = str_replace(
                ['ต./แขวง ', 'ต./แขวง', 'ต. ', 'อ./เขต ', 'อ./เขต', 'อ. ', 'จ. '],
                ['ต.', 'ต.', 'ต.', 'อ.', 'อ.', 'อ.', 'จ.'],
                $fallback
            );
        }
        $fallback = preg_replace('/\s{2,}/u', ' ', $fallback) ?? $fallback;
        return trim($fallback);
    }

    private function sanitizeStreetAddress(
        string $street,
        string $district,
        string $amphoe,
        string $province,
        string $zipcode
    ): string {
        $clean = preg_replace('/\s{2,}/u', ' ', trim($street)) ?? trim($street);
        if ($clean === '') {
            return '';
        }

        $tokens = array_filter([
            $district !== '' ? 'แขวง' . $district : '',
            $district !== '' ? 'ต.' . $district : '',
            $district !== '' ? 'ตำบล' . $district : '',
            $district,
            $amphoe !== '' ? 'เขต' . $amphoe : '',
            $amphoe !== '' ? 'อ.' . $amphoe : '',
            $amphoe !== '' ? 'อำเภอ' . $amphoe : '',
            $amphoe,
            $province !== '' ? 'จ.' . $province : '',
            $province !== '' ? 'จังหวัด' . $province : '',
            $province,
            $zipcode,
        ], static fn(string $v): bool => trim($v) !== '');

        usort($tokens, static fn(string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8'));

        foreach ($tokens as $tok) {
            $clean = str_replace($tok, ' ', $clean);
        }

        // ตัดคำนำหน้าโซนที่ค้างอยู่เมื่อตัดชื่อสถานที่ออกไปแล้ว เช่น "แขวง เขต กรุงเทพมหานคร"
        $clean = preg_replace('/\b(?:ต\.|ตำบล|แขวง|อ\.|อำเภอ|เขต|จ\.|จังหวัด)\s*(?=(?:\s|$|(?:ต\.|ตำบล|แขวง|อ\.|อำเภอ|เขต|จ\.|จังหวัด)))/u', ' ', $clean) ?? $clean;
        $clean = preg_replace('/\s{2,}/u', ' ', $clean) ?? $clean;

        return trim($clean, " \t\n\r\0\x0B,");
    }

    /**
     * อ่านค่า Configuration โดยให้ App\Core\Env เป็นลำดับแรก
     * และใช้ loadDotEnvValues() เป็น fallback เฉพาะเมื่อ Core Env ไม่ได้คืนค่า
     */
    private function readEnvValue(string $key, string $default = ''): string
    {
        if ($key === '') {
            return $default;
        }

        if (class_exists(Env::class)) {
            try {
                $coreVal = trim((string)Env::get($key, ''));
                if ($coreVal !== '') {
                    return $coreVal;
                }
            } catch (Throwable $e) {
                // ข้ามหาก Env::get มีปัญหาและลองลำดับถัดไป
            }
        }

        if (isset($_ENV[$key]) && trim((string)$_ENV[$key]) !== '') {
            return trim((string)$_ENV[$key]);
        }

        if (isset($_SERVER[$key]) && trim((string)$_SERVER[$key]) !== '') {
            return trim((string)$_SERVER[$key]);
        }

        $envVal = getenv($key);
        if ($envVal !== false && trim((string)$envVal) !== '') {
            return trim((string)$envVal);
        }

        if (defined($key)) {
            $cVal = trim((string)constant($key));
            if ($cVal !== '') {
                return $cVal;
            }
        }

        $dotEnv = $this->loadDotEnvValues();
        if (isset($dotEnv[$key]) && trim((string)$dotEnv[$key]) !== '') {
            return trim((string)$dotEnv[$key]);
        }

        return $default;
    }

    /**
     * Fallback สำหรับอ่านไฟล์ .env เฉพาะเมื่อไม่พบค่าใน App\Core\Env และ environment ปกติ
     *
     * @return array<string, string>
     */
    private function loadDotEnvValues(): array
    {
        if ($this->dotEnvCache !== null) {
            return $this->dotEnvCache;
        }

        $this->dotEnvCache = [];
        $candidates = [
            dirname(__DIR__, 3) . '/.env',
            dirname(__DIR__, 2) . '/.env',
        ];

        foreach ($candidates as $envFile) {
            if (!is_file($envFile) || !is_readable($envFile)) {
                continue;
            }

            $lines = @file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($lines)) {
                continue;
            }

            foreach ($lines as $line) {
                $line = ltrim((string)$line, "\xEF\xBB\xBF \t\r\n");
                if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
                    continue;
                }
                if (str_starts_with($line, 'export ')) {
                    $line = trim(substr($line, 7));
                }
                $eqPos = strpos($line, '=');
                if ($eqPos === false) {
                    continue;
                }

                $key = trim(substr($line, 0, $eqPos));
                $val = trim(substr($line, $eqPos + 1));

                if ($key === '') {
                    continue;
                }

                $len = strlen($val);
                if ($len >= 2) {
                    $first = $val[0];
                    $last  = $val[$len - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $val = substr($val, 1, -1);
                    }
                }

                $this->dotEnvCache[$key] = $val;
            }

            break;
        }

        return $this->dotEnvCache;
    }

    private function toFloatSafe(mixed $val): float
    {
        if (is_int($val) || is_float($val)) {
            return is_finite((float)$val) ? (float)$val : 0.0;
        }
        if (is_string($val)) {
            $cleaned = str_replace([',', ' '], '', trim($val));
            if ($cleaned !== '' && is_numeric($cleaned)) {
                return (float)$cleaned;
            }
        }
        return 0.0;
    }

    /**
     * @param array<string, mixed> $data
     * @param string[] $keys
     */
    private function pickNumericKey(array $data, array $keys, ?float $default = null): ?float
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $data) && $data[$k] !== null && $data[$k] !== '') {
                return $this->toFloatSafe($data[$k]);
            }
        }
        return $default;
    }

    /**
     * อ่านยอดเงินและอัตราภาษีจากข้อมูลจริงของคำสั่งซื้อโดยไม่มีการเดาหรือปัดผลต่างเอง
     *
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $items
     * @return array{
     *   subtotal: float,
     *   vatAmount: float,
     *   whtAmount: float,
     *   grandTotal: float,
     *   vatRate: ?float,
     *   whtRate: ?float
     * }
     */
    private function resolveFinancialSummary(array $order, array $items): array
    {
        $itemsSum = 0.0;
        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            if (isset($it['subtotal']) && $it['subtotal'] !== null && $it['subtotal'] !== '') {
                $itemsSum = round($itemsSum + $this->toFloatSafe($it['subtotal']), 2);
            } else {
                $qty   = max(1, (int)round($this->toFloatSafe($it['quantity'] ?? $it['qty'] ?? $it['attendee_count'] ?? 1)));
                $price = $this->toFloatSafe($it['unit_price'] ?? $it['price'] ?? 0);
                $itemsSum = round($itemsSum + ($qty * $price), 2);
            }
        }

        $dbSubtotal = $this->pickNumericKey($order, [
            'total_subtotal',
            'subtotal',
            'sub_total',
            'amount_before_vat',
            'pre_vat_total',
        ]);
        $subtotal = round($dbSubtotal !== null ? $dbSubtotal : $itemsSum, 2);

        $vatAmount = round($this->pickNumericKey($order, [
            'total_vat',
            'vat_amount',
            'vat',
        ], 0.0) ?? 0.0, 2);

        $whtAmount = round($this->pickNumericKey($order, [
            'total_wht',
            'wht_amount',
            'wht',
            'withholding_tax',
        ], 0.0) ?? 0.0, 2);

        $dbGrandTotal = $this->pickNumericKey($order, [
            'grand_total',
            'net_total',
            'total_amount',
            'total',
        ]);
        $grandTotal = round(
            $dbGrandTotal !== null ? $dbGrandTotal : ($subtotal + $vatAmount - $whtAmount),
            2
        );

        $vatRate = $this->pickNumericKey($order, ['vat_rate', 'vat_percent']);
        $whtRate = $this->pickNumericKey($order, ['wht_rate', 'wht_percent']);

        return [
            'subtotal'   => $subtotal,
            'vatAmount'  => $vatAmount,
            'whtAmount'  => $whtAmount,
            'grandTotal' => $grandTotal,
            'vatRate'    => $vatRate !== null ? round($vatRate, 2) : null,
            'whtRate'    => $whtRate !== null ? round($whtRate, 2) : null,
        ];
    }

    private function resolveTablePrefix(): string
    {
        if ($this->tablePrefix !== null) {
            return $this->tablePrefix;
        }

        foreach (['DB_PREFIX', 'TABLE_PREFIX', 'SOT_DB_PREFIX'] as $key) {
            $val = $this->readEnvValue($key, '');
            if ($val !== '') {
                return $this->tablePrefix = $val;
            }
        }

        if (!empty($GLOBALS['db_prefix']) && is_string($GLOBALS['db_prefix'])) {
            return $this->tablePrefix = $GLOBALS['db_prefix'];
        }
        if (!empty($GLOBALS['config']['db']['prefix']) && is_string($GLOBALS['config']['db']['prefix'])) {
            return $this->tablePrefix = $GLOBALS['config']['db']['prefix'];
        }
        if (!empty($GLOBALS['config']['prefix']) && is_string($GLOBALS['config']['prefix'])) {
            return $this->tablePrefix = $GLOBALS['config']['prefix'];
        }

        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE '%\\_orders'");
            if ($stmt) {
                $tables = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
                foreach ($tables as $tbl) {
                    $tblName = (string)$tbl;
                    if (preg_match('/^(.*_)orders$/', $tblName, $m)) {
                        return $this->tablePrefix = $m[1];
                    }
                }
            }
        } catch (Throwable $e) {
            // ข้ามหากไม่สามารถคิวรี SHOW TABLES ได้
        }

        return $this->tablePrefix = 'sot_';
    }

    private function table(string $baseName): string
    {
        $cleanBase = ltrim($baseName, '_');
        $prefix = $this->resolveTablePrefix();

        if ($prefix !== '' && str_starts_with($cleanBase, $prefix)) {
            return $cleanBase;
        }

        return $prefix . $cleanBase;
    }

    private function tableExists(string $fullTableName): bool
    {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE " . $this->pdo->quote($fullTableName));
            return (bool)($stmt && $stmt->fetchColumn());
        } catch (Throwable $e) {
            return false;
        }
    }

    /**
     * @return array<string, bool>
     */
    private function getTableColumns(string $fullTableName): array
    {
        if (!$this->tableExists($fullTableName)) {
            return [];
        }
        try {
            $stmt = $this->pdo->query("SHOW COLUMNS FROM `{$fullTableName}`");
            $cols = [];
            foreach ($stmt ? ($stmt->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $col) {
                if (!empty($col['Field'])) {
                    $cols[(string)$col['Field']] = true;
                }
            }
            return $cols;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * ค้นหาค่าฟิลด์จากรายชื่อคีย์หลายแบบ
     *
     * @param array<string, mixed> $row
     * @param string[] $keys
     */
    private function pickFieldValue(array $row, array $keys): string
    {
        foreach ($keys as $k) {
            if (array_key_exists($k, $row) && $row[$k] !== null) {
                $v = $row[$k];
                if (is_array($v)) {
                    $flat = [];
                    foreach ($v as $sub) {
                        $s = trim((string)$sub);
                        if ($s !== '') {
                            $flat[] = $s;
                        }
                    }
                    if (!empty($flat)) {
                        return implode(', ', $flat);
                    }
                } else {
                    $val = trim((string)$v);
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        }
        return '';
    }

    private function ensureTcpdfLoaded(): bool
    {
        if (class_exists('TCPDF', false)) {
            return true;
        }

        $rootPath = dirname(__DIR__, 3);
        $candidates = [
            $rootPath . '/TCPDF/tcpdf.php',
            $rootPath . '/tcpdf/tcpdf.php',
            $rootPath . '/vendor/tecnickcom/tcpdf/tcpdf.php',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                try {
                    require_once $path;
                } catch (Throwable $e) {
                    return false;
                }
                break;
            }
        }

        return class_exists('TCPDF', false);
    }

    private function ensurePhpMailerLoaded(): bool
    {
        if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class, false)) {
            return true;
        }

        $rootPath = dirname(__DIR__, 3);
        $candidates = [
            $rootPath . '/PHPMailer/src/PHPMailer.php',
            $rootPath . '/phpmailer/src/PHPMailer.php',
            $rootPath . '/PHPMailer/PHPMailerAutoload.php',
            $rootPath . '/vendor/phpmailer/phpmailer/src/PHPMailer.php',
        ];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                $dir = dirname($path);
                if (str_ends_with($path, 'PHPMailer.php')) {
                    if (is_file($dir . '/Exception.php')) {
                        require_once $dir . '/Exception.php';
                    }
                    if (is_file($dir . '/SMTP.php')) {
                        require_once $dir . '/SMTP.php';
                    }
                }
                require_once $path;
                if (class_exists(\PHPMailer\PHPMailer\PHPMailer::class, false)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array{host:string,port:int,user:string,pass:string,enc:string,from:string,from_name:string}
     */
    private function resolveMailConfig(): array
    {
        $cfgMail = is_array($GLOBALS['config']['mail'] ?? null) ? $GLOBALS['config']['mail'] : [];
        $cfgSmtp = is_array($GLOBALS['config']['smtp'] ?? null) ? $GLOBALS['config']['smtp'] : [];

        $pickKeys = function (array $names, string $default = ''): string {
            foreach ($names as $name) {
                $val = $this->readEnvValue($name, '');
                if ($val !== '') {
                    return $val;
                }
            }
            return $default;
        };

        $pickArray = static function (array $arr, array $keys, string $default = ''): string {
            foreach ($keys as $k) {
                if (isset($arr[$k]) && trim((string)$arr[$k]) !== '') {
                    return trim((string)$arr[$k]);
                }
            }
            return $default;
        };

        $host = $pickKeys(['MAIL_HOST', 'SMTP_HOST', 'SOT_MAIL_HOST'], '');
        if ($host === '') {
            $host = $pickArray($cfgMail, ['host', 'smtp_host'], $pickArray($cfgSmtp, ['host', 'smtp_host'], ''));
        }

        $portStr = $pickKeys(['MAIL_PORT', 'SMTP_PORT', 'SOT_MAIL_PORT'], '');
        if ($portStr === '') {
            $portStr = $pickArray($cfgMail, ['port', 'smtp_port'], $pickArray($cfgSmtp, ['port', 'smtp_port'], '587'));
        }
        $port = (int)$portStr > 0 ? (int)$portStr : 587;

        $user = $pickKeys(['MAIL_USER', 'MAIL_USERNAME', 'SMTP_USER', 'SMTP_USERNAME'], '');
        if ($user === '') {
            $user = $pickArray($cfgMail, ['username', 'user'], $pickArray($cfgSmtp, ['username', 'user'], ''));
        }

        $pass = $pickKeys(['MAIL_PASS', 'MAIL_PASSWORD', 'SMTP_PASS', 'SMTP_PASSWORD'], '');
        if ($pass === '') {
            $pass = $pickArray($cfgMail, ['password', 'pass'], $pickArray($cfgSmtp, ['password', 'pass'], ''));
        }

        $enc = $pickKeys(['MAIL_ENCRYPTION', 'SMTP_ENCRYPTION', 'SMTP_SECURE'], '');
        if ($enc === '') {
            $enc = $pickArray($cfgMail, ['encryption', 'secure'], $pickArray($cfgSmtp, ['encryption', 'secure'], ''));
        }

        $from = $pickKeys(['MAIL_FROM', 'MAIL_FROM_ADDRESS', 'SMTP_FROM'], '');
        if ($from === '') {
            $from = $pickArray($cfgMail, ['from', 'from_email', 'from_address'], $pickArray($cfgSmtp, ['from', 'from_email', 'from_address'], ''));
        }
        if ($from === '') {
            $from = filter_var($user, FILTER_VALIDATE_EMAIL) ? $user : 'noreply@siamonlinetraining.com';
        }

        $fromName = $pickKeys(['MAIL_FROM_NAME', 'SMTP_FROM_NAME'], '');
        if ($fromName === '') {
            $fromName = $pickArray($cfgMail, ['from_name', 'name'], $pickArray($cfgSmtp, ['from_name', 'name'], 'SIAM Online Training (SOT LMS)'));
        }

        return [
            'host'      => $host,
            'port'      => $port,
            'user'      => $user,
            'pass'      => $pass,
            'enc'       => $enc,
            'from'      => $from,
            'from_name' => $fromName,
        ];
    }

    public function currentYearCode(): string
    {
        $beYear = (int)date('Y') + 543;
        return substr((string)$beYear, -2);
    }

    public function generateYearlyDocNo(string $prefix): string
    {
        $prefix = strtoupper(trim($prefix));
        if (!in_array($prefix, ['QUO', 'IVE'], true)) {
            throw new RuntimeException('ประเภทเอกสารไม่ถูกต้อง');
        }

        $ordersTable = $this->table('orders');
        $yy = $this->currentYearCode();
        $likePattern = $prefix . '-' . $yy . '%';
        $column = ($prefix === 'QUO') ? 'quotation_no' : 'invoice_no';

        $stmt = $this->pdo->prepare("
            SELECT `{$column}`
            FROM `{$ordersTable}`
            WHERE `{$column}` LIKE :pattern
            ORDER BY `id` DESC
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute([':pattern' => $likePattern]);
        $lastNo = (string)($stmt->fetchColumn() ?: '');

        $nextSeq = 1;
        if ($lastNo !== '' && preg_match('/^' . preg_quote($prefix, '/') . '-' . preg_quote($yy, '/') . '(\d{4,})$/', $lastNo, $m)) {
            $nextSeq = ((int)$m[1]) + 1;
        }

        return sprintf('%s-%s%04d', $prefix, $yy, $nextSeq);
    }

    /**
     * @return array{quotation_no: string, invoice_no: string}
     */
    public function issueQuotationAndInvoice(int $orderId, bool $forceNew = false): array
    {
        $ordersTable = $this->table('orders');
        $startedTx = false;
        if (!$this->pdo->inTransaction()) {
            $this->pdo->beginTransaction();
            $startedTx = true;
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT `id`, `quotation_no`, `invoice_no`
                FROM `{$ordersTable}`
                WHERE `id` = :id
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->execute([':id' => $orderId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$row) {
                throw new RuntimeException('ไม่พบคำสั่งซื้อ #' . $orderId);
            }

            $quoNo = trim((string)($row['quotation_no'] ?? ''));
            $iveNo = trim((string)($row['invoice_no'] ?? ''));

            if ($forceNew || $quoNo === '') {
                $quoNo = $this->generateYearlyDocNo('QUO');
            }
            if ($forceNew || $iveNo === '') {
                $iveNo = $this->generateYearlyDocNo('IVE');
            }

            $upd = $this->pdo->prepare("
                UPDATE `{$ordersTable}`
                SET `quotation_no` = :quo_no,
                    `invoice_no`   = :ive_no
                WHERE `id` = :id
            ");
            $upd->execute([
                ':quo_no' => $quoNo,
                ':ive_no' => $iveNo,
                ':id'     => $orderId,
            ]);

            if ($startedTx) {
                $this->pdo->commit();
            }

            return [
                'quotation_no' => $quoNo,
                'invoice_no'   => $iveNo,
            ];
        } catch (Throwable $e) {
            if ($startedTx && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * ค้นหา order_id จาก order หรือ order_no และซิงค์ข้อมูลเต็มจากฐานข้อมูล
     *
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $items
     * @return array{order: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    private function hydrateFromDatabase(int $orderId, array $order, array $items): array
    {
        if ($orderId <= 0 && !empty($order['id'])) {
            $orderId = (int)$order['id'];
        }

        if ($orderId <= 0 && !empty($order['order_no'])) {
            $ordersTable = $this->table('orders');
            if ($this->tableExists($ordersTable)) {
                try {
                    $rawNo   = trim((string)$order['order_no']);
                    $cleanNo = ltrim($rawNo, '#');
                    $stFind  = $this->pdo->prepare("
                        SELECT `id`
                        FROM `{$ordersTable}`
                        WHERE `order_no` = :raw_no OR `order_no` = :clean_no
                        ORDER BY `id` DESC
                        LIMIT 1
                    ");
                    $stFind->execute([
                        ':raw_no'   => $rawNo,
                        ':clean_no' => $cleanNo,
                    ]);
                    $foundId = $stFind->fetchColumn();
                    if ($foundId !== false) {
                        $orderId = (int)$foundId;
                    }
                } catch (Throwable $e) {
                    // ข้าม
                }
            }
        }

        if ($orderId > 0) {
            $loaded = $this->loadOrderWithItems($orderId);
            if (!empty($loaded['order'])) {
                $order = array_merge($order, $loaded['order']);
            }
            if (!empty($loaded['items'])) {
                $items = $loaded['items'];
            }
        }

        if (isset($order['order_no'])) {
            $order['order_no'] = trim((string)$order['order_no']);
        }

        $order['formatted_address'] = $this->formatOrderAddress($order);

        return ['order' => $order, 'items' => $items];
    }

    /**
     * โหลดข้อมูลคำสั่งซื้อ รายการหลักสูตร/รุ่น ผู้เข้าอบรม และข้อมูลใบกำกับภาษี
     *
     * @return array{order: array<string, mixed>, items: array<int, array<string, mixed>>}
     */
    public function loadOrderWithItems(int $orderId): array
    {
        $ordersTable = $this->table('orders');
        $stmt = $this->pdo->prepare("SELECT * FROM `{$ordersTable}` WHERE `id` = :id LIMIT 1");
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!is_array($order)) {
            return ['order' => [], 'items' => []];
        }

        $invTable = $this->table('order_invoices');
        if ($this->tableExists($invTable)) {
            try {
                $stInv = $this->pdo->prepare("SELECT * FROM `{$invTable}` WHERE `order_id` = :order_id ORDER BY `id` DESC LIMIT 1");
                $stInv->execute([':order_id' => $orderId]);
                $invRow = $stInv->fetch(PDO::FETCH_ASSOC);
                if (is_array($invRow)) {
                    foreach ($invRow as $k => $v) {
                        if ($k !== 'id' && $k !== 'order_id' && $k !== 'created_at') {
                            $order[$k] = $v;
                        }
                    }
                    $order['invoice_snapshot'] = $invRow;
                }
            } catch (Throwable $e) {
                // ข้าม
            }
        }

        $coursesMap = [];
        foreach (['courses', 'course_catalog', 'training_courses'] as $cBase) {
            $cTable = $this->table($cBase);
            $cCols  = $this->getTableColumns($cTable);
            if (!empty($cCols)) {
                try {
                    $stC = $this->pdo->query("SELECT * FROM `{$cTable}`");
                    foreach ($stC ? ($stC->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $cr) {
                        $cid = (int)($cr['id'] ?? $cr['course_id'] ?? 0);
                        if ($cid > 0) {
                            $coursesMap[$cid] = $cr;
                        }
                    }
                    if (!empty($coursesMap)) {
                        break;
                    }
                } catch (Throwable $e) {
                    // ข้าม
                }
            }
        }

        $batchesMap = [];
        foreach (['course_batches', 'batches', 'training_batches', 'course_schedules', 'schedules'] as $bBase) {
            $bTable = $this->table($bBase);
            $bCols  = $this->getTableColumns($bTable);
            if (!empty($bCols)) {
                try {
                    $stB = $this->pdo->query("SELECT * FROM `{$bTable}`");
                    foreach ($stB ? ($stB->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $br) {
                        $bid = (int)($br['id'] ?? $br['batch_id'] ?? 0);
                        if ($bid > 0) {
                            $batchesMap[$bid] = $br;
                        }
                    }
                    if (!empty($batchesMap)) {
                        break;
                    }
                } catch (Throwable $e) {
                    // ข้าม
                }
            }
        }

        $participantsById    = [];
        $participantsByEmail = [];
        $partTable = $this->table('participants');
        if ($this->tableExists($partTable)) {
            try {
                $stP = $this->pdo->query("SELECT * FROM `{$partTable}`");
                foreach ($stP ? ($stP->fetchAll(PDO::FETCH_ASSOC) ?: []) : [] as $pr) {
                    $pid = (int)($pr['id'] ?? 0);
                    if ($pid > 0) {
                        $participantsById[$pid] = $pr;
                    }
                    $pem = strtolower(trim((string)($pr['email'] ?? '')));
                    if ($pem !== '') {
                        $participantsByEmail[$pem] = $pr;
                    }
                }
            } catch (Throwable $e) {
                // ข้าม
            }
        }

        $items = [];
        $itemsTable = $this->table('order_items');
        $attTable   = $this->table('order_attendees');
        $attCols    = $this->getTableColumns($attTable);

        $orderOverallNote = $this->pickFieldValue($order, [
            'special_requirements',
            'other_requirements',
            'requirements',
            'note',
            'remark',
        ]);
        if ($orderOverallNote !== '') {
            $order['special_requirements'] = $orderOverallNote;
        }

        if ($this->tableExists($itemsTable)) {
            try {
                $stItems = $this->pdo->prepare("SELECT * FROM `{$itemsTable}` WHERE `order_id` = :order_id ORDER BY `id` ASC");
                $stItems->execute([':order_id' => $orderId]);
                $rows = $stItems->fetchAll(PDO::FETCH_ASSOC) ?: [];

                foreach ($rows as $r) {
                    $orderItemId = (int)($r['id'] ?? 0);
                    $courseId    = (int)($r['course_id'] ?? 0);
                    $batchId     = (int)($r['batch_id'] ?? 0);

                    if ($courseId > 0 && isset($coursesMap[$courseId])) {
                        $cRow = $coursesMap[$courseId];
                        $cTitle = (string)($cRow['title'] ?? $cRow['course_title'] ?? $cRow['name'] ?? $cRow['course_name'] ?? '');
                        if ($cTitle !== '') {
                            if (empty($r['course_title'])) {
                                $r['course_title'] = $cTitle;
                            }
                            if (empty($r['course_name'])) {
                                $r['course_name'] = $cTitle;
                            }
                        }
                    }

                    if ($batchId > 0 && isset($batchesMap[$batchId])) {
                        $bRow = $batchesMap[$batchId];
                        $bName = (string)($bRow['batch_name'] ?? $bRow['batch_code'] ?? $bRow['title'] ?? $bRow['name'] ?? '');
                        if ($bName !== '' && empty($r['batch_name'])) {
                            $r['batch_name'] = $bName;
                        }
                        foreach ([
                            'date_text',
                            'schedule_text',
                            'schedule_label',
                            'training_schedule',
                            'date_range',
                            'session_label',
                            'date_start',
                            'start_date',
                            'training_date',
                            'session_date',
                            'date_end',
                            'end_date',
                        ] as $dKey) {
                            if (!empty($bRow[$dKey]) && empty($r[$dKey])) {
                                $r[$dKey] = $bRow[$dKey];
                            }
                        }
                    }

                    $attendees = [];
                    if (!empty($attCols) && $orderItemId > 0) {
                        $stAtt = $this->pdo->prepare("SELECT * FROM `{$attTable}` WHERE `order_item_id` = :item_id ORDER BY `id` ASC");
                        $stAtt->execute([':item_id' => $orderItemId]);
                        $attendees = $stAtt->fetchAll(PDO::FETCH_ASSOC) ?: [];
                    }

                    foreach ($attendees as &$attRow) {
                        $pid   = (int)($attRow['participant_id'] ?? 0);
                        $email = strtolower(trim((string)($attRow['email'] ?? '')));
                        $pMatch = null;
                        if ($pid > 0 && isset($participantsById[$pid])) {
                            $pMatch = $participantsById[$pid];
                        } elseif ($email !== '' && isset($participantsByEmail[$email])) {
                            $pMatch = $participantsByEmail[$email];
                        }

                        if (is_array($pMatch)) {
                            foreach ($pMatch as $pk => $pv) {
                                if ($pk === 'other_requirements' || $pk === 'special_requirements') {
                                    continue;
                                }
                                if ($pv !== null && trim((string)$pv) !== '' && (!isset($attRow[$pk]) || trim((string)$attRow[$pk]) === '')) {
                                    $attRow[$pk] = $pv;
                                }
                            }
                        }

                        $full = trim(implode(' ', array_filter([
                            trim((string)($attRow['prefix'] ?? $attRow['prefix_name'] ?? '')),
                            trim((string)($attRow['first_name'] ?? '')),
                            trim((string)($attRow['last_name'] ?? '')),
                        ])));
                        if ($full !== '' && empty($attRow['full_name'])) {
                            $attRow['full_name'] = $full;
                        }

                        $attNoteVal = $this->pickFieldValue($attRow, [
                            'other_requirements',
                            'other_requirement',
                            'other_req',
                            'special_requirements',
                            'special_requirement',
                            'requirements',
                            'requirement',
                            'note',
                            'remark',
                        ]);
                        $attRow['other_requirements'] = $attNoteVal;
                    }
                    unset($attRow);

                    $r['attendees']      = $attendees;
                    $r['attendee_count'] = count($attendees);
                    $items[] = $r;
                }
            } catch (Throwable $e) {
                // ข้าม
            }
        }

        if (empty($order['date_start']) && !empty($items)) {
            $firstStart = $this->resolveFirstDateStart($order, $items);
            if ($firstStart !== '') {
                $order['date_start'] = $firstStart;
            }
        }

        if (isset($order['order_no'])) {
            $order['order_no'] = trim((string)$order['order_no']);
        }

        $order['formatted_address'] = $this->formatOrderAddress($order);

        return ['order' => $order, 'items' => $items];
    }

    /**
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $items
     * @return array{ok: bool, message: string, quotation_no?: string, invoice_no?: string}
     */
    public function processOrderDocumentsAndEmail(int $orderId, array $order = [], array $items = []): array
    {
        if ($orderId <= 0 && !empty($order['id'])) {
            $orderId = (int)$order['id'];
        }

        if ($orderId > 0) {
            try {
                $issued = $this->issueQuotationAndInvoice($orderId);
                $order['quotation_no'] = $issued['quotation_no'];
                $order['invoice_no']   = $issued['invoice_no'];
            } catch (Throwable $e) {
                // ข้ามหากออกเลขเอกสารไม่สำเร็จในขั้นนี้
            }
        }

        $hydrated = $this->hydrateFromDatabase($orderId, $order, $items);
        $order    = $hydrated['order'];
        $items    = $hydrated['items'];

        $summary  = $this->resolveFinancialSummary($order, $items);
        $docTypes = (round($summary['grandTotal'], 2) > 0.0) ? ['quo', 'ive'] : [];

        return $this->sendDocumentEmail($order, $items, $docTypes);
    }

    public function calculateDueDate(?string $dateStart): string
    {
        $raw = trim((string)$dateStart);
        if ($raw === '') {
            return '';
        }

        $ts = strtotime($raw);
        if ($ts === false) {
            return '';
        }

        $dt = (new DateTimeImmutable('@' . $ts))->setTimezone(new DateTimeZone('Asia/Bangkok'));
        return $dt->modify('-20 days')->format('Y-m-d');
    }

    /**
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $items
     */
    private function resolveFirstDateStart(array $order, array $items): string
    {
        $firstDateStart = trim((string)($order['date_start'] ?? $order['training_start_date'] ?? ''));
        if ($firstDateStart !== '') {
            return $firstDateStart;
        }

        foreach ($items as $it) {
            if (!is_array($it)) {
                continue;
            }
            $candidate = trim((string)(
                $it['date_start']
                ?? $it['start_date']
                ?? $it['training_date']
                ?? $it['session_date']
                ?? ''
            ));
            if ($candidate !== '') {
                return $candidate;
            }
        }

        return '';
    }

    public function amountToThaiBahtText(float $amount): string
    {
        $amount = round($this->toFloatSafe($amount), 2);
        if ($amount <= 0) {
            return 'ศูนย์บาทถ้วน';
        }

        $formatted = number_format($amount, 2, '.', '');
        [$bahtStr, $satangStr] = explode('.', $formatted);

        $bahtText   = $this->readThaiNumber((int)$bahtStr);
        $satangText = $this->readThaiNumber((int)$satangStr);

        if ((int)$satangStr === 0) {
            return $bahtText . 'บาทถ้วน';
        }

        return $bahtText . 'บาท' . $satangText . 'สตางค์';
    }

    private function readThaiNumber(int $number): string
    {
        if ($number === 0) {
            return '';
        }

        $digits    = ['', 'หนึ่ง', 'สอง', 'สาม', 'สี่', 'ห้า', 'หก', 'เจ็ด', 'แปด', 'เก้า'];
        $positions = ['', 'สิบ', 'ร้อย', 'พัน', 'หมื่น', 'แสน', 'ล้าน'];

        $str    = (string)$number;
        $len    = strlen($str);
        $result = '';

        for ($i = 0; $i < $len; $i++) {
            $d = (int)$str[$i];
            $pos = ($len - $i - 1) % 6;
            $isMillionBoundary = ($len - $i - 1) > 0 && (($len - $i - 1) % 6 === 0);

            if ($d !== 0) {
                if ($pos === 1 && $d === 1) {
                    $result .= 'สิบ';
                } elseif ($pos === 1 && $d === 2) {
                    $result .= 'ยี่สิบ';
                } elseif ($pos === 0 && $d === 1 && $len > 1 && !$isMillionBoundary) {
                    $result .= 'เอ็ด';
                } else {
                    $result .= $digits[$d] . $positions[$pos];
                }
            }

            if ($isMillionBoundary) {
                $result .= 'ล้าน';
            }
        }

        return $result;
    }

    private function resolveTemplatePath(string $docType): ?string
    {
        $baseDir = dirname(__DIR__) . '/Views/pdf';
        $specific = $baseDir . '/' . ($docType === 'quo' ? 'quotation.php' : 'invoice.php');
        if (is_file($specific)) {
            return $specific;
        }

        $shared = $baseDir . '/document.php';
        if (is_file($shared)) {
            return $shared;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $vars
     */
    private function renderTemplate(string $templatePath, array $vars): string
    {
        extract($vars, EXTR_SKIP);
        ob_start();
        try {
            require $templatePath;
            return (string)ob_get_clean();
        } catch (Throwable $e) {
            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $vars
     */
    public function renderMailTemplate(string $template, array $vars = []): string
    {
        $candidates = [];
        if (is_file($template)) {
            $candidates[] = $template;
        }

        $cleanRel = ltrim(str_replace('\\', '/', $template), '/');
        $candidates[] = dirname(__DIR__) . '/Views/email/' . $cleanRel;
        $candidates[] = dirname(__DIR__, 2) . '/' . $cleanRel;
        $candidates[] = dirname(__DIR__, 3) . '/' . $cleanRel;

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $this->renderTemplate($path, $vars);
            }
        }

        return '';
    }

    /**
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $items
     * @param string $docType 'quo' | 'ive'
     * @param string $dest 'I' | 'D' | 'S'
     */
    public function renderPdf(array $order, array $items, string $docType = 'quo', string $dest = 'I'): string
    {
        $hydrated = $this->hydrateFromDatabase((int)($order['id'] ?? 0), $order, $items);
        $order    = $hydrated['order'];
        $items    = $hydrated['items'];

        $docType  = ($docType === 'ive') ? 'ive' : 'quo';
        $isQuo    = ($docType === 'quo');
        $docTitle = $isQuo ? 'ใบเสนอราคา (Quotation)' : 'ใบแจ้งค่าบริการ (Invoice)';
        $docCode  = $isQuo ? (string)($order['quotation_no'] ?? '') : (string)($order['invoice_no'] ?? '');

        $summary    = $this->resolveFinancialSummary($order, $items);
        $subtotal   = $summary['subtotal'];
        $vatAmount  = $summary['vatAmount'];
        $whtAmount  = $summary['whtAmount'];
        $grandTotal = $summary['grandTotal'];
        $vatRate    = $summary['vatRate'];
        $whtRate    = $summary['whtRate'];
        $thaiText   = $this->amountToThaiBahtText($grandTotal);

        $firstDateStart      = $this->resolveFirstDateStart($order, $items);
        $dueDate             = $this->calculateDueDate($firstDateStart);
        $formattedAddress    = $this->formatOrderAddress($order);
        $specialRequirements = trim((string)($order['special_requirements'] ?? ''));

        $templateVars = [
            'docType'             => $docType,
            'isQuo'               => $isQuo,
            'docTitle'            => $docTitle,
            'docCode'             => $docCode,
            'order'               => $order,
            'items'               => $items,
            'subtotal'            => $subtotal,
            'vatAmount'           => $vatAmount,
            'whtAmount'           => $whtAmount,
            'grandTotal'          => $grandTotal,
            'vatRate'             => $vatRate,
            'whtRate'             => $whtRate,
            'thaiText'            => $thaiText,
            'dueDate'             => $dueDate,
            'formattedAddress'    => $formattedAddress,
            'specialRequirements' => $specialRequirements,
            'otherRequirements'   => $specialRequirements,
        ];

        $templatePath = $this->resolveTemplatePath($docType);
        if ($templatePath !== null) {
            $html = $this->renderTemplate($templatePath, $templateVars);
        } else {
            $esc = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
            $html = '<div style="font-size:18pt;font-weight:bold;color:#15803d;">' . $esc($docTitle) . '</div>'
                . '<div>เลขที่เอกสาร: ' . $esc($docCode !== '' ? $docCode : '-') . '</div>'
                . ($formattedAddress !== '' ? '<div>ที่อยู่: ' . $esc($formattedAddress) . '</div>' : '')
                . ($specialRequirements !== '' ? '<div>ความต้องการพิเศษเพิ่มเติม: ' . nl2br($esc($specialRequirements)) . '</div>' : '')
                . '<div>ยอดสุทธิ: ' . number_format($grandTotal, 2) . ' บาท (' . $esc($thaiText) . ')</div>';
        }

        if (!$this->ensureTcpdfLoaded()) {
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>' . htmlspecialchars($docTitle . ' - ' . $docCode, ENT_QUOTES, 'UTF-8') . '</title></head><body>' . $html . '</body></html>';
            return '';
        }

        $pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(14, 14, 14);
        $pdf->SetAutoPageBreak(true, 14);
        $pdf->AddPage();

        $fontName = 'thsarabunnew';
        try {
            $pdf->SetFont($fontName, '', 14);
        } catch (Throwable $e) {
            $fontName = 'freeserif';
            $pdf->SetFont($fontName, '', 12);
        }

        $pdf->writeHTML($html, true, false, true, false, '');

        $fileName = ($isQuo ? 'Quotation_' : 'Invoice_') . ($docCode !== '' ? $docCode : (string)($order['id'] ?? 'doc')) . '.pdf';
        return (string)$pdf->Output($fileName, $dest);
    }

    /**
     * @param array<string, mixed> $order
     * @param array<int, array<string, mixed>> $items
     * @param string[] $docTypes
     * @return array{ok: bool, message: string}
     */
    public function sendDocumentEmail(
        array $order,
        array $items,
        array $docTypes = ['quo', 'ive'],
        ?string $toEmail = null,
        ?string $toName = null,
        ?string $mailTemplate = null,
        ?string $subject = null
    ): array {
        $hydrated = $this->hydrateFromDatabase((int)($order['id'] ?? 0), $order, $items);
        $order    = $hydrated['order'];
        $items    = $hydrated['items'];

        $recipientEmail = trim((string)($toEmail ?? ($order['customer_email'] ?? $order['contact_email'] ?? $order['buyer_email'] ?? $order['email'] ?? '')));
        $recipientName  = trim((string)($toName ?? ($order['customer_name'] ?? $order['contact_name'] ?? $order['buyer_name'] ?? $order['full_name'] ?? 'ลูกค้า')));
        $orderNoDisplay = $this->formatDisplayOrderNo((string)($order['order_no'] ?? ''));

        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            return [
                'ok'      => false,
                'message' => 'ไม่พบอีเมลผู้รับที่ถูกต้อง',
            ];
        }

        $summary             = $this->resolveFinancialSummary($order, $items);
        $subtotal            = $summary['subtotal'];
        $vatAmount           = $summary['vatAmount'];
        $whtAmount           = $summary['whtAmount'];
        $grandTotal          = $summary['grandTotal'];
        $vatRate             = $summary['vatRate'];
        $whtRate             = $summary['whtRate'];
        $hasPaymentDue       = round($grandTotal, 2) > 0.0;
        $thaiText            = $this->amountToThaiBahtText($grandTotal);
        $dueDate             = $hasPaymentDue ? $this->calculateDueDate($this->resolveFirstDateStart($order, $items)) : '';
        $formattedAddress    = $this->formatOrderAddress($order);
        $specialRequirements = trim((string)($order['special_requirements'] ?? ''));
        $esc                 = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');

        $attachments = [];
        if ($hasPaymentDue) {
            foreach ($docTypes as $rawType) {
                $type = strtolower(trim((string)$rawType));
                if (!in_array($type, ['quo', 'ive'], true)) {
                    continue;
                }

                $code = ($type === 'quo')
                    ? trim((string)($order['quotation_no'] ?? ''))
                    : trim((string)($order['invoice_no'] ?? ''));

                if ($code === '') {
                    continue;
                }

                try {
                    $pdfBinary = $this->renderPdf($order, $items, $type, 'S');
                    if ($pdfBinary !== '') {
                        $fileName = ($type === 'quo' ? 'Quotation_' : 'Invoice_') . $code . '.pdf';
                        $attachments[] = [
                            'content'  => $pdfBinary,
                            'filename' => $fileName,
                        ];
                    }
                } catch (Throwable $pdfErr) {
                    // ข้ามไฟล์ PDF ที่สร้างไม่สำเร็จ
                }
            }
        }

        $mailVars = [
            'order'               => $order,
            'items'               => $items,
            'recipientName'       => $recipientName,
            'recipientEmail'      => $recipientEmail,
            'orderNo'             => $orderNoDisplay,
            'subtotal'            => $subtotal,
            'vatAmount'           => $vatAmount,
            'whtAmount'           => $whtAmount,
            'grandTotal'          => $grandTotal,
            'vatRate'             => $vatRate,
            'whtRate'             => $whtRate,
            'hasPaymentDue'       => $hasPaymentDue,
            'thaiText'            => $thaiText,
            'dueDate'             => $dueDate,
            'formattedAddress'    => $formattedAddress,
            'specialRequirements' => $specialRequirements,
            'attachments'         => $attachments,
        ];

        $bodyHtml = '';
        try {
            $bodyHtml = $this->renderMailTemplate($mailTemplate ?? 'order-documents.php', $mailVars);
        } catch (Throwable $tplErr) {
            $bodyHtml = '';
        }

        if ($bodyHtml === '') {
            if (!$hasPaymentDue) {
                $bodyHtml = '<div style="font-family:Tahoma,sans-serif;font-size:14px;color:#1e293b;line-height:1.6;">'
                    . '<p>เรียน คุณ' . $esc($recipientName) . '</p>'
                    . '<p>ระบบได้บันทึกคำสั่งซื้อเลขที่ <strong>' . $esc($orderNoDisplay !== '' ? $orderNoDisplay : '-') . '</strong> เรียบร้อยแล้ว</p>'
                    . '<p><strong>ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป</strong></p>'
                    . '<p>ขอแสดงความนับถือ<br>SIAM Online Training (SOT LMS)</p>'
                    . '</div>';
            } else {
                $bodyHtml = '<div style="font-family:Tahoma,sans-serif;font-size:14px;color:#1e293b;line-height:1.6;">'
                    . '<p>เรียน คุณ' . $esc($recipientName) . '</p>'
                    . '<p>ระบบได้จัดเตรียมเอกสารสำหรับคำสั่งซื้อเลขที่ <strong>' . $esc($orderNoDisplay !== '' ? $orderNoDisplay : '-') . '</strong> เรียบร้อยแล้ว โดยมีรายละเอียดแนบมาพร้อมอีเมลฉบับนี้</p>'
                    . '<p>ยอดสุทธิทั้งสิ้น: <strong>' . number_format($grandTotal, 2) . ' บาท</strong> (' . $esc($thaiText) . ')</p>'
                    . '<p>ขอแสดงความนับถือ<br>SIAM Online Training (SOT LMS)</p>'
                    . '</div>';
            }
        }

        $mailSubject = ($subject !== null && trim($subject) !== '')
            ? trim($subject)
            : ($hasPaymentDue
                ? ('เอกสารคำสั่งซื้อ ' . ($orderNoDisplay !== '' ? $orderNoDisplay . ' ' : '') . '- SIAM Online Training')
                : ('ยืนยันการสมัครหลักสูตร (ฟรี) ' . ($orderNoDisplay !== '' ? $orderNoDisplay . ' ' : '') . '- SIAM Online Training'));

        $altBody = !$hasPaymentDue
            ? "เรียน คุณ{$recipientName}\n"
                . "บันทึกคำสั่งซื้อ " . ($orderNoDisplay !== '' ? $orderNoDisplay : "-") . " เรียบร้อยแล้ว\n"
                . "ฟรีไม่มีค่าใช้จ่าย รอตรวจสอบข้อมูลและจะอนุมัติในขั้นตอนต่อไป"
            : "เรียน คุณ{$recipientName}\n"
                . "เอกสารสำหรับคำสั่งซื้อ " . ($orderNoDisplay !== '' ? $orderNoDisplay : "-") . " แนบมาพร้อมอีเมลฉบับนี้\n"
                . "ยอดสุทธิทั้งสิ้น: " . number_format($grandTotal, 2) . " บาท ({$thaiText})";

        $mailCfg = $this->resolveMailConfig();
        $hasPhpMailer = $this->ensurePhpMailerLoaded();

        if ($hasPhpMailer) {
            try {
                $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                $mail->CharSet = 'UTF-8';
                $mail->SMTPDebug = 0;

                if ($mailCfg['host'] !== '') {
                    $mail->isSMTP();
                    $mail->Host       = $mailCfg['host'];
                    $mail->Port       = $mailCfg['port'];
                    $mail->SMTPAuth   = ($mailCfg['user'] !== '');
                    $mail->Username   = $mailCfg['user'];
                    $mail->Password   = $mailCfg['pass'];

                    $encLower = strtolower($mailCfg['enc']);
                    if ($encLower === 'ssl' || $encLower === 'smtps') {
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
                        $mail->SMTPAutoTLS = false;
                    } elseif ($encLower === 'tls' || $encLower === 'starttls') {
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->SMTPAutoTLS = true;
                    } else {
                        $mail->SMTPSecure = '';
                        $mail->SMTPAutoTLS = false;
                    }
                }

                $mail->setFrom($mailCfg['from'], $mailCfg['from_name']);
                $mail->addAddress($recipientEmail, $recipientName);

                foreach ($attachments as $att) {
                    $mail->addStringAttachment($att['content'], $att['filename'], 'base64', 'application/pdf');
                }

                $mail->isHTML(true);
                $mail->Subject = $mailSubject;
                $mail->Body    = $bodyHtml;
                $mail->AltBody = $altBody;

                $mail->send();

                return [
                    'ok'      => true,
                    'message' => 'ส่งอีเมลเรียบร้อยแล้ว',
                ];
            } catch (Throwable $e) {
                return [
                    'ok'      => false,
                    'message' => 'ส่งอีเมลไม่สำเร็จ: ' . $e->getMessage(),
                ];
            }
        }

        $boundary = '==SOT_Boundary_' . md5(uniqid((string)mt_rand(), true));
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "From: =?UTF-8?B?" . base64_encode($mailCfg['from_name']) . "?= <{$mailCfg['from']}>\r\n";

        if (!empty($attachments)) {
            $headers .= "Content-Type: multipart/mixed; boundary=\"{$boundary}\"\r\n";
            $message  = "--{$boundary}\r\n";
            $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $message .= $bodyHtml . "\r\n\r\n";

            foreach ($attachments as $att) {
                $encodedFile = chunk_split(base64_encode($att['content']));
                $message .= "--{$boundary}\r\n";
                $message .= "Content-Type: application/pdf; name=\"{$att['filename']}\"\r\n";
                $message .= "Content-Transfer-Encoding: base64\r\n";
                $message .= "Content-Disposition: attachment; filename=\"{$att['filename']}\"\r\n\r\n";
                $message .= $encodedFile . "\r\n";
            }
            $message .= "--{$boundary}--\r\n";
        } else {
            $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
            $message  = $bodyHtml;
        }

        $encodedSubject = '=?UTF-8?B?' . base64_encode($mailSubject) . '?=';
        $sent = @mail($recipientEmail, $encodedSubject, $message, $headers);

        if ($sent) {
            return [
                'ok'      => true,
                'message' => 'ส่งอีเมลเรียบร้อยแล้ว',
            ];
        }

        return [
            'ok'      => false,
            'message' => 'ส่งอีเมลไม่สำเร็จ (ไม่พบ PHPMailer หรือ SMTP/mail() ไม่พร้อมใช้งาน)',
        ];
    }
}
<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name    : EmailSimulator.php
 * Description  : Logs simulated email notifications and attachments locally
 * ====================================================================
 */

declare(strict_types=1);

namespace Modules\LearningCenter\Services;

final class EmailSimulator
{
    public function __construct(private readonly string $logDir) {}

    public function send(string $to, string $subject, string $bodyHtml, array $attachments = []): bool
    {
        if (!is_dir($this->logDir)) {
            @mkdir($this->logDir, 0775, true);
        }
        $entry = [
            'time'        => date('c'),
            'to'          => $to,
            'subject'     => $subject,
            'body_preview'=> mb_substr(strip_tags($bodyHtml), 0, 300),
            'attachments' => array_map('basename', $attachments),
        ];
        return (bool) file_put_contents(
            $this->logDir . '/email-' . date('Y-m-d') . '.log',
            json_encode($entry, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }
}
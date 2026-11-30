<?php
/**
 * ====================================================================
 * Project Name : SIAM Online Training
 * File Name : TopicsParser.php
 * Description : Parser for topics_json to ensure UID and mapped types
 * ====================================================================
 * Author : TaRote SiRi
 * Version : 1.0.0
 * ====================================================================
**/
declare(strict_types=1);

namespace Modules\LearningCenter\Services;

final class TopicsParser
{
    public static function parse(?string $json): array
    {
        if (!$json || $json === 'null') return [];
        $topics = json_decode($json, true);
        if (!is_array($topics)) return [];

        foreach ($topics as $ti => &$topic) {
            if (!is_array($topic['lessons'] ?? null)) {
                $topic['lessons'] = [];
                continue;
            }
            foreach ($topic['lessons'] as $li => &$lesson) {
                // 1. แปลง Config จาก Description
                $config = self::decodeDescription($lesson);
                $lesson['_config'] = $config;

                // 2. ดึง UID (ถ้าไม่มีจริงๆ ให้ Fallback เป็น md5)
                if (empty($lesson['uid'])) {
                    $uniqueKey = $config['file_path'] ?? ($topic['title'] . $lesson['title'] . $li);
                    $lesson['uid'] = md5($uniqueKey);
                }

                // 3. Map ประเภทไฟล์ให้ Player รู้จัก
                $lesson['mapped_type'] = match ($lesson['type'] ?? '') {
                    'video_mp4'    => 'video',
                    'document_pdf' => 'pdf',
                    'quiz'         => 'quiz',
                    'lesson'       => 'text', 
                    default        => 'unknown'
                };

                $lesson['_topic_index']  = $ti;
                $lesson['_lesson_index'] = $li;
            }
            unset($lesson);
        }
        unset($topic);

        return $topics;
    }

    public static function decodeDescription(array $lesson): array
    {
        $d = $lesson['description'] ?? '';
        if (is_string($d) && $d !== '' && ($d[0] === '{' || $d[0] === '[')) {
            $decoded = json_decode($d, true);
            return is_array($decoded) ? $decoded : [];
        }
        return is_array($d) ? $d : [];
    }

    public static function findLesson(array $topics, string $uid): ?array
    {
        foreach ($topics as $topic) {
            foreach ($topic['lessons'] ?? [] as $lesson) {
                if (($lesson['uid'] ?? null) === $uid) {
                    return $lesson;
                }
            }
        }
        return null;
    }

    public static function countLessons(array $topics): array
    {
        $counts = ['video' => 0, 'pdf' => 0, 'quiz' => 0, 'text' => 0, 'total' => 0];
        foreach ($topics as $topic) {
            foreach ($topic['lessons'] ?? [] as $lesson) {
                $t = $lesson['mapped_type'] ?? 'unknown';
                $counts[$t] = ($counts[$t] ?? 0) + 1;
                $counts['total']++;
            }
        }
        return $counts;
    }

    public static function encodeDescription(array $config): string
    {
        return json_encode($config, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function cleanForSave(array $topics): array
    {
        foreach ($topics as &$topic) {
            foreach ($topic['lessons'] ?? [] as &$lesson) {
                unset($lesson['_topic_index'], $lesson['_lesson_index'], $lesson['_config'], $lesson['mapped_type']);
            }
            unset($lesson);
        }
        unset($topic);
        return $topics;
    }
}
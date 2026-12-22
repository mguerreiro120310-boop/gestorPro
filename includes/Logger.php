<?php

declare(strict_types=1);

namespace App\Core;

final class Logger
{
    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', 'app.log', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', 'app.log', $message, $context);
    }

    public static function mail(string $to, string $subject, string $body): void
    {
        self::write('MAIL', 'mail.log', "To: {$to} | Subject: {$subject}", ['body' => $body]);
    }

    private static function write(string $level, string $filename, string $message, array $context): void
    {
        $dir = dirname(__DIR__) . '/storage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $line = sprintf(
            "[%s] [%s] %s %s\n",
            date('Y-m-d H:i:s'),
            $level,
            $message,
            $context !== [] ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
        );
        @file_put_contents($dir . '/' . $filename, $line, FILE_APPEND | LOCK_EX);
    }
}

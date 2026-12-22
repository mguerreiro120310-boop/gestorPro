<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = ['Content-Type' => 'text/html; charset=UTF-8']
    ) {
    }

    public static function html(string $html, int $status = 200): self
    {
        $basePath = app_base_path();
        if ($basePath !== '') {
            $quoted = preg_quote($basePath, '#');
            $html = (string) preg_replace(
                '#\b(href|src|action)="/(?!' . ltrim($quoted, '/') . '(?:/|"|\?)|/)#i',
                '$1="' . $basePath . '/',
                $html
            );
        }
        return new self($html, $status, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $status,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public static function redirect(string $url, int $status = 302): self
    {
        $basePath = app_base_path();
        if ($basePath !== '' && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_starts_with($url, $basePath . '/') && $url !== $basePath) {
            $url = $basePath . $url;
        }
        return new self('', $status, ['Location' => $url]);
    }

    public static function csv(string $filename, array $headers, array $rows): self
    {
        $fh = fopen('php://temp', 'r+');
        if ($fh === false) {
            return new self('', 500);
        }
        // UTF-8 BOM para Excel no Windows
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, $headers, ';');
        foreach ($rows as $row) {
            fputcsv($fh, $row, ';');
        }
        rewind($fh);
        $content = (string) stream_get_contents($fh);
        fclose($fh);

        return new self($content, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) . '"',
        ]);
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: strict-origin-when-cross-origin');
            header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://unpkg.com https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data: https:; connect-src 'self' https://viacep.com.br;");
            foreach ($this->headers as $name => $value) {
                header("{$name}: {$value}");
            }
        }
        echo $this->body;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }
}

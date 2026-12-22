<?php

declare(strict_types=1);

namespace App\Services;

use finfo;
use InvalidArgumentException;
use RuntimeException;

final class UploadService
{
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];

    /**
     * Valida MIME real (magic bytes), tamanho máximo e salva com nome aleatório seguro.
     */
    public function uploadImage(array $file, string $subDir = 'products'): string
    {
        if (!isset($file['error']) || (int) $file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Falha ao receber o arquivo de imagem.');
        }

        $maxBytes = (int) config('upload_max_bytes', 5 * 1024 * 1024);
        if ((int) ($file['size'] ?? 0) <= 0 || (int) $file['size'] > $maxBytes) {
            throw new InvalidArgumentException('A imagem excede o limite máximo permitido (' . round($maxBytes / 1048576, 1) . ' MB).');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new InvalidArgumentException('Arquivo temporário de upload inválido.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new InvalidArgumentException('Formato de imagem inválido. Envie apenas JPG, PNG, WEBP ou GIF.');
        }

        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            throw new InvalidArgumentException('O arquivo enviado não é uma imagem válida.');
        }

        $safePrefix = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'img';
        $targetDir = dirname(__DIR__) . '/uploads';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Não foi possível criar o diretório de uploads.');
        }

        $extension = self::ALLOWED_MIMES[$mime];
        $filename = $safePrefix . '_' . date('YmdHis') . '_' . bin2hex(random_bytes(10)) . '.' . $extension;
        $destination = $targetDir . '/' . $filename;

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $destination)
            : copy($tmpPath, $destination);

        if (!$moved) {
            throw new RuntimeException('Não foi possível gravar a imagem enviada no servidor.');
        }

        return '/uploads/' . $filename;
    }

    /**
     * Normaliza $_FILES['images'] múltiplo para lista de arquivos individuais.
     */
    public function normalizeMultipleFiles(?array $files): array
    {
        if ($files === null || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return ((int) ($files['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) ? [$files] : [];
        }
        $normalized = [];
        $count = count($files['name']);
        for ($i = 0; $i < $count; $i++) {
            if ((int) $files['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $normalized[] = [
                'name' => $files['name'][$i],
                'type' => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error' => $files['error'][$i],
                'size' => $files['size'][$i],
            ];
        }
        return $normalized;
    }

    public function deletePublicFile(?string $relativePath): void
    {
        if (!$relativePath || !str_starts_with($relativePath, '/uploads/')) {
            return;
        }
        $full = realpath(dirname(__DIR__) . $relativePath);
        $uploadsRoot = realpath(dirname(__DIR__) . '/uploads');
        if ($full && $uploadsRoot && str_starts_with($full, $uploadsRoot) && is_file($full)) {
            @unlink($full);
        }
    }
}

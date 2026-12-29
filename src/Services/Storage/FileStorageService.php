<?php

declare(strict_types=1);

namespace App\Services\Storage;

use finfo;
use RuntimeException;

final class FileStorageService
{
    private const int MAX_IMAGE_BYTES = 2_097_152; // 2 Mo

    /** @var array<string, string> */
    private const array ALLOWED_MIMES = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
    ];

    /**
     * @param array<string, mixed> $file Entrée $_FILES['logo']
     */
    public function storeLogo(array $file): string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur lors du téléversement du fichier.');
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            throw new RuntimeException('Fichier téléversé invalide.');
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_BYTES) {
            throw new RuntimeException('Le fichier ne doit pas dépasser 2 Mo.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($tmpPath);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            throw new RuntimeException('Format non autorisé. Utilisez PNG, JPG ou WebP.');
        }

        $extension = self::ALLOWED_MIMES[$mime];
        $filename = $this->generateUuid() . '.' . $extension;
        $targetDir = $this->logosDir();
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $destination = $targetDir . '/' . $filename;
        if (!move_uploaded_file($tmpPath, $destination)) {
            throw new RuntimeException('Impossible d\'enregistrer le fichier sur le serveur.');
        }

        return $filename;
    }

    public function deleteLogo(?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $safe = basename($filename);
        $path = $this->logosDir() . '/' . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * @return array{path: string, mime: string}|null
     */
    public function resolveLogo(string $filename): ?array
    {
        $safe = basename($filename);
        if ($safe !== $filename || !preg_match('/^[a-f0-9\-]{36}\.(png|jpg|webp)$/', $safe)) {
            return null;
        }

        $path = $this->logosDir() . '/' . $safe;
        if (!is_file($path)) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($path);
        if (!isset(self::ALLOWED_MIMES[$mime])) {
            return null;
        }

        return ['path' => $path, 'mime' => $mime];
    }

    private function logosDir(): string
    {
        return (string) config('app.paths.storage') . '/logos';
    }

    private function generateUuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}

<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;

final class SpriteUploadValidator
{
    public const int MAX_FILE_SIZE_BYTES = 5 * 1024 * 1024;
    public const array ALLOWED_MIME_TYPES = ['image/png', 'image/gif', 'image/webp', 'image/jpeg'];

    public function validate(UploadedFile $file): SpriteUploadResult
    {
        if (!$file->isValid()) {
            return SpriteUploadResult::error('Upload failed: ' . $file->getErrorMessage());
        }

        if ($file->getSize() > self::MAX_FILE_SIZE_BYTES) {
            return SpriteUploadResult::error(sprintf(
                'File too large (%s), maximum is %s',
                $this->formatBytes($file->getSize()),
                $this->formatBytes(self::MAX_FILE_SIZE_BYTES),
            ));
        }

        $path = $file->getPathname();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime === false) {
            return SpriteUploadResult::error('Could not determine file type');
        }

        if (!\in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            return SpriteUploadResult::error(sprintf(
                'Unsupported file type "%s", allowed: %s',
                $mime,
                implode(', ', self::ALLOWED_MIME_TYPES),
            ));
        }

        $info = getimagesize($path);
        if ($info === false) {
            return SpriteUploadResult::error('File is not a valid image');
        }

        return SpriteUploadResult::success($info[0], $info[1], $mime);
    }

    private function formatBytes(int $bytes): string
    {
        return match (true) {
            $bytes >= 1024 * 1024 => sprintf('%.1f MB', $bytes / (1024 * 1024)),
            $bytes >= 1024 => sprintf('%.1f KB', $bytes / 1024),
            default => $bytes . ' B',
        };
    }
}

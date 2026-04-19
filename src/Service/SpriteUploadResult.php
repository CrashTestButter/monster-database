<?php

declare(strict_types=1);

namespace App\Service;

final readonly class SpriteUploadResult
{
    private function __construct(
        public bool $ok,
        public ?string $error = null,
        public ?int $width = null,
        public ?int $height = null,
        public ?string $mime = null,
    ) {}

    public static function error(string $message): self
    {
        return new self(ok: false, error: $message);
    }

    public static function success(int $width, int $height, string $mime): self
    {
        return new self(ok: true, width: $width, height: $height, mime: $mime);
    }
}

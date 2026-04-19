<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Monster;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class SpriteManager
{
    private readonly string $spritesDir;

    public function __construct(
        #[Autowire('%kernel.project_dir%')] string $projectDir,
        private readonly HttpClientInterface $httpClient,
        private readonly SpriteMetaValidator $spriteMetaValidator,
    ) {
        $this->spritesDir = $projectDir . '/public/uploads/sprites';
    }

    public function getSpritePath(Monster $monster, string $type): ?string
    {
        $filename = match ($type) {
            'battle' => $monster->getSpriteBattle(),
            'dungeon' => $monster->getSpriteDungeon(),
            'sheet' => $monster->getSpriteSheet(),
            default => null,
        };
        if ($filename === null) {
            return null;
        }

        $path = $this->spritesDir . '/' . $filename;
        return file_exists($path) ? $path : null;
    }

    public function upload(Monster $monster, string $type, UploadedFile $file): string
    {
        $this->ensureDirectory();

        $extension = $file->guessExtension() ?? $file->getClientOriginalExtension() ?: 'png';
        $filename = $this->buildFilename($monster, $type, $extension);

        $this->deleteSprite($monster, $type);
        $file->move($this->spritesDir, $filename);
        $this->setSpriteFilename($monster, $type, $filename);

        return $filename;
    }

    public function saveFromPath(Monster $monster, string $type, string $sourcePath): string
    {
        $this->ensureDirectory();

        $extension = pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'png';
        $filename = $this->buildFilename($monster, $type, $extension);

        $this->deleteSprite($monster, $type);
        copy($sourcePath, $this->spritesDir . '/' . $filename);
        $this->setSpriteFilename($monster, $type, $filename);

        return $filename;
    }

    public function saveFromUrl(Monster $monster, string $type, string $url): ?string
    {
        $this->ensureDirectory();

        try {
            $response = $this->httpClient->request('GET', $url, [
                'timeout' => 15,
                'headers' => ['User-Agent' => 'MonsterDatabase/1.0 (Lufia 2 fan project)'],
            ]);
            $data = $response->getContent();
        } catch (\Throwable) {
            return null;
        }

        $extension = pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'gif';
        $filename = $this->buildFilename($monster, $type, $extension);

        file_put_contents($this->spritesDir . '/' . $filename, $data);
        $this->setSpriteFilename($monster, $type, $filename);

        return $filename;
    }

    public function handleFormData(
        Monster $monster,
        ?UploadedFile $sheetFile,
        ?UploadedFile $battleFile,
        ?UploadedFile $dungeonFile,
        ?int $frameWidth,
        ?int $frameHeight,
        ?int $columns,
        ?int $rows,
        ?int $animationSpeed,
        ?string $animationsJson,
    ): void {
        if ($sheetFile) {
            $this->upload($monster, 'sheet', $sheetFile);
        }
        if ($battleFile) {
            $this->upload($monster, 'battle', $battleFile);
        }
        if ($dungeonFile) {
            $this->upload($monster, 'dungeon', $dungeonFile);
        }

        if ($frameWidth || $frameHeight || $columns || $rows) {
            $meta = $monster->getSpriteMeta() ?? [];
            if ($frameWidth) {
                $meta['frameWidth'] = $frameWidth;
            }
            if ($frameHeight) {
                $meta['frameHeight'] = $frameHeight;
            }
            if ($columns) {
                $meta['columns'] = $columns;
            }
            if ($rows) {
                $meta['rows'] = $rows;
            }
            if ($animationSpeed) {
                $meta['animationSpeed'] = $animationSpeed;
            }

            if ($animationsJson) {
                try {
                    $animations = json_decode($animationsJson, true, flags: JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    $animations = null;
                }
                if (\is_array($animations) && \count($animations) > 0) {
                    $meta['animations'] = $animations;
                }
            }

            if ($this->spriteMetaValidator->validate($meta) === null) {
                $monster->setSpriteMeta($meta);
            }
        }
    }

    public function deleteSprite(Monster $monster, string $type): void
    {
        $filename = match ($type) {
            'battle' => $monster->getSpriteBattle(),
            'dungeon' => $monster->getSpriteDungeon(),
            'sheet' => $monster->getSpriteSheet(),
            default => null,
        };
        if ($filename === null) {
            return;
        }

        $path = $this->spritesDir . '/' . $filename;
        if (file_exists($path)) {
            unlink($path);
        }

        $this->setSpriteFilename($monster, $type, null);
    }

    public function deleteAllSprites(Monster $monster): void
    {
        $this->deleteSprite($monster, 'battle');
        $this->deleteSprite($monster, 'dungeon');
        $this->deleteSprite($monster, 'sheet');
    }

    private function setSpriteFilename(Monster $monster, string $type, ?string $filename): void
    {
        match ($type) {
            'battle' => $monster->setSpriteBattle($filename),
            'dungeon' => $monster->setSpriteDungeon($filename),
            'sheet' => $monster->setSpriteSheet($filename),
        };
    }

    private function ensureDirectory(): void
    {
        if (!is_dir($this->spritesDir)) {
            mkdir($this->spritesDir, 0755, true);
        }
    }

    private function buildFilename(Monster $monster, string $type, string $extension): string
    {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($monster->getName()));
        $slug = trim($slug, '-');
        $id = $monster->getId() ?? bin2hex(random_bytes(4));
        return $slug . '-' . $id . '-' . $type . '.' . $extension;
    }
}

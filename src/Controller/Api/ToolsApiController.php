<?php

declare(strict_types=1);

namespace App\Controller\Api;

use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/tools', name: 'tools_')]
#[OA\Tag(name: 'Tools')]
class ToolsApiController extends AbstractController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')] private readonly string $projectDir,
    ) {}

    #[Route('/split-sprite-map', name: 'split_sprite_map', methods: ['POST'])]
    #[OA\Post(
        path: '/api/v2/tools/split-sprite-map',
        summary: 'Split a sprite map into individual frames',
        description: 'Cuts a sprite sheet into individual PNG frames using a configurable grid. Returns URLs to each frame, which can then be contributed to the sprite pool or downloaded individually.',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\MediaType(
                mediaType: 'multipart/form-data',
                schema: new OA\Schema(
                    required: ['sprite_map', 'frame_width', 'frame_height', 'columns', 'rows'],
                    properties: [
                        new OA\Property(property: 'sprite_map', type: 'string', format: 'binary', description: 'Source sprite sheet image (PNG/GIF/WebP/JPEG)'),
                        new OA\Property(property: 'frame_width', type: 'integer', example: 48, description: 'Width of each frame in pixels'),
                        new OA\Property(property: 'frame_height', type: 'integer', example: 48, description: 'Height of each frame in pixels'),
                        new OA\Property(property: 'columns', type: 'integer', example: 4, description: 'Number of columns in the grid'),
                        new OA\Property(property: 'rows', type: 'integer', example: 4, description: 'Number of rows in the grid'),
                        new OA\Property(property: 'padding', type: 'integer', example: 0, description: 'Pixels of padding between frames'),
                        new OA\Property(property: 'margin', type: 'integer', example: 0, description: 'Pixels of margin around the entire sheet'),
                        new OA\Property(property: 'skip_empty', type: 'boolean', example: false, description: 'Skip fully transparent frames'),
                    ],
                ),
            ),
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: 'Split result',
                content: new OA\JsonContent(properties: [
                    new OA\Property(property: 'extracted', type: 'integer', example: 12),
                    new OA\Property(property: 'outputDir', type: 'string', example: '/uploads/split/'),
                    new OA\Property(
                        property: 'files',
                        type: 'array',
                        items: new OA\Items(properties: [
                            new OA\Property(property: 'index', type: 'integer'),
                            new OA\Property(property: 'filename', type: 'string', example: 'split_001.png'),
                            new OA\Property(property: 'url', type: 'string', example: '/uploads/split/split_001.png'),
                            new OA\Property(property: 'row', type: 'integer'),
                            new OA\Property(property: 'col', type: 'integer'),
                        ]),
                    ),
                ]),
            ),
            new OA\Response(response: 400, description: 'Missing file or required parameters, or invalid image', content: new OA\JsonContent(properties: [new OA\Property(property: 'error', type: 'string')])),
        ],
    )]
    public function splitSpriteMap(Request $request): JsonResponse
    {
        $file = $request->files->get('sprite_map');
        if (!$file) {
            return $this->json(['error' => 'No file uploaded'], Response::HTTP_BAD_REQUEST);
        }

        $fw = $request->request->getInt('frame_width');
        $fh = $request->request->getInt('frame_height');
        $cols = $request->request->getInt('columns');
        $rows = $request->request->getInt('rows');
        $padding = $request->request->getInt('padding', 0);
        $margin = $request->request->getInt('margin', 0);
        $skipEmpty = (bool) $request->request->get('skip_empty', false);

        if (!$fw || !$fh || !$cols || !$rows) {
            return $this->json(['error' => 'frame_width, frame_height, columns, and rows are required'], Response::HTTP_BAD_REQUEST);
        }

        $imageInfo = getimagesize($file->getPathname());
        if (!$imageInfo) {
            return $this->json(['error' => 'Invalid image file'], Response::HTTP_BAD_REQUEST);
        }

        $source = $this->loadImage($file->getPathname(), $imageInfo[2]);
        if (!$source) {
            return $this->json(['error' => 'Failed to load image'], Response::HTTP_BAD_REQUEST);
        }

        $outputDir = $this->projectDir . '/public/uploads/split';
        if (!is_dir($outputDir)) {
            mkdir($outputDir, 0755, true);
        }

        // Clean previous split results
        foreach (glob($outputDir . '/split_*.png') as $old) {
            unlink($old);
        }

        $files = [];
        $extracted = 0;
        $index = 1;

        for ($r = 0; $r < $rows; $r++) {
            for ($c = 0; $c < $cols; $c++) {
                $sx = $margin + $c * ($fw + $padding);
                $sy = $margin + $r * ($fh + $padding);

                $frame = imagecreatetruecolor($fw, $fh);
                imagesavealpha($frame, true);
                imagefill($frame, 0, 0, imagecolorallocatealpha($frame, 0, 0, 0, 127));
                imagecopy($frame, $source, 0, 0, $sx, $sy, $fw, $fh);

                if ($skipEmpty && $this->isFullyTransparent($frame, $fw, $fh)) {
                    imagedestroy($frame);
                    $index++;
                    continue;
                }

                $filename = sprintf('split_%03d.png', $index);
                imagepng($frame, $outputDir . '/' . $filename, 9);
                imagedestroy($frame);

                $files[] = [
                    'index' => $index,
                    'filename' => $filename,
                    'url' => '/uploads/split/' . $filename,
                    'row' => $r,
                    'col' => $c,
                ];

                $extracted++;
                $index++;
            }
        }

        imagedestroy($source);

        return $this->json([
            'extracted' => $extracted,
            'outputDir' => '/uploads/split/',
            'files' => $files,
        ]);
    }

    private function loadImage(string $path, int $type): ?\GdImage
    {
        return match ($type) {
            IMAGETYPE_PNG => imagecreatefrompng($path) ?: null,
            IMAGETYPE_JPEG => imagecreatefromjpeg($path) ?: null,
            IMAGETYPE_WEBP => imagecreatefromwebp($path) ?: null,
            IMAGETYPE_GIF => imagecreatefromgif($path) ?: null,
            default => null,
        };
    }

    private function isFullyTransparent(\GdImage $image, int $width, int $height): bool
    {
        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                $rgba = imagecolorat($image, $x, $y);
                $alpha = ($rgba >> 24) & 0x7F;
                if ($alpha < 127) {
                    return false;
                }
            }
        }
        return true;
    }
}

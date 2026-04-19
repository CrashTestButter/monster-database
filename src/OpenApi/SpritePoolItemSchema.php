<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SpritePoolItem',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'originalName', type: 'string', example: 'hero_001.png'),
        new OA\Property(property: 'width', type: 'integer', example: 48),
        new OA\Property(property: 'height', type: 'integer', example: 48),
        new OA\Property(property: 'license', type: 'string', enum: ['cc0', 'cc-by-4.0'], example: 'cc0'),
        new OA\Property(property: 'creditName', type: 'string', nullable: true, example: 'PixelArtist42'),
        new OA\Property(property: 'shared', type: 'boolean', example: true),
        new OA\Property(property: 'claimed', type: 'boolean', example: false),
        new OA\Property(property: 'expiresAt', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'imageUrl', type: 'string', example: '/api/sprite-pool/1/image'),
        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
final class SpritePoolItemSchema {}

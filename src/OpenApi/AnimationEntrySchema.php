<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'AnimationEntry',
    properties: [
        new OA\Property(property: 'row', type: 'integer', minimum: 0, maximum: 15, example: 0),
        new OA\Property(property: 'frames', type: 'integer', minimum: 1, maximum: 16, example: 3),
        new OA\Property(property: 'loop', type: 'boolean', example: true),
        new OA\Property(property: 'speed', type: 'integer', minimum: 50, maximum: 2000, nullable: true, description: 'Per-animation speed override (ms)'),
    ],
    type: 'object',
)]
final class AnimationEntrySchema {}

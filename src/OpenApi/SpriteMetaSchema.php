<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SpriteMeta',
    description: 'Sprite sheet layout (rpg.actor base format + animations extension)',
    properties: [
        new OA\Property(property: 'frameWidth', type: 'integer', minimum: 1, maximum: 4096, example: 48),
        new OA\Property(property: 'frameHeight', type: 'integer', minimum: 1, maximum: 4096, example: 48),
        new OA\Property(property: 'columns', type: 'integer', minimum: 1, maximum: 4096, example: 3),
        new OA\Property(property: 'rows', type: 'integer', minimum: 1, maximum: 4096, example: 4),
        new OA\Property(property: 'animationSpeed', type: 'integer', minimum: 50, maximum: 2000, example: 150),
        new OA\Property(
            property: 'animations',
            type: 'object',
            additionalProperties: new OA\AdditionalProperties(ref: '#/components/schemas/AnimationEntry'),
            example: ['idle' => ['row' => 0, 'frames' => 3, 'loop' => true]],
        ),
    ],
    type: 'object',
)]
final class SpriteMetaSchema {}

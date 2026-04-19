<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Monster',
    required: ['id', 'name', 'rmmz', 'meta', 'sprites', 'createdAt', 'updatedAt'],
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'name', type: 'string', example: 'Blue Jelly'),
        new OA\Property(property: 'rmmz', ref: '#/components/schemas/RmmzStats'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/MonsterMeta'),
        new OA\Property(property: 'sprites', ref: '#/components/schemas/MonsterSprites'),
        new OA\Property(property: 'createdAt', type: 'string', format: 'date-time'),
        new OA\Property(property: 'updatedAt', type: 'string', format: 'date-time'),
    ],
    type: 'object',
)]
final class MonsterSchema {}

<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MonsterInput',
    required: ['name'],
    properties: [
        new OA\Property(property: 'name', type: 'string', maxLength: 255, example: 'Blue Jelly'),
        new OA\Property(property: 'rmmz', ref: '#/components/schemas/RmmzStats'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/MonsterMeta'),
    ],
    type: 'object',
)]
final class MonsterInputSchema {}

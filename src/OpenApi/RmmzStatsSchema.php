<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'RmmzStats',
    description: 'RPG Maker MZ stat block (all 18 fields)',
    properties: [
        new OA\Property(property: 'level', type: 'integer', example: 5),
        new OA\Property(property: 'class', type: 'string', example: ''),
        new OA\Property(property: 'xp', type: 'integer', example: 200),
        new OA\Property(property: 'hp', type: 'integer', example: 150),
        new OA\Property(property: 'maxHp', type: 'integer', example: 150),
        new OA\Property(property: 'mp', type: 'integer', example: 0),
        new OA\Property(property: 'maxMp', type: 'integer', example: 0),
        new OA\Property(property: 'tp', type: 'integer', example: 0),
        new OA\Property(property: 'maxTp', type: 'integer', example: 100),
        new OA\Property(property: 'atk', type: 'integer', example: 40),
        new OA\Property(property: 'def', type: 'integer', example: 30),
        new OA\Property(property: 'mat', type: 'integer', example: 0),
        new OA\Property(property: 'mdf', type: 'integer', example: 0),
        new OA\Property(property: 'agi', type: 'integer', example: 10),
        new OA\Property(property: 'luk', type: 'integer', example: 5),
        new OA\Property(property: 'hit', type: 'integer', minimum: 0, maximum: 100, example: 95),
        new OA\Property(property: 'eva', type: 'integer', minimum: 0, maximum: 100, example: 5),
        new OA\Property(property: 'cri', type: 'integer', minimum: 0, maximum: 100, example: 4),
    ],
    type: 'object',
)]
final class RmmzStatsSchema {}

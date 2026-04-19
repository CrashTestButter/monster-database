<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MonsterMeta',
    properties: [
        new OA\Property(property: 'gold', type: 'integer', example: 50),
        new OA\Property(property: 'itemsDropped', type: 'array', items: new OA\Items(type: 'string')),
        new OA\Property(property: 'location', type: 'string', nullable: true, example: 'Cave'),
        new OA\Property(property: 'specialAttacks', type: 'array', items: new OA\Items(type: 'string')),
    ],
    type: 'object',
)]
final class MonsterMetaSchema {}

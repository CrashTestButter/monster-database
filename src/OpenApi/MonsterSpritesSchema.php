<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'MonsterSprites',
    properties: [
        new OA\Property(property: 'battle', type: 'string', nullable: true, example: '/api/monsters/1/sprite/battle'),
        new OA\Property(property: 'dungeon', type: 'string', nullable: true, example: '/api/monsters/1/sprite/dungeon'),
        new OA\Property(property: 'sheet', type: 'string', nullable: true, example: '/api/monsters/1/sprite/sheet'),
        new OA\Property(property: 'meta', ref: '#/components/schemas/SpriteMeta', nullable: true),
        new OA\Property(
            property: 'credits',
            type: 'object',
            nullable: true,
            additionalProperties: new OA\AdditionalProperties(ref: '#/components/schemas/SpriteCredit'),
        ),
    ],
    type: 'object',
)]
final class MonsterSpritesSchema {}

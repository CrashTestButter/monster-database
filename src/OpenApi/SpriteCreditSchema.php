<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'SpriteCredit',
    properties: [
        new OA\Property(property: 'name', type: 'string', example: 'PixelArtist42'),
        new OA\Property(property: 'license', type: 'string', example: 'cc0'),
    ],
    type: 'object',
)]
final class SpriteCreditSchema {}

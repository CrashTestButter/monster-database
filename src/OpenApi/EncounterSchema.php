<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Encounter',
    required: ['monsters', 'count', 'dr_range', 'total_dr'],
    properties: [
        new OA\Property(property: 'monsters', type: 'array', items: new OA\Items(ref: '#/components/schemas/Monster')),
        new OA\Property(property: 'count', type: 'integer', example: 4),
        new OA\Property(
            property: 'dr_range',
            required: ['min', 'max'],
            properties: [
                new OA\Property(property: 'min', type: 'integer', example: 3),
                new OA\Property(property: 'max', type: 'integer', example: 7),
            ],
            type: 'object',
        ),
        new OA\Property(property: 'total_dr', type: 'integer', example: 18),
    ],
    type: 'object',
)]
final class EncounterSchema {}

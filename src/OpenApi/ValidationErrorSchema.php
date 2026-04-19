<?php

declare(strict_types=1);

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'ValidationError',
    properties: [
        new OA\Property(property: 'error', type: 'string', example: 'Validation failed'),
        new OA\Property(
            property: 'violations',
            type: 'array',
            items: new OA\Items(
                properties: [
                    new OA\Property(property: 'field', type: 'string', example: 'name'),
                    new OA\Property(property: 'message', type: 'string', example: 'This value should not be blank.'),
                ],
            ),
        ),
    ],
    type: 'object',
)]
final class ValidationErrorSchema {}

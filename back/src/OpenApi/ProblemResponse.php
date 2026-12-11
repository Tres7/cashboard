<?php

namespace App\OpenApi;

use OpenApi\Spec as OA;
use Symfony\Component\DependencyInjection\Attribute\Exclude;

#[\Attribute(\Attribute::TARGET_METHOD | \Attribute::IS_REPEATABLE)]
#[Exclude]
final class ProblemResponse extends OA\Response
{
    public function __construct(int $status, string $description)
    {
        parent::__construct(
            response: $status,
            description: $description,
            content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problem'),
            ),
        );
    }
}

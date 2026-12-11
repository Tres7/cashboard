<?php

namespace App\DTO\Response;

use App\Entity\ResourceCategory;
use OpenApi\Spec as OA;

#[OA\Schema(required: ['items', 'page', 'pageSize', 'total'])]
final readonly class ResourceCategoryPageResponse
{
    /** @param list<ResourceCategoryResponse> $items */
    public function __construct(
        #[OA\Property(schema: new OA\Schema(type: 'array', items: new OA\Schema(ref: ResourceCategoryResponse::class)))]
        public array $items,
        #[OA\Property(schema: new OA\Schema(type: 'integer', minimum: 1))]
        public int $page,
        #[OA\Property(schema: new OA\Schema(type: 'integer', minimum: 1))]
        public int $pageSize,
        #[OA\Property(schema: new OA\Schema(type: 'integer', minimum: 0))]
        public int $total,
    ) {
    }

    /** @param list<ResourceCategory> $categories */
    public static function fromCategories(array $categories, int $page, int $pageSize, int $total): self
    {
        return new self(array_map(ResourceCategoryResponse::fromCategory(...), $categories), $page, $pageSize, $total);
    }
}

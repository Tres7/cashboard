<?php

namespace App\DTO\Response;

use App\Entity\ResourceCategory;
use App\Enum\CategoryKind;
use OpenApi\Spec as OA;

#[OA\Schema(required: ['id', 'name', 'kind', 'resourceId'])]
final readonly class ResourceCategoryResponse
{
    public function __construct(
        #[OA\Property(schema: new OA\Schema(type: 'string', format: 'uuid'))]
        public string $id,
        #[OA\Property(schema: new OA\Schema(type: 'string', example: 'Courses'))]
        public string $name,
        #[OA\Property(schema: new OA\Schema(ref: CategoryKind::class))]
        public CategoryKind $kind,
        #[OA\Property(schema: new OA\Schema(type: 'string', format: 'uuid'))]
        public string $resourceId,
    ) {
    }

    public static function fromCategory(ResourceCategory $category): self
    {
        $id = $category->getId()
            ?? throw new \LogicException('A persisted category must have an ID.');
        $resourceId = $category->getResource()->getId()
            ?? throw new \LogicException('The resource of a persisted category must have an ID.');

        return new self(
            $id->toRfc4122(),
            $category->getName(),
            $category->getKind(),
            $resourceId->toRfc4122(),
        );
    }
}

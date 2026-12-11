<?php

namespace App\DTO\Response;

use App\Entity\UserCategory;
use App\Enum\CategoryKind;
use OpenApi\Spec as OA;

#[OA\Schema(required: ['id', 'name', 'kind'])]
final readonly class UserCategoryResponse
{
    public function __construct(
        #[OA\Property(schema: new OA\Schema(type: 'string', format: 'uuid'))]
        public string $id,
        #[OA\Property(schema: new OA\Schema(type: 'string', example: 'Courses'))]
        public string $name,
        #[OA\Property(schema: new OA\Schema(ref: CategoryKind::class))]
        public CategoryKind $kind,
    ) {
    }

    public static function fromCategory(UserCategory $category): self
    {
        $id = $category->getId()
            ?? throw new \LogicException('A persisted user category must have an ID.');

        return new self($id->toRfc4122(), $category->getName(), $category->getKind());
    }
}

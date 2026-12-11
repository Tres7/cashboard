<?php

namespace App\DTO;

use App\Domain\CategoryName;
use App\Enum\CategoryKind;
use OpenApi\Spec as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(required: ['resourceId', 'name', 'kind'], additionalProperties: false)]
final class CreateResourceCategoryDTO
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        #[OA\Property(schema: new OA\Schema(type: 'string', format: 'uuid'))]
        public readonly string $resourceId,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: CategoryName::MAX_LENGTH, normalizer: 'trim')]
        #[OA\Property(schema: new OA\Schema(type: 'string', minLength: 1, maxLength: CategoryName::MAX_LENGTH))]
        public readonly string $name,
        #[OA\Property(schema: new OA\Schema(ref: CategoryKind::class))]
        public readonly CategoryKind $kind,
    ) {
    }
}

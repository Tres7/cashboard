<?php

namespace App\DTO;

use App\Entity\AbstractCategory;
use App\Enum\CategoryKind;
use OpenApi\Spec as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(required: ['name', 'kind'], additionalProperties: false)]
final class CreateCategoryDTO
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: AbstractCategory::MAX_NAME_LENGTH, normalizer: 'trim')]
        #[OA\Property(schema: new OA\Schema(type: 'string', minLength: 1, maxLength: AbstractCategory::MAX_NAME_LENGTH))]
        public readonly string $name,
        #[OA\Property(schema: new OA\Schema(ref: CategoryKind::class))]
        public readonly CategoryKind $kind,
    ) {
    }
}

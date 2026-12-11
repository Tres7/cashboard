<?php

namespace App\DTO;

use App\Entity\AbstractCategory;
use OpenApi\Spec as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(required: ['name'], additionalProperties: false)]
final class RenameCategoryDTO
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: AbstractCategory::MAX_NAME_LENGTH, normalizer: 'trim')]
        #[OA\Property(schema: new OA\Schema(type: 'string', minLength: 1, maxLength: AbstractCategory::MAX_NAME_LENGTH))]
        public readonly string $name,
    ) {
    }
}

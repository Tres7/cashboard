<?php

namespace App\DTO;

use App\Domain\CategoryName;
use App\Enum\CategoryKind;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateResourceCategoryDTO
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public readonly string $resourceId,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: CategoryName::MAX_LENGTH, normalizer: 'trim')]
        public readonly string $name,
        public readonly CategoryKind $kind,
    ) {
    }
}

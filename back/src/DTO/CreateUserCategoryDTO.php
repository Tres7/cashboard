<?php

namespace App\DTO;

use App\Domain\CategoryName;
use App\Enum\CategoryKind;
use Symfony\Component\Validator\Constraints as Assert;

final class CreateUserCategoryDTO
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: CategoryName::MAX_LENGTH, normalizer: 'trim')]
        public readonly string $name,
        public readonly CategoryKind $kind,
    ) {
    }
}

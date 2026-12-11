<?php

namespace App\DTO;

use App\Domain\CategoryName;
use Symfony\Component\Validator\Constraints as Assert;

final class RenameCategoryDTO
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: CategoryName::MAX_LENGTH, normalizer: 'trim')]
        public readonly string $name,
    ) {
    }
}

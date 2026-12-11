<?php

namespace App\DTO;

use App\Enum\CategoryKind;
use Symfony\Component\Validator\Constraints as Assert;

final class CategoryListQueryDTO
{
    public function __construct(
        #[Assert\Positive]
        public readonly int $page = 1,
        #[Assert\Positive]
        public readonly int $pageSize = 10,
        public readonly CategoryKind $kind = CategoryKind::EXPENSE,
    ) {
    }
}

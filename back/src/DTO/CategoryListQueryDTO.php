<?php

namespace App\DTO;

use App\Enum\CategoryKind;
use Symfony\Component\Validator\Constraints as Assert;

final class CategoryListQueryDTO
{
    public const DEFAULT_PAGE = 1;
    public const DEFAULT_PAGE_SIZE = 10;
    public const DEFAULT_KIND = CategoryKind::EXPENSE;

    public function __construct(
        #[Assert\Positive]
        public readonly int $page = self::DEFAULT_PAGE,
        #[Assert\Positive]
        public readonly int $pageSize = self::DEFAULT_PAGE_SIZE,
        public readonly CategoryKind $kind = self::DEFAULT_KIND,
    ) {
    }
}

<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateResourceDTO
{
    /** @param list<string> $userCategoryIds */
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255, normalizer: 'trim')]
        public readonly string $name = '',

        #[Assert\Type('bool')]
        public readonly bool $isShared = false,

        #[Assert\Type('list')]
        #[Assert\All([new Assert\NotBlank(), new Assert\Uuid()])]
        public readonly array $userCategoryIds = [],
    ) {}
}

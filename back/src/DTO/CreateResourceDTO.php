<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final class CreateResourceDTO
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        public readonly string $name = '',

        #[Assert\Type('bool')]
        public readonly bool $isShared = false,
    ) {}
}
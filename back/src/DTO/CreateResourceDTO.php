<?php

namespace App\DTO;

use OpenApi\Spec as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(required: ['name'])]
final class CreateResourceDTO
{
    /** @param list<string> $userCategoryIds */
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255, normalizer: 'trim')]
        #[OA\Property(schema: new OA\Schema(type: 'string', minLength: 1, maxLength: 255))]
        public readonly string $name = '',

        #[Assert\Type('bool')]
        #[OA\Property(schema: new OA\Schema(type: 'boolean', default: false))]
        public readonly bool $isShared = false,

        #[Assert\Type('list')]
        #[Assert\All([new Assert\NotBlank(), new Assert\Uuid()])]
        #[OA\Property(schema: new OA\Schema(type: 'array', items: new OA\Schema(type: 'string', format: 'uuid'), default: []))]
        public readonly array $userCategoryIds = [],
    ) {}
}

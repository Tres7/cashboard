<?php

namespace App\Entity;

use App\Domain\CategoryName;
use App\Enum\CategoryKind;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class AbstractCategory
{
    #[ORM\Column(type: Types::TEXT)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, enumType: CategoryKind::class)]
    private CategoryKind $kind;

    protected function __construct(string $name, CategoryKind $kind)
    {
        $this->name = CategoryName::normalize($name);
        $this->kind = $kind;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getKind(): CategoryKind
    {
        return $this->kind;
    }

    public function rename(string $name): void
    {
        $this->name = CategoryName::normalize($name);
    }

    public function hasSameNameAndKind(string $name, CategoryKind $kind): bool
    {
        return $this->name === CategoryName::normalize($name) && $this->kind === $kind;
    }
}

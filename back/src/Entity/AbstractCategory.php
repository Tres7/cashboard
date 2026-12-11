<?php

namespace App\Entity;

use App\Enum\CategoryKind;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\MappedSuperclass]
abstract class AbstractCategory
{
    public const MAX_NAME_LENGTH = 255;

    #[ORM\Column(type: Types::TEXT)]
    private string $name;

    #[ORM\Column(type: Types::TEXT, enumType: CategoryKind::class)]
    private CategoryKind $kind;

    protected function __construct(string $name, CategoryKind $kind)
    {
        $this->name = self::normalize($name);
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
        $this->name = self::normalize($name);
    }

    public function hasSameNameAndKind(string $name, CategoryKind $kind): bool
    {
        return $this->name === self::normalize($name) && $this->kind === $kind;
    }

    private static function normalize(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('A category name cannot be blank.');
        }

        if (mb_strlen($name, 'UTF-8') > self::MAX_NAME_LENGTH) {
            throw new \InvalidArgumentException('A category name cannot exceed '.self::MAX_NAME_LENGTH.' characters.');
        }

        return $name;
    }
}

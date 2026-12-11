<?php

namespace App\Domain;

final class CategoryName
{
    public const MAX_LENGTH = 255;

    public static function normalize(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('A category name cannot be blank.');
        }

        if (mb_strlen($name, 'UTF-8') > self::MAX_LENGTH) {
            throw new \InvalidArgumentException('A category name cannot exceed '.self::MAX_LENGTH.' characters.');
        }

        return $name;
    }
}

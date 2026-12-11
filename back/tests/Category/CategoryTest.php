<?php

declare(strict_types=1);

namespace App\Tests\Category;

use App\Entity\ResourceCategory;
use App\Entity\Resources;
use App\Entity\User;
use App\Entity\UserCategory;
use App\Enum\CategoryKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CategoryTest extends TestCase
{
    public function testCategoryIdentityUsesTheTrimmedNameAndKind(): void
    {
        $category = new UserCategory(new User(), " \tCourses\n", CategoryKind::EXPENSE);

        self::assertSame('Courses', $category->getName());
        self::assertTrue($category->hasSameNameAndKind(' Courses ', CategoryKind::EXPENSE));
        self::assertFalse($category->hasSameNameAndKind('Courses', CategoryKind::INCOME));
        self::assertFalse($category->hasSameNameAndKind('Transport', CategoryKind::EXPENSE));
    }

    public function testCopiesAndOriginalCanBeRenamedIndependently(): void
    {
        $owner = new User();
        $original = new UserCategory($owner, 'Salaire', CategoryKind::INCOME);
        $firstResource = new Resources();
        $secondResource = new Resources();
        $firstCopy = $original->copyToResource($firstResource);
        $secondCopy = $original->copyToResource($secondResource);

        self::assertTrue($firstCopy->hasSameNameAndKind('Salaire', CategoryKind::INCOME));
        self::assertTrue($secondCopy->hasSameNameAndKind('Salaire', CategoryKind::INCOME));

        $original->rename('  Revenus  ');

        self::assertSame('Salaire', $firstCopy->getName());
        self::assertSame('Salaire', $secondCopy->getName());

        $firstCopy->rename('  Salaire du compte  ');

        self::assertTrue($original->hasSameNameAndKind('Revenus', CategoryKind::INCOME));
        self::assertSame($owner, $original->getOwner());
        self::assertTrue($firstCopy->hasSameNameAndKind('Salaire du compte', CategoryKind::INCOME));
        self::assertSame($firstResource, $firstCopy->getResource());
        self::assertTrue($secondCopy->hasSameNameAndKind('Salaire', CategoryKind::INCOME));
        self::assertSame($secondResource, $secondCopy->getResource());
    }

    public function testCategoryNameLimitCountsCharactersAfterTrimming(): void
    {
        $name = str_repeat('é', 255);
        $category = new ResourceCategory(new Resources(), " $name ", CategoryKind::EXPENSE);

        self::assertTrue($category->hasSameNameAndKind($name, CategoryKind::EXPENSE));
    }

    #[DataProvider('invalidNames')]
    public function testCannotCreateACategoryWithAnInvalidName(string $name): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new UserCategory(new User(), $name, CategoryKind::EXPENSE);
    }

    #[DataProvider('invalidNames')]
    public function testRejectedRenamePreservesTheCurrentName(string $name): void
    {
        $category = new ResourceCategory(new Resources(), 'Courses', CategoryKind::EXPENSE);

        $this->expectException(\InvalidArgumentException::class);

        try {
            $category->rename($name);
        } finally {
            self::assertTrue($category->hasSameNameAndKind('Courses', CategoryKind::EXPENSE));
        }
    }

    public static function invalidNames(): iterable
    {
        yield 'blank name' => [" \t\n "];
        yield '256 characters' => [str_repeat('é', 256)];
    }
}

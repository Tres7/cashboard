<?php

declare(strict_types=1);

namespace App\Tests\Category;

use App\Entity\User;
use App\Entity\UserCategory;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\UserCategoryRepository;
use App\Service\UserCategoryService;
use Doctrine\DBAL\Driver\AbstractException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class UserCategoryServiceTest extends TestCase
{
    public function testCreatesAndSavesTheNormalizedCategoryForTheOwner(): void
    {
        $owner = new User();
        $repository = $this->createMock(UserCategoryRepository::class);
        $saved = null;
        $repository->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (UserCategory $category) use (&$saved): void {
                $saved = $category;
            });

        $created = new UserCategoryService($repository)->create($owner, ' Courses ', CategoryKind::EXPENSE);

        self::assertSame($created, $saved);
        self::assertSame($owner, $created->getOwner());
        self::assertTrue($created->hasSameNameAndKind('Courses', CategoryKind::EXPENSE));
    }

    public function testListingPassesTheOwnerKindAndPageAndPreservesTheTotal(): void
    {
        $owner = new User();
        $category = new UserCategory($owner, 'Salaire', CategoryKind::INCOME);
        $repository = $this->createMock(UserCategoryRepository::class);
        $repository->expects(self::once())
            ->method('findPageForOwner')
            ->with(self::identicalTo($owner), CategoryKind::INCOME, 2, 3)
            ->willReturn(['items' => [$category], 'total' => 4]);

        $page = new UserCategoryService($repository)->listFor($owner, CategoryKind::INCOME, 2, 3);

        self::assertSame(['items' => [$category], 'total' => 4], $page);
    }

    public function testRenamesTheOwnedCategoryAndKeepsItsKind(): void
    {
        $owner = new User();
        $category = new UserCategory($owner, 'Courses', CategoryKind::EXPENSE);
        $id = Uuid::v7();
        $repository = $this->createMock(UserCategoryRepository::class);
        $repository->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => $id, 'owner' => $owner])
            ->willReturn($category);
        $repository->expects(self::once())
            ->method('save')
            ->willReturnCallback(static function (UserCategory $saved) use ($category): void {
                self::assertSame($category, $saved);
                self::assertSame('Alimentation', $saved->getName());
            });

        $renamed = new UserCategoryService($repository)->rename($owner, $id->toRfc4122(), '  Alimentation  ');

        self::assertSame($category, $renamed);
        self::assertTrue($renamed->hasSameNameAndKind('Alimentation', CategoryKind::EXPENSE));
    }

    public function testDeletesTheCategoryFoundForTheOwner(): void
    {
        $owner = new User();
        $category = new UserCategory($owner, 'Courses', CategoryKind::EXPENSE);
        $id = Uuid::v7();
        $repository = $this->createMock(UserCategoryRepository::class);
        $repository->expects(self::once())
            ->method('findOneBy')
            ->with(['id' => $id, 'owner' => $owner])
            ->willReturn($category);
        $repository->expects(self::once())
            ->method('remove')
            ->with(self::identicalTo($category));

        new UserCategoryService($repository)->delete($owner, $id->toRfc4122());
    }

    public function testRenameReturnsNotFoundWhenTheCategoryIsOutsideTheOwnersScope(): void
    {
        $owner = new User()->setEmail('owner@example.test');
        $otherOwner = new User()->setEmail('other@example.test');
        $otherCategory = new UserCategory($otherOwner, 'Courses', CategoryKind::EXPENSE);
        $id = Uuid::v7();
        $repository = $this->createMock(UserCategoryRepository::class);
        $repository->expects(self::once())
            ->method('findOneBy')
            ->willReturnCallback(static fn (array $criteria): ?UserCategory =>
                ($criteria['owner'] ?? $otherOwner) === $otherOwner ? $otherCategory : null
            );
        $repository->expects(self::never())->method('save');

        try {
            new UserCategoryService($repository)->rename($owner, $id->toRfc4122(), 'Transport');
            self::fail('A category belonging to another owner cannot be renamed.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('user_category_not_found', $problem->problemCode);
            self::assertSame('Courses', $otherCategory->getName());
        }
    }

    public function testInvalidIdReturnsNotFoundWithoutLookingItUpOrDeletingAnything(): void
    {
        $repository = $this->createMock(UserCategoryRepository::class);
        $repository->expects(self::never())->method('findOneBy');
        $repository->expects(self::never())->method('remove');

        try {
            new UserCategoryService($repository)->delete(new User(), 'invalid-id');
            self::fail('An invalid category ID must be treated as not found.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('user_category_not_found', $problem->problemCode);
        }
    }

    #[DataProvider('writesThatCanConflict')]
    public function testDuplicateNameAndKindReturnAConflict(\Closure $write): void
    {
        $owner = new User();
        $repository = $this->createMock(UserCategoryRepository::class);
        $repository->method('findOneBy')->willReturn(new UserCategory($owner, 'Transport', CategoryKind::EXPENSE));
        $repository->expects(self::once())
            ->method('save')
            ->willThrowException(self::uniqueViolation(UserCategory::UNIQUE_OWNER_NAME_KIND));

        try {
            $write(new UserCategoryService($repository), $owner);
            self::fail('A duplicate category must return a conflict.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_CONFLICT, $problem->getStatusCode());
            self::assertSame('user_category_already_exists', $problem->problemCode);
        }
    }

    public static function writesThatCanConflict(): iterable
    {
        yield 'create' => [static fn (UserCategoryService $service, User $owner): UserCategory =>
            $service->create($owner, 'Courses', CategoryKind::EXPENSE)];
        yield 'rename' => [static fn (UserCategoryService $service, User $owner): UserCategory =>
            $service->rename($owner, Uuid::v7()->toRfc4122(), 'Courses')];
    }

    public function testUnrelatedUniqueConstraintIsNotReportedAsACategoryConflict(): void
    {
        $exception = self::uniqueViolation('user_categories_pkey');
        $repository = $this->createStub(UserCategoryRepository::class);
        $repository->method('save')->willThrowException($exception);

        $this->expectExceptionObject($exception);

        new UserCategoryService($repository)->create(new User(), 'Courses', CategoryKind::EXPENSE);
    }

    private static function uniqueViolation(string $constraint): UniqueConstraintViolationException
    {
        $driverException = new class('duplicate key value violates unique constraint "'.$constraint.'"', '23505') extends AbstractException {
        };

        return new UniqueConstraintViolationException($driverException, null);
    }
}

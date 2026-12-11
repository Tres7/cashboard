<?php

declare(strict_types=1);

namespace App\Tests\Category;

use App\Entity\ResourceCategory;
use App\Entity\Resources;
use App\Entity\User;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\ResourceCategoryRepository;
use App\Repository\ResourcesRepository;
use App\Service\ResourceCategoryService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class ResourceCategoryServiceTest extends TestCase
{
    public function testListsCategoriesOfAVisibleArchivedResource(): void
    {
        $user = new User();
        $resourceId = Uuid::v7();
        $resource = new Resources()->setIsArchived(true);
        $category = new ResourceCategory($resource, 'Salaire', CategoryKind::INCOME);
        $resources = $this->createMock(ResourcesRepository::class);
        $resources->expects(self::once())->method('findOneAccessible')
            ->with($resourceId, self::identicalTo($user))->willReturn($resource);
        $categories = $this->createMock(ResourceCategoryRepository::class);
        $categories->expects(self::once())->method('findPageForResource')
            ->with(self::identicalTo($resource), CategoryKind::INCOME, 2, 3)
            ->willReturn(['items' => [$category], 'total' => 4]);

        $page = new ResourceCategoryService($categories, $resources)
            ->listFor($user, $resourceId, CategoryKind::INCOME, 2, 3);

        self::assertSame(['items' => [$category], 'total' => 4], $page);
    }

    public function testCreationReturnsTheExistingCategoryOnDuplicate(): void
    {
        $user = new User();
        $resource = new Resources();
        $existing = new ResourceCategory($resource, 'Courses', CategoryKind::EXPENSE);
        $resources = $this->createStub(ResourcesRepository::class);
        $resources->method('findOneAccessible')->willReturn($resource);
        $categories = $this->createMock(ResourceCategoryRepository::class);
        $categories->expects(self::once())->method('findOrInsert')
            ->willReturnCallback(static function (ResourceCategory $candidate) use ($resource, $existing): array {
                self::assertSame($resource, $candidate->getResource());
                self::assertTrue($candidate->hasSameNameAndKind('Courses', CategoryKind::EXPENSE));

                return ['category' => $existing, 'created' => false];
            });

        $result = new ResourceCategoryService($categories, $resources)
            ->create($user, Uuid::v7(), ' Courses ', CategoryKind::EXPENSE);

        self::assertSame(['category' => $existing, 'created' => false], $result);
    }

    public function testCannotCreateCategoryInAnArchivedResource(): void
    {
        $resources = $this->createStub(ResourcesRepository::class);
        $resources->method('findOneAccessible')->willReturn(new Resources()->setIsArchived(true));
        $categories = $this->createMock(ResourceCategoryRepository::class);
        $categories->expects(self::never())->method('findOrInsert');

        try {
            new ResourceCategoryService($categories, $resources)
                ->create(new User(), Uuid::v7(), 'Courses', CategoryKind::EXPENSE);
            self::fail('An archived resource cannot accept new categories.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_CONFLICT, $problem->getStatusCode());
            self::assertSame('resource_archived', $problem->problemCode);
        }
    }

    public function testCategoryOfAnInvisibleResourceCannotBeDeleted(): void
    {
        $user = new User();
        $resourceId = Uuid::v7();
        $categories = $this->createMock(ResourceCategoryRepository::class);
        $categories->expects(self::never())->method('findOneBy');
        $categories->expects(self::never())->method('remove');
        $resources = $this->createMock(ResourcesRepository::class);
        $resources->expects(self::once())->method('findOneAccessible')
            ->with($resourceId, self::identicalTo($user))->willReturn(null);

        try {
            new ResourceCategoryService($categories, $resources)->delete($user, $resourceId, Uuid::v7());
            self::fail('A category belonging to an invisible resource must be hidden.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('resource_not_found', $problem->problemCode);
        }
    }

    public function testRenameRejectsACategoryThatBelongsToAnotherResource(): void
    {
        $user = new User();
        $resource = new Resources()->setOwnerId($user);
        $resourceId = Uuid::v7();
        $categoryId = Uuid::v7();
        $resources = $this->createMock(ResourcesRepository::class);
        $resources->expects(self::once())->method('findOneAccessible')
            ->with($resourceId, self::identicalTo($user))->willReturn($resource);
        $categories = $this->createMock(ResourceCategoryRepository::class);
        $categories->expects(self::once())->method('findOneBy')
            ->with(self::callback(static fn (array $criteria): bool =>
                ($criteria['id'] ?? null) === $categoryId && ($criteria['resource'] ?? null) === $resource
            ))
            ->willReturn(null);
        $categories->expects(self::never())->method('save');

        try {
            new ResourceCategoryService($categories, $resources)->rename($user, $resourceId, $categoryId, 'Transport');
            self::fail('A category belonging to another resource must be hidden.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('resource_category_not_found', $problem->problemCode);
        }
    }
}

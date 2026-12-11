<?php

declare(strict_types=1);

namespace App\Tests\Category;

use App\Entity\User;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\ResourceCategoryRepository;
use App\Service\ResourceCategoryService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class ResourceCategoryServiceTest extends TestCase
{
    #[DataProvider('categoryOperations')]
    public function testUnavailableCatalogRejectsOperationsBeforeAccessingCategories(\Closure $operation): void
    {
        $repository = $this->createMock(ResourceCategoryRepository::class);
        $repository->expects(self::never())->method('findPageForResource');
        $repository->expects(self::never())->method('findOrInsert');
        $repository->expects(self::never())->method('save');
        $repository->expects(self::never())->method('remove');

        try {
            $operation(new ResourceCategoryService($repository), new User());
            self::fail('An unavailable catalog must reject the operation.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_SERVICE_UNAVAILABLE, $problem->getStatusCode());
            self::assertSame('resource_catalog_unavailable', $problem->problemCode);
        }
    }

    public static function categoryOperations(): iterable
    {
        yield 'list' => [static fn (ResourceCategoryService $service, User $user) =>
            $service->listFor($user, Uuid::v7(), CategoryKind::EXPENSE, 1, 10)];
        yield 'create' => [static fn (ResourceCategoryService $service, User $user) =>
            $service->create($user, Uuid::v7(), 'Courses', CategoryKind::EXPENSE)];
        yield 'rename' => [static fn (ResourceCategoryService $service, User $user) =>
            $service->rename($user, Uuid::v7()->toRfc4122(), 'Transport')];
        yield 'delete' => [static function (ResourceCategoryService $service, User $user): void {
            $service->delete($user, Uuid::v7()->toRfc4122());
        }];
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Resource;

use App\Entity\Resources;
use App\Entity\User;
use App\Exception\ApiProblem;
use App\Repository\ResourcesRepository;
use App\Repository\UserCategoryRepository;
use App\Service\ResourcesService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class ResourcesServiceTest extends TestCase
{
    #[DataProvider('resourceTypes')]
    public function testCreatesAnActiveResourceForItsOwner(bool $isShared): void
    {
        $owner = new User();
        $saved = null;
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())
            ->method('saveWithCategories')
            ->willReturnCallback(static function (Resources $resource, array $categories) use (&$saved): void {
                self::assertSame([], $categories);
                $saved = $resource;
            });

        $resource = $this->service($repository)->create($owner, 'Compte courant', $isShared);

        self::assertSame($resource, $saved);
        self::assertSame($owner, $resource->getOwnerId());
        self::assertSame('Compte courant', $resource->getName());
        self::assertSame($isShared, $resource->isShared());
        self::assertFalse($resource->isArchived());
    }

    public static function resourceTypes(): iterable
    {
        yield 'personal resource' => [false];
        yield 'shared resource' => [true];
    }

    public function testDeletesTheResourceThroughItsRepository(): void
    {
        $resource = new Resources();
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())->method('remove')->with(self::identicalTo($resource));

        $this->service($repository)->delete($resource);
    }

    #[DataProvider('listFilters')]
    public function testListingPassesTheUserAndFiltersToTheRepository(bool $isArchived, ?bool $isShared): void
    {
        $user = new User();
        $resource = new Resources();
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())->method('findAccessibleBy')
            ->with(self::identicalTo($user), $isArchived, $isShared)->willReturn([$resource]);

        self::assertSame([$resource], $this->service($repository)->listResources($user, $isArchived, $isShared));
    }

    public static function listFilters(): iterable
    {
        yield 'active resources' => [false, null];
        yield 'archived resources' => [true, null];
        yield 'active personal resources' => [false, false];
        yield 'archived shared resources' => [true, true];
    }

    public function testFindAccessibleReturnsTheResourceFromTheRepository(): void
    {
        $user = new User();
        $id = Uuid::v7();
        $resource = new Resources();
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())->method('findOneAccessible')
            ->with($id, self::identicalTo($user))->willReturn($resource);

        self::assertSame($resource, $this->service($repository)->findAccessible($id, $user));
    }

    public function testFindAccessibleReturnsNullForAnInvisibleResource(): void
    {
        $repository = $this->createStub(ResourcesRepository::class);
        $repository->method('findOneAccessible')->willReturn(null);

        self::assertNull($this->service($repository)->findAccessible(Uuid::v7(), new User()));
    }

    public function testGetResourceReturnsTheResourceAccessibleToTheUser(): void
    {
        $user = new User();
        $id = Uuid::v7();
        $resource = new Resources();
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())->method('findOneAccessible')
            ->with($id, self::identicalTo($user))->willReturn($resource);

        self::assertSame($resource, $this->service($repository)->getResource($user, $id));
    }

    public function testGetResourceReturnsNotFoundForAnInvisibleResource(): void
    {
        $repository = $this->createStub(ResourcesRepository::class);
        $repository->method('findOneAccessible')->willReturn(null);

        try {
            $this->service($repository)->getResource(new User(), Uuid::v7());
            self::fail('An inaccessible resource must return 404.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('resource_not_found', $problem->problemCode);
        }
    }

    public function testOwnershipUsesTheUserId(): void
    {
        $id = Uuid::v7();
        $owner = $this->createStub(User::class);
        $owner->method('getId')->willReturn($id);
        $sameUser = $this->createStub(User::class);
        $sameUser->method('getId')->willReturn(Uuid::fromString($id->toRfc4122()));
        $otherUser = $this->createStub(User::class);
        $otherUser->method('getId')->willReturn(Uuid::v7());
        $resource = new Resources()->setOwnerId($owner);
        $service = $this->service($this->createStub(ResourcesRepository::class));

        self::assertTrue($service->isOwner($resource, $sameUser));
        self::assertFalse($service->isOwner($resource, $otherUser));
    }

    public function testNewResourceHasNoOperationsAndZeroBalance(): void
    {
        $resource = new Resources();
        $service = $this->service($this->createStub(ResourcesRepository::class));

        self::assertFalse($service->hasOperations($resource));
        self::assertSame(0, $service->getBalance($resource));
    }

    private function service(ResourcesRepository $repository): ResourcesService
    {
        return new ResourcesService($repository, $this->createStub(UserCategoryRepository::class));
    }
}

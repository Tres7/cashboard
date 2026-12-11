<?php

declare(strict_types=1);

namespace App\Tests\Resource;

use App\Entity\Resources;
use App\Entity\User;
use App\Exception\ApiProblem;
use App\Repository\ResourcesRepository;
use App\Service\ResourcesService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;
use PHPUnit\Framework\MockObject\MockObject;

final class ResourcesServiceTest extends TestCase
{
    private EntityManagerInterface&MockObject $entityManager;
    private ResourcesRepository&MockObject $resourcesRepository;
    private ResourcesService $service;

    protected function setUp(): void
    {
        $this->entityManager = $this->createMock(EntityManagerInterface::class);
        $this->resourcesRepository = $this->createMock(ResourcesRepository::class);

        $this->service = new ResourcesService(
            resourcesRepository: $this->resourcesRepository,
            entityManager: $this->entityManager,
        );
    }

    // CREATION

    public function testCreatePersistsAndFlushesSharedResource(): void
    {
        $owner = $this->createStub(User::class);

        $this->entityManager->expects($this->once())
            ->method('persist')
            ->with($this->isInstanceOf(Resources::class));
        $this->entityManager->expects($this->once())
            ->method('flush');

        $resource = $this->service->create($owner, 'Cagnotte Anniversaire Julie', true);

        self::assertSame($owner, $resource->getOwnerId());
        self::assertSame('Cagnotte Anniversaire Julie', $resource->getName());
        self::assertTrue($resource->isShared());
        self::assertFalse($resource->isArchived());
    }

    public function testCreatePersonalResource(): void
    {
        $owner = $this->createStub(User::class);

        $resource = $this->service->create($owner, 'Compte perso', false);

        self::assertFalse($resource->isShared());
        self::assertFalse($resource->isArchived());
    }

    // DELETION

    public function testDeleteRemovesAndFlushesResource(): void
    {
        $resource = new Resources();

        $this->entityManager->expects($this->once())
            ->method('remove')
            ->with($this->identicalTo($resource));
        $this->entityManager->expects($this->once())
            ->method('flush');

        $this->service->delete($resource);
    }

    // verifications used to DELETE a ressource

    public function testFindAccessibleReturnsResourceFromRepository(): void
    {
        $id = Uuid::v7();
        $user = $this->createStub(User::class);
        $resource = new Resources();

        $this->resourcesRepository->expects($this->once())
            ->method('findOneAccessible')
            ->with($id, $user)
            ->willReturn($resource);

        self::assertSame($resource, $this->service->findAccessible($id, $user));
    }

    public function testFindAccessibleReturnsNullWhenNotAccessible(): void
    {
        $this->resourcesRepository->method('findOneAccessible')->willReturn(null);

        self::assertNull($this->service->findAccessible(Uuid::v7(), $this->createStub(User::class)));
    }

    public function testIsOwnerReturnsTrueForOwner(): void
    {
        $id = Uuid::v7();
        $owner = $this->createStub(User::class);
        $owner->method('getId')->willReturn($id);

        $sameUser = $this->createStub(User::class);
        $sameUser->method('getId')->willReturn(Uuid::fromString((string) $id));

        $resource = (new Resources())->setOwnerId($owner);

        self::assertTrue($this->service->isOwner($resource, $sameUser));
    }

    public function testIsOwnerReturnsFalseForAnotherUser(): void
    {
        $owner = $this->createStub(User::class);
        $owner->method('getId')->willReturn(Uuid::v7());

        $otherUser = $this->createStub(User::class);
        $otherUser->method('getId')->willReturn(Uuid::v7());

        $resource = (new Resources())->setOwnerId($owner);

        self::assertFalse($this->service->isOwner($resource, $otherUser));
    }

    public function testHasOperationsReturnsFalseWhileOperationsDoNotExist(): void
    {
        self::assertFalse($this->service->hasOperations(new Resources()));
    }
    public function testCreatesAndPersistsAnActiveResourceForTheOwner(): void
    {
        $owner = new User();
        $persisted = null;
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('persist')
            ->willReturnCallback(static function (Resources $resource) use (&$persisted): void {
                $persisted = $resource;
            });
        $entityManager->expects(self::once())->method('flush');

        $created = new ResourcesService($this->createStub(ResourcesRepository::class), $entityManager)
            ->create($owner, 'Compte courant', true);

        self::assertSame($created, $persisted);
        self::assertSame($owner, $created->getOwnerId());
        self::assertSame('Compte courant', $created->getName());
        self::assertTrue($created->isShared());
        self::assertFalse($created->isArchived());
    }

    #[DataProvider('listFilters')]
    public function testListingPassesTheUserAndFiltersToTheRepository(bool $isArchived, ?bool $isShared): void
    {
        $user = new User();
        $resource = new Resources();
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())
            ->method('findAccessibleBy')
            ->with(self::identicalTo($user), $isArchived, $isShared)
            ->willReturn([$resource]);

        $resources = new ResourcesService($repository, $this->createStub(EntityManagerInterface::class))
            ->listResources($user, $isArchived, $isShared);

        self::assertSame([$resource], $resources);
    }

    public static function listFilters(): iterable
    {
        yield 'active resources' => [false, null];
        yield 'archived resources' => [true, null];
        yield 'active personal resources' => [false, false];
        yield 'archived shared resources' => [true, true];
    }

    public function testReturnsTheResourceAccessibleToTheUser(): void
    {
        $user = new User();
        $resource = new Resources();
        $id = Uuid::v7();
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())
            ->method('findOneAccessibleBy')
            ->with($id, self::identicalTo($user))
            ->willReturn($resource);

        $found = new ResourcesService($repository, $this->createStub(EntityManagerInterface::class))
            ->getResource($user, $id);

        self::assertSame($resource, $found);
    }

    public function testInaccessibleResourceReturnsNotFound(): void
    {
        $repository = $this->createMock(ResourcesRepository::class);
        $repository->expects(self::once())
            ->method('findOneAccessibleBy')
            ->willReturn(null);

        try {
            new ResourcesService($repository, $this->createStub(EntityManagerInterface::class))
                ->getResource(new User(), Uuid::v7());
            self::fail('An inaccessible resource must be treated as not found.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('resource_not_found', $problem->problemCode);
        }
    }

    public function testDeletesAndFlushesTheResource(): void
    {
        $resource = new Resources();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())
            ->method('remove')
            ->with(self::identicalTo($resource));
        $entityManager->expects(self::once())->method('flush');

        new ResourcesService($this->createStub(ResourcesRepository::class), $entityManager)->delete($resource);
    }

    public function testResourceWithoutOperationsHasAZeroBalance(): void
    {
        $service = new ResourcesService(
            $this->createStub(ResourcesRepository::class),
            $this->createStub(EntityManagerInterface::class),
        );

        self::assertSame(0, $service->getBalance(new Resources()));
    }
}

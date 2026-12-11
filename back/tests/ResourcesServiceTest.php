<?php

namespace App\Tests;

use App\Entity\Resources;
use App\Entity\User;
use App\Repository\ResourcesRepository;
use App\Service\ResourcesService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Uid\Uuid;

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
}
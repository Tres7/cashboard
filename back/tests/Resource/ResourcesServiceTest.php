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

final class ResourcesServiceTest extends TestCase
{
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

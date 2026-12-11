<?php

namespace App\Service;

use App\Entity\Resources;
use App\Entity\User;
use App\Repository\OperationRepository;
use App\Repository\ResourcesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class ResourcesService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ResourcesRepository $resourcesRepository,
        //private readonly OperationRepository $operationRepository,
    ) {}

    public function create(User $owner, string $name, bool $isShared): Resources
    {
        $resource = (new Resources())
            ->setOwnerId($owner)
            ->setName($name)
            ->setIsShared($isShared);

        $this->entityManager->persist($resource);
        $this->entityManager->flush();

        return $resource;
    }

    public function findAccessible(Uuid $id, User $user): ?Resources
    {
        return $this->resourcesRepository->findOneAccessible($id, $user);
    }

    public function isOwner(Resources $resource, User $user): bool
    {
        return $resource->getOwnerId()->getId()->equals($user->getId());
    }

    public function hasOperations(Resources $resource): bool
    {
        // TODO : appeler OperationRepository::existsForResource()
        // quand l'entité Operations sera créée
        return false;
    }

    public function delete(Resources $resource): void
    {
        $this->entityManager->remove($resource);
        $this->entityManager->flush();
    }
}
<?php

namespace App\Service;

use App\Entity\Resources;
use App\Entity\User;
use App\Exception\ApiProblem;
use App\Repository\ResourcesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Uid\Uuid;

class ResourcesService
{
    public function __construct(
        private readonly ResourcesRepository $resourcesRepository,
        private readonly EntityManagerInterface $entityManager,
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
    
    public function listResources(User $user, bool $isArchived, ?bool $isShared): array
    {
        return $this->resourcesRepository->findAccessibleBy($user, $isArchived, $isShared);
    }

    public function getResource(User $user, Uuid $id): Resources
    {
        $resource = $this->resourcesRepository->findOneAccessibleBy($id, $user);

        if ($resource === null) {
            throw new ApiProblem(
                status: 404,
                problemCode: 'resource_not_found',
                title: 'Ressource introuvable',
                detail: 'Cette ressource n’existe pas',
            );
        }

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

    public function getBalance(Resources $resource): int
    {
        return 0;
    }
}

<?php

namespace App\Service;

use App\Entity\Resources;
use App\Entity\User;
use App\Entity\UserCategory;
use App\Exception\ApiProblem;
use App\Repository\ResourcesRepository;
use App\Repository\UserCategoryRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

class ResourcesService
{
    public function __construct(
        private readonly ResourcesRepository $resourcesRepository,
        private readonly UserCategoryRepository $userCategories,
        //private readonly OperationRepository $operationRepository,
    ) {}

    /** @param list<string> $userCategoryIds */
    public function create(User $owner, string $name, bool $isShared, array $userCategoryIds = []): Resources
    {
        $ids = [];
        foreach ($userCategoryIds as $value) {
            $id = Uuid::fromString($value);
            $ids[$id->toRfc4122()] = $id;
        }

        $selected = $ids === [] ? [] : $this->userCategories->findSelectedForOwner($owner, array_values($ids));
        if (count($selected) !== count($ids)) {
            throw new ApiProblem(
                status: Response::HTTP_NOT_FOUND,
                problemCode: 'user_category_not_found',
                title: 'Catégorie personnelle introuvable',
                detail: 'Une catégorie personnelle sélectionnée est introuvable.',
            );
        }

        $resource = (new Resources())
            ->setOwnerId($owner)
            ->setName($name)
            ->setIsShared($isShared);

        $copies = array_map(static fn (UserCategory $category) => $category->copyToResource($resource), $selected);
        $this->resourcesRepository->saveWithCategories($resource, $copies);

        return $resource;
    }
    
    public function listResources(User $user, bool $isArchived, ?bool $isShared): array
    {
        return $this->resourcesRepository->findAccessibleBy($user, $isArchived, $isShared);
    }

    public function getResource(User $user, Uuid $id): Resources
    {
        $resource = $this->resourcesRepository->findOneAccessible($id, $user);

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
        $this->resourcesRepository->remove($resource);
    }

    public function getBalance(Resources $resource): int
    {
        return 0;
    }
}

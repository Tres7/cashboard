<?php

namespace App\Service;

use App\Entity\ResourceCategory;
use App\Entity\Resources;
use App\Entity\User;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\ResourceCategoryRepository;
use App\Repository\ResourcesRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class ResourceCategoryService
{
    public function __construct(
        private readonly ResourceCategoryRepository $categories,
        private readonly ResourcesRepository $resources,
    ) {
    }

    /** @return array{items: list<ResourceCategory>, total: int} */
    public function listFor(
        User $user,
        Uuid $resourceId,
        CategoryKind $kind,
        int $page,
        int $pageSize,
    ): array {
        $resource = $this->findVisibleResource($user, $resourceId);

        return $this->categories->findPageForResource($resource, $kind, $page, $pageSize);
    }

    /** @return array{category: ResourceCategory, created: bool} */
    public function create(User $user, Uuid $resourceId, string $name, CategoryKind $kind): array
    {
        $resource = $this->findVisibleResource($user, $resourceId);
        $this->ensureActive($resource);

        return $this->categories->findOrInsert(new ResourceCategory($resource, $name, $kind));
    }

    public function rename(User $user, Uuid $resourceId, Uuid $categoryId, string $name): ResourceCategory
    {
        $category = $this->findForManagement($user, $resourceId, $categoryId);
        if ($category->hasSameNameAndKind($name, $category->getKind())) {
            return $category;
        }

        $category->rename($name);

        try {
            $this->categories->save($category);
        } catch (UniqueConstraintViolationException $exception) {
            if (!str_contains($exception->getMessage(), '"'.ResourceCategory::UNIQUE_RESOURCE_NAME_KIND.'"')) {
                throw $exception;
            }

            throw new ApiProblem(
                status: Response::HTTP_CONFLICT,
                problemCode: 'resource_category_already_exists',
                title: 'Catégorie déjà existante',
                detail: 'Cette ressource contient déjà une catégorie avec ce nom et ce type.',
            );
        }

        return $category;
    }

    public function delete(User $user, Uuid $resourceId, Uuid $categoryId): void
    {
        $this->categories->remove($this->findForManagement($user, $resourceId, $categoryId));
    }

    private function findForManagement(User $user, Uuid $resourceId, Uuid $categoryId): ResourceCategory
    {
        $resource = $this->findVisibleResource($user, $resourceId);
        $category = $this->categories->findOneBy(['id' => $categoryId, 'resource' => $resource]);

        if ($category === null) {
            throw new ApiProblem(
                status: Response::HTTP_NOT_FOUND,
                problemCode: 'resource_category_not_found',
                title: 'Catégorie introuvable',
                detail: 'La catégorie est inaccessible ou introuvable.',
            );
        }

        if (!$resource->getOwnerId()?->getId()?->equals($user->getId())) {
            throw new ApiProblem(
                status: Response::HTTP_FORBIDDEN,
                problemCode: 'resource_owner_required',
                title: 'Accès refusé',
                detail: 'Droits du propriétaire requis.',
            );
        }

        $this->ensureActive($resource);

        return $category;
    }

    private function findVisibleResource(User $user, Uuid $resourceId): Resources
    {
        return $this->resources->findOneAccessible($resourceId, $user) ?? throw new ApiProblem(
            status: Response::HTTP_NOT_FOUND,
            problemCode: 'resource_not_found',
            title: 'Ressource introuvable',
            detail: 'La ressource est inaccessible ou introuvable.',
        );
    }

    private function ensureActive(Resources $resource): void
    {
        if ($resource->isArchived()) {
            throw new ApiProblem(
                status: Response::HTTP_CONFLICT,
                problemCode: 'resource_archived',
                title: 'Ressource archivée',
                detail: 'La ressource est archivée.',
            );
        }
    }
}

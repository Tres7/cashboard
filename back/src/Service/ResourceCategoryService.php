<?php

namespace App\Service;

use App\Entity\ResourceCategory;
use App\Entity\User;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\ResourceCategoryRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class ResourceCategoryService
{
    public function __construct(
        private readonly ResourceCategoryRepository $categories,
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
        $this->requireReadAccess($user, $resourceId);

        return $this->categories->findPageForResource($resourceId->toRfc4122(), $kind, $page, $pageSize);
    }

    /** @return array{category: ResourceCategory, created: bool} */
    public function create(User $user, Uuid $resourceId, string $name, CategoryKind $kind): array
    {
        $this->requireCreationAccess($user, $resourceId);

        return $this->categories->findOrInsert(new ResourceCategory($resourceId->toRfc4122(), $name, $kind));
    }

    public function rename(User $user, string $categoryId, string $name): ResourceCategory
    {
        $category = $this->findForManagement($user, $categoryId);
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

    public function delete(User $user, string $categoryId): void
    {
        $this->categories->remove($this->findForManagement($user, $categoryId));
    }

    private function findForManagement(User $user, string $categoryId): ResourceCategory
    {
        // TODO: Find the category, then check resource visibility, ownership and archive status.
        throw $this->resourcesUnavailable();
    }

    private function requireReadAccess(User $user, Uuid $resourceId): void
    {
        // TODO: Check that the resource exists and is visible to the user.
        throw $this->resourcesUnavailable();
    }

    private function requireCreationAccess(User $user, Uuid $resourceId): void
    {
        // TODO: Check resource visibility and reject creation on an archived resource.
        throw $this->resourcesUnavailable();
    }

    private function resourcesUnavailable(): ApiProblem
    {
        return new ApiProblem(
            status: Response::HTTP_SERVICE_UNAVAILABLE,
            problemCode: 'resource_catalog_unavailable',
            title: 'Ressources temporairement indisponibles',
            detail: 'Les catégories des ressources ne sont pas encore disponibles.',
        );
    }
}

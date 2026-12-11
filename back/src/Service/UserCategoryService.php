<?php

namespace App\Service;

use App\Entity\UserCategory;
use App\Entity\User;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\UserCategoryRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class UserCategoryService
{
    public function __construct(
        private readonly UserCategoryRepository $categories,
    ) {
    }

    /** @return array{items: list<UserCategory>, total: int} */
    public function listFor(User $owner, CategoryKind $kind, int $page, int $pageSize): array
    {
        return $this->categories->findPageForOwner($owner, $kind, $page, $pageSize);
    }

    public function create(User $owner, string $name, CategoryKind $kind): UserCategory
    {
        $category = new UserCategory($owner, $name, $kind);
        $this->saveCategory($category);

        return $category;
    }

    public function rename(User $owner, string $userCategoryId, string $name): UserCategory
    {
        $category = $this->findForOwner($owner, $userCategoryId);
        $category->rename($name);

        $this->saveCategory($category);

        return $category;
    }

    public function delete(User $owner, string $userCategoryId): void
    {
        $category = $this->findForOwner($owner, $userCategoryId);

        $this->categories->remove($category);
    }

    private function saveCategory(UserCategory $category): void
    {
        try {
            $this->categories->save($category);
        } catch (UniqueConstraintViolationException $exception) {
            if (!str_contains($exception->getMessage(), '"'.UserCategory::UNIQUE_OWNER_NAME_KIND.'"')) {
                throw $exception;
            }

            throw new ApiProblem(
                status: Response::HTTP_CONFLICT,
                problemCode: 'user_category_already_exists',
                title: 'Catégorie personnelle déjà existante',
                detail: 'Vous avez déjà une catégorie personnelle avec ce nom et ce type.',
            );
        }
    }

    private function findForOwner(User $owner, string $userCategoryId): UserCategory
    {
        $category = Uuid::isValid($userCategoryId)
            ? $this->categories->findOneBy([
                'id' => Uuid::fromString($userCategoryId),
                'owner' => $owner,
            ])
            : null;

        if ($category === null) {
            throw new ApiProblem(
                status: Response::HTTP_NOT_FOUND,
                problemCode: 'user_category_not_found',
                title: 'Catégorie personnelle introuvable',
                detail: 'La catégorie personnelle demandée est introuvable.',
            );
        }

        return $category;
    }
}

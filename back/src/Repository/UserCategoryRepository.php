<?php

namespace App\Repository;

use App\Entity\UserCategory;
use App\Entity\User;
use App\Enum\CategoryKind;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<UserCategory>
 */
class UserCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserCategory::class);
    }

    /** @return array{items: list<UserCategory>, total: int} */
    public function findPageForOwner(User $owner, CategoryKind $kind, int $page, int $pageSize): array
    {
        $criteria = ['owner' => $owner, 'kind' => $kind];
        $total = $this->count($criteria);

        if ($total === 0 || $page - 1 > intdiv($total - 1, $pageSize)) {
            return ['items' => [], 'total' => $total];
        }

        $items = $this->findBy(
            $criteria,
            ['name' => 'ASC', 'id' => 'ASC'],
            $pageSize,
            ($page - 1) * $pageSize,
        );

        return ['items' => $items, 'total' => $total];
    }

    public function save(UserCategory $category): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($category);
        $entityManager->flush();
    }

    /**
     * @param list<Uuid> $ids
     * @return list<UserCategory>
     */
    public function findSelectedForOwner(User $owner, array $ids): array
    {
        return $this->findBy(['owner' => $owner, 'id' => $ids]);
    }

    public function remove(UserCategory $category): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->remove($category);
        $entityManager->flush();
    }
}

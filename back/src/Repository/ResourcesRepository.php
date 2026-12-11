<?php

namespace App\Repository;

use App\Entity\Resources;
use App\Entity\ResourceCategory;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<Resources>
 */
class ResourcesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Resources::class);
    }

    public function findOneAccessible(Uuid $id, User $user): ?Resources
    {
        // Shared resources become visible to other users once participation can be checked.
        return $this->findOneBy([
            'id' => $id,
            'owner_id' => $user,
        ]);
    }

    /*
     * @return Resources[]
    */
    public function findAccessibleBy(User $user, bool $isArchived, ?bool $isShared) : array
    {
        $qb = $this->createQueryBuilder('r')
            ->andWhere('r.owner_id = :user')
            ->andWhere('r.is_archived = :isArchived')
            ->setParameter('user', $user->getId(), UuidType::NAME)
            ->setParameter('isArchived', $isArchived)
            ->orderBy('r.created_at', 'ASC');

        if ($isShared !== null) {
            $qb->andWhere('r.is_shared = :isShared')
               ->setParameter('isShared', $isShared);
        }

        return $qb->getQuery()->getResult();
    }

    /** @param list<ResourceCategory> $categories */
    public function saveWithCategories(Resources $resource, array $categories): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($resource);

        foreach ($categories as $category) {
            $entityManager->persist($category);
        }

        $entityManager->flush();
    }

    public function remove(Resources $resource): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->remove($resource);
        $entityManager->flush();
    }
}

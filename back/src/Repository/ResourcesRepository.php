<?php

namespace App\Repository;

use App\Entity\Resources;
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
        return $this->createQueryBuilder('r')
            ->andWhere('r.id = :id')
            ->andWhere('r.owner_id = :user OR r.is_shared = true')
            ->setParameter('id', $id, UuidType::NAME)
            ->setParameter('user', $user->getId(), UuidType::NAME)
            ->getQuery()
            ->getOneOrNullResult();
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

    /*
     * @return Resources[]
    */
    public function findOneAccessibleBy(Uuid $id, User $user): ?Resources
    {
        return $this->findOneBy([
            'id' => $id, 
            'owner_id' => $user
        ]);
    }

//    /**
//     * @return Resources[] Returns an array of Resources objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('r.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Resources
//    {
//        return $this->createQueryBuilder('r')
//            ->andWhere('r.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}

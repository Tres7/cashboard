<?php

namespace App\Repository;

use App\Entity\ResourceCategory;
use App\Entity\Resources;
use App\Enum\CategoryKind;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Uid\Uuid;

/**
 * @extends ServiceEntityRepository<ResourceCategory>
 */
class ResourceCategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResourceCategory::class);
    }

    /** @return array{items: list<ResourceCategory>, total: int} */
    public function findPageForResource(
        Resources $resource,
        CategoryKind $kind,
        int $page,
        int $pageSize
    ): array
    {
        $criteria = ['resource' => $resource, 'kind' => $kind];
        $total = $this->count($criteria);

        if ($total === 0 || $page - 1 > intdiv($total - 1, $pageSize)) {
            return ['items' => [], 'total' => $total];
        }

        $items = $this->findBy($criteria, ['name' => 'ASC', 'id' => 'ASC'], $pageSize, ($page - 1) * $pageSize);

        return ['items' => $items, 'total' => $total];
    }

    /** @return array{category: ResourceCategory, created: bool} */
    public function findOrInsert(ResourceCategory $candidate): array
    {
        $connection = $this->getEntityManager()->getConnection();
        $name = $candidate->getName();
        $kind = $candidate->getKind();
        $resource = $candidate->getResource();
        $resourceId = $resource->getId()
            ?? throw new \LogicException('A resource must be persisted before creating a category separately.');

        // A conflicting row can disappear before the lookup if it is deleted concurrently.
        for ($attempt = 0; $attempt < 2; ++$attempt) {
            $id = $connection->fetchOne(
                <<<'SQL'
                    INSERT INTO resource_categories (id, resource_id, name, kind, created_at)
                    VALUES (?, ?, ?, ?, ?)
                    ON CONFLICT (resource_id, name, kind) DO NOTHING
                    RETURNING id
                    SQL,
                [Uuid::v7()->toRfc4122(), $resourceId->toRfc4122(), $name, $kind->value, $candidate->getCreatedAt()],
                [4 => Types::DATETIME_IMMUTABLE],
            );

            if ($id !== false) {
                $created = $this->find(Uuid::fromString($id));
                if ($created !== null) {
                    return ['category' => $created, 'created' => true];
                }
            }

            $existing = $this->findOneBy(['resource' => $resource, 'name' => $name, 'kind' => $kind]);
            if ($existing !== null) {
                return ['category' => $existing, 'created' => false];
            }
        }

        throw new \RuntimeException('The category changed concurrently before it could be read.');
    }

    public function save(ResourceCategory $category): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->persist($category);
        $entityManager->flush();
    }

    public function remove(ResourceCategory $category): void
    {
        $entityManager = $this->getEntityManager();
        $entityManager->remove($category);
        $entityManager->flush();
    }
}

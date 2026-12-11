<?php

namespace App\Entity;

use App\Enum\CategoryKind;
use App\Repository\ResourceCategoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: ResourceCategoryRepository::class)]
#[ORM\Table(name: 'resource_categories')]
#[ORM\UniqueConstraint(name: self::UNIQUE_RESOURCE_NAME_KIND, columns: ['resource_id', 'name', 'kind'])]
class ResourceCategory extends AbstractCategory
{
    public const UNIQUE_RESOURCE_NAME_KIND = 'uniq_resource_categories_resource_name_kind';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'resource_id', nullable: false, onDelete: 'CASCADE')]
    private Resources $resource;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        Resources $resource,
        string $name,
        CategoryKind $kind,
    ) {
        parent::__construct($name, $kind);

        $this->resource = $resource;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getResource(): Resources
    {
        return $this->resource;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

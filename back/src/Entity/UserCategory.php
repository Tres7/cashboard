<?php

namespace App\Entity;

use App\Enum\CategoryKind;
use App\Repository\UserCategoryRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity(repositoryClass: UserCategoryRepository::class)]
#[ORM\Table(name: 'user_categories')]
#[ORM\UniqueConstraint(name: self::UNIQUE_OWNER_NAME_KIND, columns: ['owner_user_id', 'name', 'kind'])]
class UserCategory extends AbstractCategory
{
    public const UNIQUE_OWNER_NAME_KIND = 'uniq_user_categories_owner_name_kind';

    #[ORM\Id]
    #[ORM\Column(type: UuidType::NAME)]
    #[ORM\GeneratedValue(strategy: 'CUSTOM')]
    #[ORM\CustomIdGenerator(class: 'doctrine.uuid_generator')]
    private ?Uuid $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'owner_user_id', nullable: false)]
    private User $owner;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(
        User $owner,
        string $name,
        CategoryKind $kind,
    ) {
        parent::__construct($name, $kind);

        $this->owner = $owner;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function copyToResource(string $resourceId): ResourceCategory
    {
        return new ResourceCategory($resourceId, $this->getName(), $this->getKind());
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getOwner(): User
    {
        return $this->owner;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}

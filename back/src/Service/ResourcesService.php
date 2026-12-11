<?php

namespace App\Service;

use App\DTO\CreateUserDTO;
use App\DTO\UpdateUserDTO;
use App\Entity\Resources;
use App\Repository\ResourcesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ResourcesRepository $resourcesRepository,
    ) {}


}

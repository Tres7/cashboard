<?php

namespace App\Service;

use App\DTO\CreateUserDTO;
use App\DTO\UpdateUserDTO;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UserService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository,
    ) {}

    public function createUser(CreateUserDTO $createUserDTO): User
    {

        $existngUser = $this->userRepository->findOneBy(['email' => $createUserDTO->email]);
        if ($existngUser) {
            throw new ConflictHttpException('User already exists');
        }

        $user = new User();
        $user->setEmail($createUserDTO->email);
        $user->setName($createUserDTO->name);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $createUserDTO->password)
        );
        $user->setCreatedAt(new \DateTimeImmutable());


        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    public function updateUser(User $user, UpdateUserDTO $updateUserDTO): User {
        $user->setName(trim($updateUserDTO->name));
        $user->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();

        return $user;
    }

    public function deleteUser(User $user)
    {
        $this->userRepository->delete($user);
        $this->userRepository->flush();
    }

    public function changePassword(User $user, string $plainPassword): void
    {
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);

        $this->userRepository->upgradePassword($user, $hashedPassword);
    }

}

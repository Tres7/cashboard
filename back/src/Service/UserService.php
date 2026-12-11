<?php

namespace App\Service;

use App\DTO\CreateUserDTO;
use App\DTO\UpdateUserDTO;
use App\Entity\User;
use App\Exception\ApiProblem;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RevokeRefreshTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly UserRepository $userRepository,
        private readonly RevokeRefreshTokenManagerInterface $refreshTokens,
    ) {}

    public function createUser(CreateUserDTO $createUserDTO): User
    {

        $existingUser = $this->userRepository->findOneBy(['email' => $createUserDTO->email]);
        if ($existingUser !== null) {
            throw new ApiProblem(
                status: 409,
                problemCode: 'email_already_used',
                title: 'Adresse e-mail déjà utilisée',
                detail: 'Utilisez une autre adresse ou connectez-vous.',
            );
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
    }

    public function changePassword(User $user, string $plainPassword): void
    {
        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);

        $this->userRepository->upgradePassword($user, $hashedPassword);
    }

}

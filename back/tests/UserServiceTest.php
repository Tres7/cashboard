<?php

namespace App\Tests;

use App\DTO\CreateUserDTO;
use App\DTO\UpdateUserDTO;
use App\Entity\User;
use App\Exception\ApiProblem;
use App\Repository\UserRepository;
use App\Service\UserService;
use Doctrine\ORM\EntityManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RevokeRefreshTokenManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserServiceTest extends TestCase
{
    public function testCreateUserThrowsExceptionWhenEmailAlreadyExists(): void
    {
        $email = 'user@user.com';

        $existingUser = new User();
        $existingUser->setEmail($email);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('persist');
        $entityManager->expects($this->never())->method('flush');

        $passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $passwordHasher->expects($this->never())->method('hashPassword');
        $refreshTokens = $this->createStub(RevokeRefreshTokenManagerInterface::class);

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['email' => $email])
            ->willReturn($existingUser);

        $service = new UserService(
            $entityManager,
            $passwordHasher,
            $userRepository,
            $refreshTokens,
        );

        $dto = new CreateUserDTO();
        $dto->email = $email;
        $dto->name = 'Alice';
        $dto->password = 'Password123!';

        try {
            $service->createUser($dto);
            $this->fail('Une exception ApiProblem était attendue.');
        } catch (ApiProblem $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
    }

    public function testCreateUserSuccess(): void
    {
        $email = 'nouveau@user.com';

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('persist');
        $entityManager->expects($this->once())->method('flush');

        $passwordHasher = $this->createMock(UserPasswordHasherInterface::class);
        $passwordHasher
            ->expects($this->once())
            ->method('hashPassword')
            ->willReturn('hashed_password_123');

        $refreshTokens = $this->createStub(RevokeRefreshTokenManagerInterface::class);

        $userRepository = $this->createMock(UserRepository::class);
        $userRepository
            ->expects($this->once())
            ->method('findOneBy')
            ->with(['email' => $email])
            ->willReturn(null);

        $service = new UserService(
            $entityManager,
            $passwordHasher,
            $userRepository,
            $refreshTokens,
        );

        $dto = new CreateUserDTO();
        $dto->email = $email;
        $dto->name = 'Bob';
        $dto->password = 'PlainPassword123!';

        $user = $service->createUser($dto);

        $this->assertSame($email, $user->getEmail());
        $this->assertSame('Bob', $user->getName());
        $this->assertSame('hashed_password_123', $user->getPassword());
        $this->assertInstanceOf(\DateTimeImmutable::class, $user->getCreatedAt());
    }

    public function testUpdateUserTrimsNameAndSetsUpdatedAt(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $passwordHasher = $this->createStub(UserPasswordHasherInterface::class);
        $refreshTokens = $this->createStub(RevokeRefreshTokenManagerInterface::class);
        $userRepository = $this->createStub(UserRepository::class);

        $service = new UserService(
            $entityManager,
            $passwordHasher,
            $userRepository,
            $refreshTokens,
        );

        $user = new User();
        $user->setName('Ancien Nom');

        $dto = new UpdateUserDTO();
        $dto->name = '  Nouveau Nom  ';

        $updatedUser = $service->updateUser($user, $dto);

        $this->assertSame('Nouveau Nom', $updatedUser->getName());
        $this->assertInstanceOf(\DateTimeImmutable::class, $updatedUser->getUpdatedAt());
    }
}

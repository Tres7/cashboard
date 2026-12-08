<?php

namespace App\Controller;

use App\DTO\CreateUserDTO;
use App\Service\AuthService;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    #[Route('/register', name: 'app_auth_register', methods: ['POST'])]
    public function register(
         #[MapRequestPayload(validationFailedStatusCode: JsonResponse::HTTP_UNPROCESSABLE_ENTITY)] CreateUserDTO $dto,

    ): JsonResponse
    {

        $user = $this->authService->createUser($dto);
        return $this->json([
            'id' => $user->getId(),
            // 'name' => $user->getName()
        ]);
    }
}

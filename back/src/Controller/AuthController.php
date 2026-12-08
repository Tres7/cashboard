<?php

namespace App\Controller;

use App\DTO\CreateUserDTO;
use App\Service\UserService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    #[Route('/register', name: 'app_auth_register', methods: ['POST'])]
    public function register(
         #[MapRequestPayload(validationFailedStatusCode: JsonResponse::HTTP_UNPROCESSABLE_ENTITY)] CreateUserDTO $dto,

    ): JsonResponse
    {

        $user = $this->userService->createUser($dto);
        return $this->json([
            'id' => $user->getId(),
            'name' => $user->getName()
        ]);
    }
}

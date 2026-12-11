<?php

namespace App\Controller;

use App\DTO\ResetPasswordDTO;
use App\DTO\UpdateUserDTO;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Service\UserService;

#[Route('/api/me')]
final class MeController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    #[Route('', name: 'app_me', methods: ['GET'])]
    public function get(
        #[CurrentUser()] User $user,
    ): JsonResponse
    {
        return $this->json([
            'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail(),
        ]);
    }

    #[Route('/password-resets', name: 'reset_password', methods: ['PATCH'])]
    public function resetPassword(
        #[CurrentUser] User $user,
        #[MapRequestPayload(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
        ResetPasswordDTO $dto, 
        UserService $userService
    ): Response {
        $userService->changePassword($user, $dto->newPassword);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
    

    #[Route('', name: 'update_me', methods: ['PATCH'])]
    public function update(
        #[CurrentUser()] User $user, 
        #[MapRequestPayload(validationFailedStatusCode: JsonResponse::HTTP_UNPROCESSABLE_ENTITY)] UpdateUserDTO $updateUserDTO
    ): JsonResponse {
        $user = $this->userService->updateUser($user, $updateUserDTO);

        return $this->json([
          'id' => $user->getId(),
            'name' => $user->getName(),
            'email' => $user->getEmail()
        ]);

    }

    #[Route('', name: 'delete_me', methods: ['DELETE'])]
    public function delete(
        #[CurrentUser()] User $user,
        UserService $userService
        ): JsonResponse
     {

        $userService->deleteUser($user);
        return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
    }
}

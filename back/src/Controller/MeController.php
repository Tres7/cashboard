<?php

namespace App\Controller;

use App\DTO\ResetPasswordDTO;
use App\Service\UserService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Entity\User;
use App\Service\UserService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me')]
final class MeController extends AbstractController
{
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
        #[MapRequestPayload(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] 
        ResetPasswordDTO $dto, 
        UserService $userService
    ): Response {
        $userService->changePassword($user, $dto->newPassword);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
    

    #[Route('', name: 'update_me', methods: ['PATCH'])]
    public function update() {
        // Update the user's information
    }

    #[Route('', name: 'delete_me', methods: ['DELETE'])]
    public function delete(
        #[CurrentUser()] User $user,
        UserService $userService
        ): Response
     {
        $userService->deleteUser($user);
        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}

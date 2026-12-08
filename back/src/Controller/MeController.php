<?php

namespace App\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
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

    #[Route('', name: 'update_me', methods: ['PATCH'])]
    public function update() {
        // Update the user's information
    }

    #[Route('', name: 'delete_me', methods: ['DELETE'])]
    public function delete() {
    }
}

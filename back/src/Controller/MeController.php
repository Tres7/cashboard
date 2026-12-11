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
use OpenApi\Spec\MediaType\Json;
use OpenApi\Spec\Operation\Delete;
use OpenApi\Spec\Operation\Get;
use OpenApi\Spec\Operation\Patch;
use OpenApi\Spec\Property;
use OpenApi\Spec\RequestBody;
use OpenApi\Spec\Response as OAResponse;
use OpenApi\Spec\Schema;

#[Route('/api/v1/me')]
final class MeController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    #[Route('', name: 'app_me', methods: ['GET'])]
    #[Get(
        path: '/api/v1/me',
        summary: 'Récupérer le profil de l’utilisateur connecté',
        description: 'Retourne l’identifiant, le nom et l’adresse e-mail de l’utilisateur authentifié.',
        responses: [
            new OAResponse(
                response: Response::HTTP_OK,
                description: 'Profil utilisateur',
                content: new Json(
                    required: ['id', 'name', 'email'],
                    properties: [
                        new Property(
                            property: 'id',
                            schema: new Schema(type: 'string', format: 'uuid', example: '0194f1c2-7b4a-7000-8000-000000000001'),
                            required: true
                        ),
                        new Property(
                            property: 'name',
                            schema: new Schema(type: 'string', example: 'Alice'),
                            required: true
                        ),
                        new Property(
                            property: 'email',
                            schema: new Schema(type: 'string', format: 'email', example: 'alice@example.com'),
                            required: true
                        ),
                    ]
                )
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'Non authentifié'
            ),
        ]
    )]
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
    #[Patch(
        path: '/api/v1/me/password-resets',
        summary: 'Modifier le mot de passe de l’utilisateur connecté',
        description: 'Met à jour et hache le nouveau mot de passe de l’utilisateur courant.',
        requestBody: new RequestBody(
            required: true,
            description: 'Nouveau mot de passe',
            content: new Json(ref: '#/components/schemas/ResetPasswordDTO')
        ),
        responses: [
            new OAResponse(
                response: Response::HTTP_NO_CONTENT,
                description: 'Mot de passe mis à jour'
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'Non authentifié'
            ),
            new OAResponse(
                response: Response::HTTP_UNPROCESSABLE_ENTITY,
                description: 'Données invalides ou manquantes (validation du payload)'
            ),
        ]
    )]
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
    #[Patch(
        path: '/api/v1/me',
        summary: 'Mettre à jour le profil de l’utilisateur connecté',
        description: 'Modifie les informations du profil (ex. nom) de l’utilisateur authentifié.',
        requestBody: new RequestBody(
            required: true,
            description: 'Informations à mettre à jour',
            content: new Json(ref: '#/components/schemas/UpdateUserDTO')
        ),
        responses: [
            new OAResponse(
                response: Response::HTTP_OK,
                description: 'Profil mis à jour',
                content: new Json(
                    required: ['id', 'name', 'email'],
                    properties: [
                        new Property(
                            property: 'id',
                            schema: new Schema(type: 'string', format: 'uuid', example: '0194f1c2-7b4a-7000-8000-000000000001'),
                            required: true
                        ),
                        new Property(
                            property: 'name',
                            schema: new Schema(type: 'string', example: 'Alice Modifiée'),
                            required: true
                        ),
                        new Property(
                            property: 'email',
                            schema: new Schema(type: 'string', format: 'email', example: 'alice@example.com'),
                            required: true
                        ),
                    ]
                )
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'Non authentifié'
            ),
            new OAResponse(
                response: Response::HTTP_UNPROCESSABLE_ENTITY,
                description: 'Données invalides ou manquantes (validation du payload)'
            ),
        ]
    )]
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
    #[Delete(
        path: '/api/v1/me',
        summary: 'Supprimer le compte de l’utilisateur connecté',
        description: 'Supprime l’utilisateur authentifié.',
        responses: [
            new OAResponse(
                response: Response::HTTP_NO_CONTENT,
                description: 'Compte supprimé'
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'Non authentifié'
            ),
        ]
    )]
    public function delete(
        #[CurrentUser()] User $user,
        UserService $userService
        ): JsonResponse
     {

        $userService->deleteUser($user);
        return new JsonResponse(null, JsonResponse::HTTP_NO_CONTENT);
    }
}

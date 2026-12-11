<?php

namespace App\Controller;

use App\DTO\CreateResourceDTO;
use App\Entity\User;
use App\Exception\ApiProblem;
use App\Service\ResourcesService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Uid\Uuid;

#[Route('/api/resources')]
final class ResourcesController extends AbstractController
{
    public function __construct(
        private readonly ResourcesService $resourcesService,
    ) {}

    #[Route('', name: 'resource_create', methods: ['POST'])]
    public function create(
        #[MapRequestPayload(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] CreateResourceDTO $dto,
        #[CurrentUser] User $user,
    ): JsonResponse {
        $resource = $this->resourcesService->create($user, trim($dto->name), $dto->isShared);

        return $this->json([
            'id' => (string) $resource->getId(),
            'name' => $resource->getName(),
            'ownerId' => (string) $resource->getOwnerId()->getId(),
            'isShared' => $resource->isShared(),
            'isArchived' => $resource->isArchived(),
            'balance' => 0,
            'createdAt' => $resource->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $resource->getUpdatedAt()->format(\DATE_ATOM),
        ], Response::HTTP_CREATED, [
            'Location' => '/api/resources/' . $resource->getId(),
        ]);
    }

    #[Route('/{resourceId}', name: 'resource_delete', requirements: ['resourceId' => Requirement::UUID], methods: ['DELETE'])]
    public function delete(string $resourceId, #[CurrentUser] User $user): Response
    {
        $resource = $this->resourcesService->findAccessible(Uuid::fromString($resourceId), $user)
            ?? throw new ApiProblem(
                Response::HTTP_NOT_FOUND,
                'resource_not_found',
                'Ressource introuvable',
                'Ressource inaccessible ou introuvable.',
            );

        if (!$this->resourcesService->isOwner($resource, $user)) {
            throw new ApiProblem(
                Response::HTTP_FORBIDDEN,
                'resource_owner_required',
                'Accès refusé',
                'Droits du propriétaire requis.',
            );
        }

        if ($this->resourcesService->hasOperations($resource)) {
            throw new ApiProblem(
                Response::HTTP_CONFLICT,
                'resource_has_operations',
                'Conflit',
                'La ressource est liée à une opération.',
            );
        }

        $this->resourcesService->delete($resource);

        return new Response(null, Response::HTTP_NO_CONTENT);
    }
}
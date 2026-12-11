<?php

namespace App\Controller;

use App\DTO\CreateResourceDTO;
use App\Entity\User;
use App\Exception\ApiProblem;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use App\Entity\Resources;
use App\Service\ResourcesService;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Routing\Requirement\Requirement;

#[Route(self::PATH)]
final class ResourcesController extends AbstractController
{
    public const PATH = '/api/v1/resources';

    public function __construct(
        private readonly ResourcesService $resourcesService,
    ) {}

    #[Route('', name: 'resource_create', methods: ['POST'], format: 'json')]
    public function create(
        #[MapRequestPayload(acceptFormat: 'json')] CreateResourceDTO $dto,
        #[CurrentUser] User $user,
    ): JsonResponse {
        $resource = $this->resourcesService->create($user, trim($dto->name), $dto->isShared, $dto->userCategoryIds);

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
            'Location' => $this->generateUrl('resources_show', ['resourceId' => (string) $resource->getId()]),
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

    #[Route('', name: 'resources_list', methods: ['GET'])]
    public function list(
        #[CurrentUser] User $user,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] bool $isArchived = false,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] ?bool $isShared = null,
    ): JsonResponse {
        $resources = $this->resourcesService->listResources($user, $isArchived, $isShared);

        return $this->json(
            array_map(
                fn (Resources $resource) => $this->toArray($resource),
            $resources,
        ));
    }

    #[Route('/{resourceId}', name: 'resources_show', requirements: ['resourceId' => Requirement::UUID], methods: ['GET'])]
    public function show(
        #[CurrentUser] User $user,
        Uuid $resourceId,
    ): JsonResponse {
        $resource = $this->resourcesService->getResource($user, $resourceId);
        return $this->json(
            $this->toArray($resource)
        );
    }

    private function toArray(Resources $resource): array
    {
        return [
            'id' => $resource->getId(),
            'name' => $resource->getName(),
            'isShared' => $resource->isShared(),
            'isArchived' => $resource->isArchived(),
            'ownerId' => $resource->getOwnerId()->getId(),
            'balance' => $this->resourcesService->getBalance($resource)
        ];
    }
}

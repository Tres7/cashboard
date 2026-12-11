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
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

#[Route('/api/resources')]
final class ResourcesController extends AbstractController
{
    public function __construct(
        private readonly ResourcesService $resourcesService,
    ) {}

    #[Route('', name: 'resource_create', methods: ['POST'])]
        #[OA\Post(
        summary: 'Créer une ressource',
        description: "Crée une ressource à partir de name et isShared. L'utilisateur courant en devient propriétaire. Le solde initial est nul.",
    )]
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(ref: new Model(type: CreateResourceDTO::class)),
    )]
    #[OA\Response(
        response: 201,
        description: 'Ressource créée',
        headers: [new OA\Header(header: 'Location', description: 'URL de la ressource créée', schema: new OA\Schema(type: 'string'))],
        content: new OA\JsonContent(ref: '#/components/schemas/Resource'),
    )]
    #[OA\Response(response: 400, description: 'Données invalides', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: 401, description: 'JWT valide requis', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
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
        #[OA\Delete(
        summary: 'Supprimer une ressource',
        description: 'Le propriétaire supprime une ressource personnelle ou partagée sans opération associée.',
    )]
    #[OA\Parameter(
        name: 'resourceId',
        in: 'path',
        required: true,
        description: 'Identifiant de la ressource',
        schema: new OA\Schema(type: 'string', format: 'uuid'),
    )]
    #[OA\Response(response: 204, description: 'Ressource supprimée')]
    #[OA\Response(response: 401, description: 'JWT valide requis', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: 403, description: 'Droits du propriétaire requis', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: 404, description: 'Ressource inaccessible ou introuvable', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: 409, description: 'La ressource est liée à une opération', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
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

    #[Route('/{id}', name: 'resources_show', methods: ['GET'])]
    public function show(
        #[CurrentUser] User $user,
        Uuid $id,
    ): JsonResponse {
        $resource = $this->resourcesService->getResource($user, $id);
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

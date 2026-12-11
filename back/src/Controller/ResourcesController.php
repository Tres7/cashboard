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
use OpenApi\Spec\MediaType\Json;
use OpenApi\Spec\Operation\Delete;
use OpenApi\Spec\Operation\Get;
use OpenApi\Spec\Operation\Post;
use OpenApi\Spec\Tag;
use OpenApi\Spec\Parameter\Path;
use OpenApi\Spec\Parameter\Query;
use OpenApi\Spec\Property;
use OpenApi\Spec\RequestBody;
use OpenApi\Spec\Response as OAResponse;
use OpenApi\Spec\Schema;

#[Route('/api/v1/resources')]
#[Tag(name: 'Ressources', description: 'Ressources personnelles et partagées')]
final class ResourcesController extends AbstractController
{
    public function __construct(
        private readonly ResourcesService $resourcesService,
    ) {}

    #[Route('', name: 'resource_create', methods: ['POST'])]
    #[Post(
        path: '/api/v1/resources',
        tags: ['Ressources'],
        summary: 'Créer une ressource',
        description: 'Crée une ressource à partir de name et isShared. L’utilisateur courant en devient propriétaire. Le solde initial est nul.',
        requestBody: new RequestBody(
            required: true,
            description: 'Nom et type de la ressource',
            content: new Json(ref: '#/components/schemas/CreateResourceDTO')
        ),
        responses: [
            new OAResponse(
                response: Response::HTTP_CREATED,
                description: 'Ressource créée',
                content: new Json(
                    required: ['id', 'name', 'ownerId', 'isShared', 'isArchived', 'balance', 'createdAt', 'updatedAt'],
                    properties: [
                        new Property(
                            property: 'id',
                            schema: new Schema(type: 'string', format: 'uuid', example: '01a26539-d03c-71ee-8e5c-51ae24679de3'),
                            required: true
                        ),
                        new Property(
                            property: 'name',
                            schema: new Schema(type: 'string', example: 'Cagnotte Anniversaire Julie'),
                            required: true
                        ),
                        new Property(
                            property: 'ownerId',
                            schema: new Schema(type: 'string', format: 'uuid', example: '01a26538-bbfb-71d9-afe9-bdead88fb3f0'),
                            required: true
                        ),
                        new Property(
                            property: 'isShared',
                            schema: new Schema(type: 'boolean', example: true),
                            required: true
                        ),
                        new Property(
                            property: 'isArchived',
                            schema: new Schema(type: 'boolean', example: false),
                            required: true
                        ),
                        new Property(
                            property: 'balance',
                            schema: new Schema(type: 'number', example: 0),
                            required: true
                        ),
                        new Property(
                            property: 'createdAt',
                            schema: new Schema(type: 'string', format: 'date-time', example: '2026-12-11T13:10:17+00:00'),
                            required: true
                        ),
                        new Property(
                            property: 'updatedAt',
                            schema: new Schema(type: 'string', format: 'date-time', example: '2026-12-11T13:10:17+00:00'),
                            required: true
                        ),
                    ]
                )
            ),
            new OAResponse(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Données invalides',
                content: new Json(ref: '#/components/schemas/Problem')
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'JWT valide requis'
            ),
        ]
    )]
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
            'Location' => '/api/v1/resources/' . $resource->getId(),
        ]);
    }

    #[Route('/{resourceId}', name: 'resource_delete', requirements: ['resourceId' => Requirement::UUID], methods: ['DELETE'])]
    #[Delete(
        path: '/api/v1/resources/{resourceId}',
        tags: ['Ressources'],
        summary: 'Supprimer une ressource',
        description: 'Le propriétaire supprime une ressource personnelle ou partagée sans opération associée.',
        responses: [
            new OAResponse(
                response: Response::HTTP_NO_CONTENT,
                description: 'Ressource supprimée'
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'JWT valide requis'
            ),
            new OAResponse(
                response: Response::HTTP_FORBIDDEN,
                description: 'Droits du propriétaire requis',
                content: new Json(ref: '#/components/schemas/Problem')
            ),
            new OAResponse(
                response: Response::HTTP_NOT_FOUND,
                description: 'Ressource inaccessible ou introuvable',
                content: new Json(ref: '#/components/schemas/Problem')
            ),
            new OAResponse(
                response: Response::HTTP_CONFLICT,
                description: 'La ressource est liée à une opération',
                content: new Json(ref: '#/components/schemas/Problem')
            ),
        ]
    )]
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
    #[Get(
        path: '/api/v1/resources',
        tags: ['Ressources'],
        summary: 'Lister ses ressources',
        description: 'Renvoie les ressources accessibles. Par défaut, seules les ressources actives (isArchived=false). isShared filtre en plus les ressources personnelles (false) ou partagées (true).',
        parameters: [
            new Query(
                name: 'isArchived',
                description: 'true pour les ressources archivées',
                required: false,
                schema: new Schema(type: 'boolean', default: false)
            ),
            new Query(
                name: 'isShared',
                description: 'true : partagées, false : personnelles. Absent : toutes',
                required: false,
                schema: new Schema(type: 'boolean')
            ),
        ],
        responses: [
            new OAResponse(
                response: Response::HTTP_OK,
                description: 'Liste des ressources',
                content: new Json(type: 'array', items: new Schema(ref: '#/components/schemas/Resource'))
            ),
            new OAResponse(
                response: Response::HTTP_BAD_REQUEST,
                description: 'Filtre invalide',
                content: new Json(ref: '#/components/schemas/Problem')
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'JWT valide requis'
            ),
        ]
    )]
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
    #[Get(
        path: '/api/v1/resources/{resourceId}',
        tags: ['Ressources'],
        summary: 'Consulter une ressource',
        description: 'Renvoie les informations de la ressource accessible et son solde courant.',
        parameters: [
            new Path(
                name: 'resourceId',
                description: 'Identifiant de la ressource',
                required: true,
                schema: new Schema(type: 'string', format: 'uuid')
            ),
        ],
        responses: [
            new OAResponse(
                response: Response::HTTP_OK,
                description: 'Ressource',
                content: new Json(ref: '#/components/schemas/Resource')
            ),
            new OAResponse(
                response: Response::HTTP_UNAUTHORIZED,
                description: 'JWT valide requis'
            ),
            new OAResponse(
                response: Response::HTTP_NOT_FOUND,
                description: 'Ressource inaccessible ou introuvable',
                content: new Json(ref: '#/components/schemas/Problem')
            ),
        ]
    )]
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
            'balance' => $this->resourcesService->getBalance($resource),
            'createdAt' => $resource->getCreatedAt()->format(\DATE_ATOM),
            'updatedAt' => $resource->getUpdatedAt()->format(\DATE_ATOM),
        ];
    }
}

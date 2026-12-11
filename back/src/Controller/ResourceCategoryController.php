<?php

namespace App\Controller;

use App\DTO\CategoryListQueryDTO;
use App\DTO\CreateResourceCategoryDTO;
use App\DTO\RenameCategoryDTO;
use App\DTO\Response\ResourceCategoryPageResponse;
use App\DTO\Response\ResourceCategoryResponse;
use App\Entity\User;
use App\Enum\CategoryKind;
use App\OpenApi\ProblemResponse;
use App\Service\ResourceCategoryService;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Uid\Uuid;

#[Route(self::PATH, name: 'api_v1_resource_categories_', format: 'json')]
#[OA\Tag(name: 'Catégories de ressource')]
final class ResourceCategoryController
{
    private const PATH = '/api/v1/resource-categories';
    private const ITEM_PATH = '/{categoryId}';

    private const UNAVAILABLE = 'Catalogue indisponible tant que les ressources ne sont pas intégrées (resource_catalog_unavailable)';

    public function __construct(
        private readonly ResourceCategoryService $categories,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Operation\Get(
        path: self::PATH,
        operationId: 'get_api_v1_resource_categories_list',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\Parameter\Query(
        name: 'page',
        schema: new OA\Schema(type: 'integer', minimum: 1, default: CategoryListQueryDTO::DEFAULT_PAGE),
    )]
    #[OA\Parameter\Query(
        name: 'pageSize',
        schema: new OA\Schema(type: 'integer', minimum: 1, default: CategoryListQueryDTO::DEFAULT_PAGE_SIZE),
    )]
    #[OA\Parameter\Query(name: 'kind', schema: new OA\Schema(
        type: 'string',
        default: CategoryListQueryDTO::DEFAULT_KIND->value,
        enum: [CategoryKind::EXPENSE->value, CategoryKind::INCOME->value],
    ))]
    #[OA\Parameter(name: 'resourceId', in: 'query', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Page des catégories de la ressource',
        content: new OA\Schema(ref: ResourceCategoryPageResponse::class),
    )]
    #[ProblemResponse(400, 'Identifiant de ressource ou paramètres de liste invalides')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(503, self::UNAVAILABLE)]
    public function list(
        #[CurrentUser] User $user,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        Uuid $resourceId,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        CategoryListQueryDTO $query = new CategoryListQueryDTO(),
    ): JsonResponse {
        $result = $this->categories->listFor($user, $resourceId, $query->kind, $query->page, $query->pageSize);

        return new JsonResponse(ResourceCategoryPageResponse::fromCategories(
            $result['items'],
            $query->page,
            $query->pageSize,
            $result['total'],
        ));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Operation\Post(
        path: self::PATH,
        operationId: 'post_api_v1_resource_categories_create',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\RequestBody(required: true, content: new OA\Schema(ref: CreateResourceCategoryDTO::class))]
    #[OA\Response(
        response: 200,
        description: 'Catégorie existante du même nom et du même type',
        content: new OA\Schema(ref: ResourceCategoryResponse::class),
    )]
    #[OA\Response(
        response: 201,
        description: 'Catégorie créée',
        content: new OA\Schema(ref: ResourceCategoryResponse::class),
    )]
    #[ProblemResponse(400, 'Corps JSON mal formé')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(415, 'Format de requête non pris en charge')]
    #[ProblemResponse(422, 'Champs invalides')]
    #[ProblemResponse(503, self::UNAVAILABLE)]
    public function create(
        #[CurrentUser] User $user,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        CreateResourceCategoryDTO $input,
    ): JsonResponse {
        $result = $this->categories->create($user, Uuid::fromString($input->resourceId), $input->name, $input->kind);

        return new JsonResponse(
            ResourceCategoryResponse::fromCategory($result['category']),
            $result['created'] ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    #[Route(self::ITEM_PATH, name: 'rename', methods: ['PATCH'])]
    #[OA\Operation\Patch(
        path: self::PATH.self::ITEM_PATH,
        operationId: 'patch_api_v1_resource_categories_rename',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\RequestBody(required: true, content: new OA\Schema(ref: RenameCategoryDTO::class))]
    #[OA\Parameter(name: 'categoryId', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Catégorie renommée',
        content: new OA\Schema(ref: ResourceCategoryResponse::class),
    )]
    #[ProblemResponse(400, 'Corps JSON mal formé')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(409, 'La ressource contient déjà cette catégorie (resource_category_already_exists)')]
    #[ProblemResponse(415, 'Format de requête non pris en charge')]
    #[ProblemResponse(422, 'Champs invalides')]
    #[ProblemResponse(503, self::UNAVAILABLE)]
    public function rename(
        #[CurrentUser] User $user,
        string $categoryId,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        RenameCategoryDTO $input,
    ): JsonResponse {
        $category = $this->categories->rename($user, $categoryId, $input->name);

        return new JsonResponse(ResourceCategoryResponse::fromCategory($category));
    }

    #[Route(self::ITEM_PATH, name: 'delete', methods: ['DELETE'])]
    #[OA\Operation\Delete(
        path: self::PATH.self::ITEM_PATH,
        operationId: 'delete_api_v1_resource_categories_delete',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\Parameter(name: 'categoryId', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(response: 204, description: 'Catégorie supprimée')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(503, self::UNAVAILABLE)]
    public function delete(#[CurrentUser] User $user, string $categoryId): Response
    {
        $this->categories->delete($user, $categoryId);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}

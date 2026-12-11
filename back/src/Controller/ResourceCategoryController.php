<?php

namespace App\Controller;

use App\DTO\CategoryListQueryDTO;
use App\DTO\CreateCategoryDTO;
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
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Uid\Uuid;

#[Route(self::PATH, name: 'api_v1_resource_categories_', requirements: ['resourceId' => Requirement::UUID], format: 'json')]
#[OA\Tag(name: 'Catégories de ressource')]
final class ResourceCategoryController
{
    private const PATH = ResourcesController::PATH.'/{resourceId}/categories';
    private const ITEM_PATH = '/{categoryId}';

    private const RESOURCE_NOT_FOUND = 'Ressource inaccessible ou introuvable (resource_not_found)';
    private const CATEGORY_NOT_FOUND = 'Catégorie inaccessible ou introuvable (resource_category_not_found)';
    private const RESOURCE_ARCHIVED = 'Ressource archivée (resource_archived)';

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
    #[OA\Parameter\Path(name: 'resourceId', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Page des catégories de la ressource',
        content: new OA\Schema(ref: ResourceCategoryPageResponse::class),
    )]
    #[ProblemResponse(400, 'Paramètres de pagination ou filtre invalides')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(404, self::RESOURCE_NOT_FOUND)]
    public function list(
        #[CurrentUser] User $user,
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
    #[OA\Parameter\Path(name: 'resourceId', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\RequestBody(required: true, content: new OA\Schema(ref: CreateCategoryDTO::class))]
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
    #[ProblemResponse(404, self::RESOURCE_NOT_FOUND)]
    #[ProblemResponse(409, self::RESOURCE_ARCHIVED)]
    public function create(
        #[CurrentUser] User $user,
        Uuid $resourceId,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        CreateCategoryDTO $input,
    ): JsonResponse {
        $result = $this->categories->create($user, $resourceId, $input->name, $input->kind);

        return new JsonResponse(
            ResourceCategoryResponse::fromCategory($result['category']),
            $result['created'] ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    #[Route(self::ITEM_PATH, name: 'rename', requirements: ['categoryId' => Requirement::UUID], methods: ['PATCH'])]
    #[OA\Operation\Patch(
        path: self::PATH.self::ITEM_PATH,
        operationId: 'patch_api_v1_resource_categories_rename',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\RequestBody(required: true, content: new OA\Schema(ref: RenameCategoryDTO::class))]
    #[OA\Parameter\Path(name: 'resourceId', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter\Path(name: 'categoryId', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Catégorie renommée',
        content: new OA\Schema(ref: ResourceCategoryResponse::class),
    )]
    #[ProblemResponse(400, 'Corps JSON mal formé')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(403, 'Droits du propriétaire requis (resource_owner_required)')]
    #[ProblemResponse(404, self::RESOURCE_NOT_FOUND.' / '.self::CATEGORY_NOT_FOUND)]
    #[ProblemResponse(409, 'Ressource archivée (resource_archived) ou catégorie déjà existante (resource_category_already_exists)')]
    #[ProblemResponse(415, 'Format de requête non pris en charge')]
    #[ProblemResponse(422, 'Champs invalides')]
    public function rename(
        #[CurrentUser] User $user,
        Uuid $resourceId,
        Uuid $categoryId,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        RenameCategoryDTO $input,
    ): JsonResponse {
        $category = $this->categories->rename($user, $resourceId, $categoryId, $input->name);

        return new JsonResponse(ResourceCategoryResponse::fromCategory($category));
    }

    #[Route(self::ITEM_PATH, name: 'delete', requirements: ['categoryId' => Requirement::UUID], methods: ['DELETE'])]
    #[OA\Operation\Delete(
        path: self::PATH.self::ITEM_PATH,
        operationId: 'delete_api_v1_resource_categories_delete',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\Parameter\Path(name: 'resourceId', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Parameter\Path(name: 'categoryId', schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(response: 204, description: 'Catégorie supprimée')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(403, 'Droits du propriétaire requis (resource_owner_required)')]
    #[ProblemResponse(404, self::RESOURCE_NOT_FOUND.' / '.self::CATEGORY_NOT_FOUND)]
    #[ProblemResponse(409, self::RESOURCE_ARCHIVED)]
    public function delete(#[CurrentUser] User $user, Uuid $resourceId, Uuid $categoryId): Response
    {
        $this->categories->delete($user, $resourceId, $categoryId);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}

<?php

namespace App\Controller;

use App\DTO\CategoryListQueryDTO;
use App\DTO\CreateUserCategoryDTO;
use App\DTO\RenameCategoryDTO;
use App\DTO\Response\UserCategoryPageResponse;
use App\DTO\Response\UserCategoryResponse;
use App\Entity\User;
use App\Enum\CategoryKind;
use App\OpenApi\ProblemResponse;
use App\Service\UserCategoryService;
use OpenApi\Spec as OA;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

#[Route(self::PATH, name: 'api_v1_user_categories_', format: 'json')]
#[OA\Tag(name: 'Catégories utilisateur')]
final class UserCategoryController
{
    private const PATH = '/api/v1/user-categories';
    private const ITEM_PATH = '/{userCategoryId}';

    public function __construct(
        private readonly UserCategoryService $categories,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Operation\Get(
        path: self::PATH,
        operationId: 'get_api_v1_user_categories_list',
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
    #[OA\Response(
        response: 200,
        description: 'Page des catégories de l’utilisateur',
        content: new OA\Schema(ref: UserCategoryPageResponse::class),
    )]
    #[ProblemResponse(400, 'Paramètres de pagination ou filtre invalides')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    public function list(
        #[CurrentUser] User $user,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        CategoryListQueryDTO $query = new CategoryListQueryDTO(),
    ): JsonResponse {
        $result = $this->categories->listFor($user, $query->kind, $query->page, $query->pageSize);

        return new JsonResponse(UserCategoryPageResponse::fromCategories(
            $result['items'],
            $query->page,
            $query->pageSize,
            $result['total'],
        ));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[OA\Operation\Post(
        path: self::PATH,
        operationId: 'post_api_v1_user_categories_create',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\RequestBody(required: true, content: new OA\Schema(ref: CreateUserCategoryDTO::class))]
    #[OA\Response(
        response: 201,
        description: 'Catégorie créée',
        content: new OA\Schema(ref: UserCategoryResponse::class),
    )]
    #[ProblemResponse(400, 'Corps JSON mal formé')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(409, 'Une catégorie du même nom et du même type existe déjà (user_category_already_exists)')]
    #[ProblemResponse(415, 'Format de requête non pris en charge')]
    #[ProblemResponse(422, 'Champs invalides')]
    public function create(
        #[CurrentUser] User $user,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        CreateUserCategoryDTO $input,
    ): JsonResponse {
        $category = $this->categories->create($user, $input->name, $input->kind);

        return new JsonResponse(UserCategoryResponse::fromCategory($category), Response::HTTP_CREATED);
    }

    #[Route(self::ITEM_PATH, name: 'rename', methods: ['PATCH'])]
    #[OA\Operation\Patch(
        path: self::PATH.self::ITEM_PATH,
        operationId: 'patch_api_v1_user_categories_rename',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\RequestBody(required: true, content: new OA\Schema(ref: RenameCategoryDTO::class))]
    #[OA\Parameter(name: 'userCategoryId', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(
        response: 200,
        description: 'Catégorie renommée',
        content: new OA\Schema(ref: UserCategoryResponse::class),
    )]
    #[ProblemResponse(400, 'Corps JSON mal formé')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(404, 'Catégorie utilisateur introuvable (user_category_not_found)')]
    #[ProblemResponse(409, 'Une catégorie du même nom et du même type existe déjà (user_category_already_exists)')]
    #[ProblemResponse(415, 'Format de requête non pris en charge')]
    #[ProblemResponse(422, 'Champs invalides')]
    public function rename(
        #[CurrentUser] User $user,
        string $userCategoryId,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        RenameCategoryDTO $input,
    ): JsonResponse {
        $category = $this->categories->rename($user, $userCategoryId, $input->name);

        return new JsonResponse(UserCategoryResponse::fromCategory($category));
    }

    #[Route(self::ITEM_PATH, name: 'delete', methods: ['DELETE'])]
    #[OA\Operation\Delete(
        path: self::PATH.self::ITEM_PATH,
        operationId: 'delete_api_v1_user_categories_delete',
        security: [new OA\Security\Requirement(scheme: 'Bearer')],
    )]
    #[OA\Parameter(name: 'userCategoryId', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid'))]
    #[OA\Response(response: 204, description: 'Catégorie supprimée')]
    #[ProblemResponse(401, 'JWT manquant ou invalide')]
    #[ProblemResponse(404, 'Catégorie utilisateur introuvable (user_category_not_found)')]
    public function delete(#[CurrentUser] User $user, string $userCategoryId): Response
    {
        $this->categories->delete($user, $userCategoryId);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}

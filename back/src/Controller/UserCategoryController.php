<?php

namespace App\Controller;

use App\DTO\CategoryListQueryDTO;
use App\DTO\CreateUserCategoryDTO;
use App\DTO\RenameCategoryDTO;
use App\Entity\UserCategory;
use App\Entity\User;
use App\Service\UserCategoryService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;

#[Route('/api/v1/user-categories', name: 'api_v1_user_categories_', format: 'json')]
final class UserCategoryController
{
    public function __construct(
        private readonly UserCategoryService $categories,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(
        #[CurrentUser] User $user,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        CategoryListQueryDTO $query = new CategoryListQueryDTO(),
    ): JsonResponse {
        $result = $this->categories->listFor($user, $query->kind, $query->page, $query->pageSize);

        return new JsonResponse([
            'items' => array_map($this->toArray(...), $result['items']),
            'page' => $query->page,
            'pageSize' => $query->pageSize,
            'total' => $result['total'],
        ]);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(
        #[CurrentUser] User $user,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        CreateUserCategoryDTO $input,
    ): JsonResponse {
        $category = $this->categories->create($user, $input->name, $input->kind);

        return new JsonResponse($this->toArray($category), Response::HTTP_CREATED);
    }

    #[Route('/{userCategoryId}', name: 'rename', methods: ['PATCH'])]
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

        return new JsonResponse($this->toArray($category));
    }

    #[Route('/{userCategoryId}', name: 'delete', methods: ['DELETE'])]
    public function delete(#[CurrentUser] User $user, string $userCategoryId): Response
    {
        $this->categories->delete($user, $userCategoryId);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /** @return array{id: string, name: string, kind: string} */
    private function toArray(UserCategory $category): array
    {
        $id = $category->getId()
            ?? throw new \LogicException('A persisted user category must have an ID.');

        return [
            'id' => $id->toRfc4122(),
            'name' => $category->getName(),
            'kind' => $category->getKind()->value,
        ];
    }
}

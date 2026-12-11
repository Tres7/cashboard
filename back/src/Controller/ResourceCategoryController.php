<?php

namespace App\Controller;

use App\DTO\CategoryListQueryDTO;
use App\DTO\CreateResourceCategoryDTO;
use App\DTO\RenameCategoryDTO;
use App\Entity\ResourceCategory;
use App\Entity\User;
use App\Service\ResourceCategoryService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Uid\Uuid;

#[Route('/api/v1/resource-categories', name: 'api_v1_resource_categories_', format: 'json')]
final class ResourceCategoryController
{
    public function __construct(
        private readonly ResourceCategoryService $categories,
    ) {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(
        #[CurrentUser] User $user,
        #[MapQueryParameter(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        Uuid $resourceId,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)]
        CategoryListQueryDTO $query = new CategoryListQueryDTO(),
    ): JsonResponse {
        $result = $this->categories->listFor($user, $resourceId, $query->kind, $query->page, $query->pageSize);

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
        CreateResourceCategoryDTO $input,
    ): JsonResponse {
        $result = $this->categories->create($user, Uuid::fromString($input->resourceId), $input->name, $input->kind);

        return new JsonResponse(
            $this->toArray($result['category']),
            $result['created'] ? Response::HTTP_CREATED : Response::HTTP_OK,
        );
    }

    #[Route('/{categoryId}', name: 'rename', methods: ['PATCH'])]
    public function rename(
        #[CurrentUser] User $user,
        string $categoryId,
        #[MapRequestPayload(
            acceptFormat: 'json',
            serializationContext: [AbstractNormalizer::ALLOW_EXTRA_ATTRIBUTES => false],
        )]
        RenameCategoryDTO $input,
    ): JsonResponse {
        return new JsonResponse($this->toArray($this->categories->rename($user, $categoryId, $input->name)));
    }

    #[Route('/{categoryId}', name: 'delete', methods: ['DELETE'])]
    public function delete(#[CurrentUser] User $user, string $categoryId): Response
    {
        $this->categories->delete($user, $categoryId);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }

    /** @return array{id: string, name: string, kind: string, resourceId: string} */
    private function toArray(ResourceCategory $category): array
    {
        $id = $category->getId()
            ?? throw new \LogicException('A persisted category must have an ID.');

        return [
            'id' => $id->toRfc4122(),
            'name' => $category->getName(),
            'kind' => $category->getKind()->value,
            'resourceId' => $category->getResourceId(),
        ];
    }
}

<?php

namespace App\OpenApi;

use App\Controller\ResourceCategoryController;
use App\Controller\UserCategoryController;
use App\DTO\CreateResourceCategoryDTO;
use App\DTO\CreateUserCategoryDTO;
use App\DTO\RenameCategoryDTO;
use App\DTO\Response\ResourceCategoryPageResponse;
use App\DTO\Response\ResourceCategoryResponse;
use App\DTO\Response\UserCategoryPageResponse;
use App\DTO\Response\UserCategoryResponse;
use App\Enum\CategoryKind;
use Nelmio\ApiDocBundle\Describer\DescriberInterface;
use Nelmio\ApiDocBundle\OpenApiPhp\Util;
use OpenApi\Annotations\OpenApi;
use OpenApi\Builder;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('nelmio_api_doc.describer.default')]
final readonly class CategoryOpenApiDescriber implements DescriberInterface
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function describe(OpenApi $api): void
    {
        $shared = json_decode($api->toJson(), true, flags: JSON_THROW_ON_ERROR);

        $result = new Builder()
            ->setVersion($shared['openapi'])
            ->setLogger($this->logger)
            ->withDocument([
                // Builder reads input documents as OpenAPI 3.1 and emits the version set above.
                'openapi' => '3.1.0',
                'info' => $shared['info'],
                'components' => $shared['components'],
            ])
            ->addSource([
                new \ReflectionClass(UserCategoryController::class),
                new \ReflectionClass(ResourceCategoryController::class),
                new \ReflectionClass(CreateUserCategoryDTO::class),
                new \ReflectionClass(CreateResourceCategoryDTO::class),
                new \ReflectionClass(RenameCategoryDTO::class),
                new \ReflectionClass(UserCategoryResponse::class),
                new \ReflectionClass(ResourceCategoryResponse::class),
                new \ReflectionClass(UserCategoryPageResponse::class),
                new \ReflectionClass(ResourceCategoryPageResponse::class),
                new \ReflectionClass(CategoryKind::class),
            ])
            ->build();

        if (!$result->isValid()) {
            throw new \RuntimeException('Unable to build the category OpenAPI documentation.');
        }

        $categories = $result->toArray();
        Util::merge($api, [
            'paths' => $categories['paths'],
            'components' => [
                'schemas' => array_diff_key($categories['components']['schemas'], $shared['components']['schemas']),
            ],
            'tags' => $categories['tags'],
        ]);
    }
}

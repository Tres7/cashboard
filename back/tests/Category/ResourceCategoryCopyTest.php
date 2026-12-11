<?php

declare(strict_types=1);

namespace App\Tests\Category;

use App\Entity\Resources;
use App\Entity\User;
use App\Entity\UserCategory;
use App\Enum\CategoryKind;
use App\Exception\ApiProblem;
use App\Repository\ResourcesRepository;
use App\Repository\UserCategoryRepository;
use App\Service\ResourcesService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class ResourceCategoryCopyTest extends TestCase
{
    public function testCreatesTheResourceAndCopiesEachSelectedCategoryOnce(): void
    {
        $owner = new User();
        $id = Uuid::v7();
        $category = new UserCategory($owner, 'Courses', CategoryKind::EXPENSE);
        $selection = $this->createMock(UserCategoryRepository::class);
        $selection->expects(self::once())->method('findSelectedForOwner')
            ->with(self::identicalTo($owner), [$id])->willReturn([$category]);
        $resources = $this->createMock(ResourcesRepository::class);
        $resources->expects(self::once())->method('saveWithCategories')
            ->willReturnCallback(static function (Resources $resource, array $copies) use ($owner): void {
                self::assertSame($owner, $resource->getOwnerId());
                self::assertCount(1, $copies);
                self::assertSame($resource, $copies[0]->getResource());
                self::assertTrue($copies[0]->hasSameNameAndKind('Courses', CategoryKind::EXPENSE));
            });

        new ResourcesService($resources, $selection)
            ->create($owner, 'Espèces', false, [$id->toRfc4122(), strtoupper($id->toRfc4122())]);
    }

    public function testMissingOrForeignSelectionPreventsSavingTheResource(): void
    {
        $owner = new User();
        $selection = $this->createStub(UserCategoryRepository::class);
        $selection->method('findSelectedForOwner')
            ->willReturn([new UserCategory($owner, 'Courses', CategoryKind::EXPENSE)]);
        $resources = $this->createMock(ResourcesRepository::class);
        $resources->expects(self::never())->method('saveWithCategories');

        try {
            new ResourcesService($resources, $selection)
                ->create($owner, 'Espèces', false, [Uuid::v7()->toRfc4122(), Uuid::v7()->toRfc4122()]);
            self::fail('A partially accessible selection must prevent resource creation.');
        } catch (ApiProblem $problem) {
            self::assertSame(Response::HTTP_NOT_FOUND, $problem->getStatusCode());
            self::assertSame('user_category_not_found', $problem->problemCode);
        }
    }
}

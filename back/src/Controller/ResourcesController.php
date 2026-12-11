<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use App\Service\UserService;

#[Route('/api/resources')]
final class ResourcesController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    // CRUD à faire

}

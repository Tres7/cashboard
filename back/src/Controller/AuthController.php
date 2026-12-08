<?php

namespace App\Controller;

use App\DTO\CreateUserDTO;
use App\Service\UserService;
use Symfony\Component\Mime\Email;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Mailer\MailerInterface;

#[Route('/api/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    #[Route('/register', name: 'app_auth_register', methods: ['POST'])]
    public function register(
        #[MapRequestPayload(validationFailedStatusCode: JsonResponse::HTTP_UNPROCESSABLE_ENTITY)] CreateUserDTO $dto,
        MailerInterface $mailer

    ): JsonResponse {

        $user = $this->userService->createUser($dto);

        $mailer->send(
            (new Email())
                ->from('no-reply@cashboard.test')
                ->to($dto->email)
                ->subject('Регистрация в Cashboard')
                ->text('Ваш аккаунт создан.')
        );

        return new JsonResponse([
            'message' => 'User registered successfully',
            'userId' => $user->getId(),
        ], JsonResponse::HTTP_CREATED);
    }
}

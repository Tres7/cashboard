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
use OpenApi\Spec\Operation\Post;
use OpenApi\Spec\MediaType\Json;
use OpenApi\Spec\RequestBody;
use OpenApi\Spec\Response;
use OpenApi\Spec\Property;
use OpenApi\Spec\Schema;

#[Route('/api/v1/auth')]
final class AuthController extends AbstractController
{
    public function __construct(
        private readonly UserService $userService,
    ) {}

    #[Route('/register', name: 'app_auth_register', methods: ['POST'])]
    #[Post(
        path: '/api/v1/auth/register',
        summary: 'Inscription d’un nouvel utilisateur',
        description: 'Crée un compte utilisateur, envoie un e-mail de confirmation et retourne l’identifiant créé.',
        requestBody: new RequestBody(
            required: true,
            description: 'Informations d’inscription',
            content: new Json(ref: '#/components/schemas/CreateUserDTO')
        ),
        responses: [
            new Response(
                response: JsonResponse::HTTP_CREATED,
                description: 'Utilisateur inscrit avec succès',
                content: new Json(
                    required: ['message', 'userId'],
                    properties: [
                        new Property(
                            property: 'message',
                            schema: new Schema(
                                type: 'string',
                                example: 'User registered successfully'
                            ),
                            required: true,
                        ),
                        new Property(
                            property: 'userId',
                            schema: new Schema(
                                type: 'string',
                                format: 'uuid',
                                example: '0194f1c2-7b4a-7000-8000-000000000001'
                            ),
                            required: true,
                        ),
                    ]
                )
            ),
            new Response(
                response: JsonResponse::HTTP_CONFLICT,
                description: 'Adresse e-mail déjà utilisée',
                content: new Json(
                    properties: [
                        new Property(
                            property: 'status',
                            schema: new Schema(type: 'integer', example: 409)
                        ),
                        new Property(
                            property: 'problemCode',
                            schema: new Schema(type: 'string', example: 'email_already_used')
                        ),
                        new Property(
                            property: 'title',
                            schema: new Schema(type: 'string', example: 'Adresse e-mail déjà utilisée')
                        ),
                        new Property(
                            property: 'detail',
                            schema: new Schema(type: 'string', example: 'Utilisez une autre adresse ou connectez-vous.')
                        ),
                    ]
                )
            ),
            new Response(
                response: JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                description: 'Données invalides ou manquantes (validation du payload)',
                content: new Json(
                    properties: [
                        new Property(
                            property: 'type',
                            schema: new Schema(type: 'string', example: 'https://symfony.com/errors/validation')
                        ),
                        new Property(
                            property: 'title',
                            schema: new Schema(type: 'string', example: 'Validation Failed')
                        ),
                        new Property(
                            property: 'status',
                            schema: new Schema(type: 'integer', example: 422)
                        ),
                        new Property(
                            property: 'detail',
                            schema: new Schema(
                                type: 'string',
                                example: 'email: Cette valeur n\'est pas une adresse e-mail valide.'
                            )
                        ),
                    ]
                )
            ),
        ]
    )]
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

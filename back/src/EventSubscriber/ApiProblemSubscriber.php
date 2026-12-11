<?php

namespace App\EventSubscriber;

use App\Exception\ApiProblem;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Exception\ValidationFailedException;

final class ApiProblemSubscriber
{
    private const PROBLEM = '_cashboard_problem';

    #[AsEventListener(event: KernelEvents::EXCEPTION, priority: 10)]
    public function rememberProblem(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !$this->isApi($request)) {
            return;
        }

        $exception = $event->getThrowable();
        if ($exception instanceof ApiProblem) {
            $request->attributes->set(self::PROBLEM, $exception);
            return;
        }

        $validation = $exception->getPrevious();
        if ($validation instanceof ValidationFailedException) {
            $request->attributes->set(self::PROBLEM, $this->validationProblem($validation));
        }
    }

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: 10)]
    public function formatProblem(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $response = $event->getResponse();
        $status = $response->getStatusCode();

        if (!$event->isMainRequest() || !$this->isApi($request) || $status < 400) {
            return;
        }

        $problem = $request->attributes->get(self::PROBLEM);
        $body = $this->problemBody($status, $request->attributes->get('_route'), $problem);

        $headers = $response->headers->all();
        unset(
            $headers['content-length'],
            $headers['content-encoding'],
            $headers['x-debug-exception'],
            $headers['x-debug-exception-file'],
        );
        $headers['content-type'] = 'application/problem+json';

        $event->setResponse(new JsonResponse($body, $status, $headers));
    }

    private function validationProblem(ValidationFailedException $exception): ApiProblem
    {
        $errors = [];
        foreach ($exception->getViolations() as $violation) {
            $field = $violation->getPropertyPath();
            $errors[$field === '' ? '_form' : $field][] = $violation->getMessage();
        }

        return new ApiProblem(
            status: Response::HTTP_UNPROCESSABLE_ENTITY,
            problemCode: 'validation_failed',
            title: 'Validation des champs',
            detail: 'Vérifiez les champs du formulaire.',
            errors: $errors,
        );
    }

    private function problemBody(int $status, ?string $route, ?ApiProblem $problem): array
    {
        $body = [
            'type' => 'about:blank',
            'title' => Response::$statusTexts[$status] ?? 'Error',
            'status' => $status,
            'detail' => $status >= 500
                ? 'Une erreur est survenue. Réessayez plus tard.'
                : 'La requête a échoué.',
            'instance' => 'urn:uuid:' . Uuid::v4()->toRfc4122(),
            'code' => 'http_' . $status,
        ];

        if ($problem !== null) {
            $body['type'] = '/problems/' . str_replace('_', '-', $problem->problemCode);
            $body['title'] = $problem->title;
            $body['detail'] = $problem->getMessage();
            $body['code'] = $problem->problemCode;

            if ($problem->errors !== []) {
                $body['errors'] = $problem->errors;
            }

            return $body;
        }

        if ($status === Response::HTTP_BAD_REQUEST) {
            $body['detail'] = 'La requête est invalide.';
        }

        if ($status === Response::HTTP_UNAUTHORIZED) {
            [$body['code'], $body['detail']] = match ($route) {
                'api_auth_login' => [
                    'invalid_credentials', 'Adresse e-mail ou mot de passe incorrect.',
                ],
                'gesdinet_jwt_refresh_token' => [
                    'invalid_refresh_token', 'Reconnectez-vous pour renouveler la session.',
                ],
                default => [
                    'authentication_required', 'Connectez-vous pour continuer.',
                ],
            };
            $body['type'] = '/problems/' . str_replace('_', '-', $body['code']);
        }

        return $body;
    }

    private function isApi(Request $request): bool
    {
        $path = $request->getPathInfo();

        return $path === '/api' || str_starts_with($path, '/api/');
    }
}

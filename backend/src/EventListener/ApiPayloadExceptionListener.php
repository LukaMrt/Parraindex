<?php

declare(strict_types=1);

namespace App\EventListener;

use App\Api\ApiError;
use App\Api\ApiResponse;
use App\Api\ErrorCode;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Convertit les échecs de #[MapRequestPayload] (corps illisible ou invalide) en
 * enveloppe ApiResponse, au lieu du problem+json par défaut de Symfony que le
 * client front ne sait pas lire.
 */
#[AsEventListener]
final class ApiPayloadExceptionListener
{
    private const array HANDLED_STATUSES = [
        Response::HTTP_BAD_REQUEST,
        Response::HTTP_UNSUPPORTED_MEDIA_TYPE,
        Response::HTTP_UNPROCESSABLE_ENTITY,
    ];

    public function __invoke(ExceptionEvent $event): void
    {
        if (!str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $exception = $event->getThrowable();
        if (!$exception instanceof HttpExceptionInterface) {
            return;
        }

        $status = $exception->getStatusCode();
        if (!in_array($status, self::HANDLED_STATUSES, true)) {
            return;
        }

        $previous = $exception->getPrevious();
        if ($previous instanceof ValidationFailedException) {
            $violations = [];
            foreach ($previous->getViolations() as $violation) {
                $violations[$violation->getPropertyPath()][] = (string) $violation->getMessage();
            }

            $event->setResponse(ApiResponse::validationError($violations));

            return;
        }

        $event->setResponse(ApiResponse::error(
            new ApiError(ErrorCode::VALIDATION_ERROR, 'Corps de requête invalide'),
            $status,
        ));
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Core\Shared\Domain\DomainException;
use App\Core\Shared\Domain\NotFoundDomainException;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

final class DomainErrorResponse
{
    public static function from(DomainException $exception): JsonResponse
    {
        if ($exception instanceof NotFoundDomainException) {
            return self::json('NOT_FOUND', $exception, Response::HTTP_NOT_FOUND);
        }

        return self::json('DOMAIN_ERROR', $exception, Response::HTTP_CONFLICT);
    }

    private static function json(string $type, DomainException $exception, int $status): JsonResponse
    {
        return response()->json([
            'type' => $type,
            'domain' => $exception->domain,
            'code' => $exception->errorCode,
            'app_code' => $exception->appCode,
            'message' => $exception->getMessage(),
        ], $status);
    }
}

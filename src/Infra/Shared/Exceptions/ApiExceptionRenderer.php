<?php

namespace Infra\Shared\Exceptions;

use Domain\Shared\Exceptions\DomainException;
use Domain\Shared\Exceptions\ErrorType;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Infra\Shared\Concerns\InteractsWithResponse;
use Infra\Shared\Enums\HttpStatus;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every API error in the standard envelope.
 *
 * Internal details (exception class, file, line) are only included when
 * APP_DEBUG is on. In production a 500 always says "Server error.".
 */
final class ApiExceptionRenderer
{
    use InteractsWithResponse;

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        // Not an API call, or already a response (e.g. FormRequest::failedValidation): framework default.
        if ((! $request->is('api/*') && ! $request->expectsJson()) || $e instanceof HttpResponseException) {
            return null;
        }

        return match (true) {
            $e instanceof ValidationException => $this->resolveForFailedResponseWith(
                'The given data was invalid.', $e->errors(), HttpStatus::UnprocessableEntity,
            ),
            $e instanceof AuthenticationException => $this->resolveForFailedResponseWith(
                'Unauthenticated.', status: HttpStatus::Unauthorized,
            ),
            $e instanceof DomainException => $this->resolveForFailedResponseWith(
                $e->getMessage(), status: self::statusFor($e->type()),
            ),
            $e instanceof HttpExceptionInterface => $this->envelope(
                false, self::httpMessage($e), $e->getStatusCode(), [],
            )->withHeaders($e->getHeaders()),
            default => $this->resolveForFailedResponseWith(
                'Server error.', config('app.debug') ? self::debug($e) : [],
            ),
        };
    }

    private static function statusFor(ErrorType $type): HttpStatus
    {
        return match ($type) {
            ErrorType::Invalid => HttpStatus::UnprocessableEntity,
            ErrorType::NotFound => HttpStatus::NotFound,
            ErrorType::Unauthenticated => HttpStatus::Unauthorized,
            ErrorType::Forbidden => HttpStatus::Forbidden,
            ErrorType::Conflict => HttpStatus::Conflict,
        };
    }

    /**
     * 404 and 5xx messages can name models, IDs or internals: use the standard status text.
     */
    private static function httpMessage(HttpExceptionInterface $e): string
    {
        $code = $e->getStatusCode();
        $statusText = (Response::$statusTexts[$code] ?? 'Error').'.';

        if ($code === 404 || $code >= 500 || $e->getMessage() === '') {
            return $statusText;
        }

        return $e->getMessage();
    }

    /**
     * @return array<string, int|string>
     */
    private static function debug(Throwable $e): array
    {
        return [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
        ];
    }
}

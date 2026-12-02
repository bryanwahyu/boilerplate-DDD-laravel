<?php

namespace Infra\Shared\Concerns;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;
use Infra\Shared\Enums\HttpStatus;

/**
 * Builds the API response envelope: { success, message, code, data, meta? }.
 */
trait InteractsWithResponse
{
    public function resolveForSuccessResponseWith(string $message, mixed $data = null, HttpStatus $status = HttpStatus::Ok): JsonResponse
    {
        return $this->envelope(true, $message, $status->value, $data);
    }

    public function resolveForFailedResponseWith(string $message, mixed $data = [], HttpStatus $status = HttpStatus::InternalError): JsonResponse
    {
        return $this->envelope(false, $message, $status->value, $data);
    }

    /**
     * @param  LengthAwarePaginator<array-key, mixed>  $data
     */
    public function resolveForSuccessResponseWithPage(string $message, LengthAwarePaginator $data, HttpStatus $status = HttpStatus::Ok): JsonResponse
    {
        return $this->envelope(true, $message, $status->value, $data->items(), [
            'next_page_url' => $data->nextPageUrl(),
            'prev_page_url' => $data->previousPageUrl(),
            'total' => $data->total(),
            'per_page' => $data->perPage(),
            'current_page' => $data->currentPage(),
            'last_page' => $data->lastPage(),
        ]);
    }

    /**
     * @param  CursorPaginator<array-key, mixed>  $data
     */
    public function resolveForSuccessResponseWithCursorPage(string $message, CursorPaginator $data, HttpStatus $status = HttpStatus::Ok): JsonResponse
    {
        return $this->envelope(true, $message, $status->value, $data->items(), [
            'next_page_url' => $data->nextPageUrl(),
            'prev_page_url' => $data->previousPageUrl(),
            'per_page' => $data->perPage(),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $meta
     */
    private function envelope(bool $success, string $message, int $code, mixed $data, ?array $meta = null): JsonResponse
    {
        $payload = [
            'success' => $success,
            'message' => $message,
            'code' => $code,
            'data' => $data,
        ];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $code);
    }
}

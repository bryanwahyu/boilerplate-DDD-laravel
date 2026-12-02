<?php

namespace Infra\Shared\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final class OpenApiController
{
    public function __invoke(): BinaryFileResponse
    {
        if (! config()->boolean('security.api_docs_public')) {
            throw new NotFoundHttpException;
        }

        return response()->file(base_path('docs/openapi.yaml'), [
            'Content-Type' => 'application/yaml; charset=utf-8',
        ]);
    }
}

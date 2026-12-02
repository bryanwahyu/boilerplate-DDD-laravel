<?php

namespace Tests\Concerns;

use Illuminate\Testing\TestResponse;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks real responses against docs/openapi.yaml, so the published contract
 * (and the SDK generated from it) cannot drift from the code.
 */
trait ValidatesOpenApi
{
    private static ?ValidatorInterface $openApi = null;

    /**
     * @param  TestResponse<Response>  $response
     * @return TestResponse<Response>
     */
    protected function assertMatchesOpenApi(TestResponse $response, string $path, string $method): TestResponse
    {
        self::$openApi ??= ValidatorBuilder::fromYamlFile(base_path('docs/openapi.yaml'))->getValidator();

        $this->assertTrue(self::$openApi->validate($response->baseResponse, $path, $method));

        return $response;
    }
}

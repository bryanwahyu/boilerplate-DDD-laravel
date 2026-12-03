<?php

namespace Tests\Feature\Http;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

final class OpenApiTest extends TestCase
{
    public function test_every_api_route_is_documented_and_every_documented_route_exists(): void
    {
        $spec = Yaml::parseFile(base_path('docs/openapi.yaml'));
        $this->assertIsArray($spec);
        $this->assertIsArray($spec['paths']);

        $documented = [];
        foreach ($spec['paths'] as $path => $operations) {
            $this->assertIsArray($operations);
            foreach (array_keys($operations) as $method) {
                $documented[] = strtoupper((string) $method).' /api/v1'.$path;
            }
        }

        $registered = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route): bool => str_starts_with($route->uri(), 'api/v1/'))
            ->flatMap(fn (Route $route) => collect($route->methods())
                ->reject(fn (string $method): bool => $method === 'HEAD')
                ->map(fn (string $method): string => $method.' /'.$route->uri()))
            ->values()
            ->all();

        $this->assertEqualsCanonicalizing($registered, $documented);
    }

    public function test_spec_is_public_outside_production_by_default(): void
    {
        $this->get('/api/v1/openapi.yaml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/yaml; charset=utf-8');
    }

    public function test_spec_can_be_hidden(): void
    {
        config(['security.api_docs_public' => false]);

        $this->get('/api/v1/openapi.yaml')->assertNotFound();
    }
}

<?php

namespace Tests\Feature;

use App\Support\OpenApi\Spec;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * The spec and the application have to describe the same API. These tests fail
 * when one moves without the other.
 */
class SpecTest extends TestCase
{
    public function test_the_document_has_the_required_top_level_fields(): void
    {
        $document = app(Spec::class)->document();

        $this->assertSame('3.1.0', $document['openapi']);
        $this->assertNotEmpty($document['info']['title']);
        $this->assertNotEmpty($document['info']['version']);
        $this->assertNotEmpty($document['paths']);
        $this->assertNotEmpty($document['components']['schemas']);
    }

    public function test_every_api_route_is_documented(): void
    {
        $documented = array_keys(app(Spec::class)->operations());

        foreach ($this->apiRoutes() as $signature) {
            $this->assertContains($signature, $documented, "{$signature} exists in the app but not in openapi.yaml");
        }
    }

    public function test_every_documented_operation_has_a_route(): void
    {
        $routes = $this->apiRoutes();

        foreach (array_keys(app(Spec::class)->operations()) as $signature) {
            $this->assertContains($signature, $routes, "{$signature} is documented but no route answers it");
        }
    }

    public function test_every_reference_resolves(): void
    {
        $document = app(Spec::class)->document();

        foreach ($this->references($document) as $reference) {
            $node = $document;

            foreach (explode('/', str_replace('#/', '', $reference)) as $segment) {
                $this->assertArrayHasKey($segment, $node, "Unresolved reference {$reference}");
                $node = $node[$segment];
            }
        }
    }

    public function test_every_operation_documents_responses_with_descriptions(): void
    {
        $spec = app(Spec::class);

        foreach ($spec->operations() as $signature => $operation) {
            $this->assertNotEmpty($operation['responses'] ?? [], "{$signature} documents no responses");

            foreach ($operation['responses'] as $status => $response) {
                $this->assertArrayHasKey('description', $spec->resolve($response), "{$signature} {$status} has no description");
            }
        }
    }

    /** @return array<int, string> */
    private function apiRoutes(): array
    {
        $signatures = [];

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->uri(), 'api/v1')) {
                continue;
            }

            foreach ($route->methods() as $method) {
                if ($method !== 'HEAD') {
                    // The spec paths are relative to the server URL (…/api/v1).
                    $signatures[] = $method.' /'.ltrim(substr($route->uri(), strlen('api/v1/')), '/');
                }
            }
        }

        sort($signatures);

        return $signatures;
    }

    /** @return array<int, string> */
    private function references(array $node): array
    {
        $references = [];

        array_walk_recursive($node, function ($value, $key) use (&$references) {
            if ($key === '$ref' && is_string($value)) {
                $references[] = $value;
            }
        });

        return $references;
    }
}

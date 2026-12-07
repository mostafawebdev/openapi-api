<?php

namespace App\Support\OpenApi;

use Symfony\Component\Yaml\Yaml;

/**
 * The OpenAPI document is the source of truth: the docs page, the JSON
 * endpoint and the contract tests all read the same file.
 */
class Spec
{
    private ?array $document = null;

    public function path(): string
    {
        return base_path('openapi.yaml');
    }

    public function document(): array
    {
        return $this->document ??= Yaml::parseFile($this->path());
    }

    /** @return array<string, array<string, mixed>> keyed by "GET /api/v1/projects" */
    public function operations(): array
    {
        $operations = [];

        $verbs = ['get', 'post', 'put', 'patch', 'delete', 'head', 'options'];

        foreach ($this->document()['paths'] as $path => $methods) {
            foreach ($methods as $method => $operation) {
                if (! in_array(strtolower($method), $verbs, true)) {
                    continue; // path-level parameters, summary, description
                }

                $operations[strtoupper($method).' '.$path] = $operation;
            }
        }

        return $operations;
    }

    public function schema(string $name): ?array
    {
        return $this->document()['components']['schemas'][$name] ?? null;
    }

    /** Follow a local $ref until a concrete schema is reached. */
    public function resolve(array $schema): array
    {
        $guard = 0;

        while (isset($schema['$ref']) && $guard++ < 20) {
            $pointer = str_replace('#/', '', $schema['$ref']);
            $node = $this->document();

            foreach (explode('/', $pointer) as $segment) {
                $node = $node[$segment] ?? null;
            }

            if (! is_array($node)) {
                return [];
            }

            $schema = $node;
        }

        return $schema;
    }
}

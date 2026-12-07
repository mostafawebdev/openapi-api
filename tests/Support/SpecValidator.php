<?php

namespace Tests\Support;

use App\Support\OpenApi\Spec;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Assert;

/**
 * A deliberately small OpenAPI checker: enough to prove a response matches the
 * document (status, content type, required keys, types, enums, no stray
 * properties) without pulling in a full JSON Schema implementation.
 */
class SpecValidator
{
    public function __construct(private Spec $spec) {}

    public function assertResponseMatches(TestResponse $response, string $method, string $path, ?int $expectedStatus = null): void
    {
        $operation = $this->spec->operations()[strtoupper($method).' '.$path] ?? null;

        Assert::assertNotNull($operation, "openapi.yaml documents no {$method} {$path}");
        Assert::assertNotNull($expectedStatus, "No expected status given for {$method} {$path}");
        Assert::assertSame($expectedStatus, $response->getStatusCode(), "{$method} {$path} returned {$response->getStatusCode()}, expected {$expectedStatus}");

        $documented = $operation['responses'] ?? [];
        Assert::assertArrayHasKey(
            (string) $response->getStatusCode(),
            $documented,
            "openapi.yaml documents no ".$response->getStatusCode()." response for {$method} {$path}",
        );

        $specResponse = $this->spec->resolve($documented[(string) $response->getStatusCode()]);

        if ($response->getStatusCode() === 204) {
            Assert::assertSame('', $response->getContent(), "{$method} {$path} returned a body with 204");

            return;
        }

        Assert::assertStringStartsWith(
            'application/json',
            (string) $response->headers->get('Content-Type'),
            "{$method} {$path} did not return JSON",
        );

        $schema = $specResponse['content']['application/json']['schema'] ?? null;
        Assert::assertNotNull($schema, "The documented ".$response->getStatusCode()." response for {$method} {$path} has no JSON schema");

        $errors = $this->validate($response->json(), $schema);

        Assert::assertSame([], $errors, "{$method} {$path} does not match openapi.yaml:\n".implode("\n", $errors));
    }

    /** @return array<int, string> */
    public function validate(mixed $value, array $schema, string $path = '$'): array
    {
        $schema = $this->spec->resolve($schema);
        $errors = [];

        if (isset($schema['type'])) {
            $types = (array) $schema['type'];
            $nonNull = array_values(array_filter($types, fn ($type) => $type !== 'null'));

            if ($value === null) {
                if (! in_array('null', $types, true)) {
                    $errors[] = "{$path}: null is not allowed (expected ".implode('|', $types).')';
                }

                return $errors;
            }

            $actual = $this->typeOf($value);

            if (! in_array($actual, $nonNull, true) && ! ($actual === 'integer' && in_array('number', $nonNull, true))) {
                $errors[] = "{$path}: expected ".implode('|', $nonNull).", got {$actual}";

                return $errors;
            }
        }

        if (isset($schema['enum']) && ! in_array($value, $schema['enum'], true)) {
            $errors[] = "{$path}: ".json_encode($value).' is not one of '.implode(', ', $schema['enum']);
        }

        if (is_array($value) && isset($schema['properties'])) {
            foreach ($schema['required'] ?? [] as $key) {
                if (! array_key_exists($key, $value)) {
                    $errors[] = "{$path}: missing required property '{$key}'";
                }
            }

            foreach ($value as $key => $child) {
                if (isset($schema['properties'][$key])) {
                    $errors = array_merge($errors, $this->validate($child, $schema['properties'][$key], "{$path}.{$key}"));
                } elseif (($schema['additionalProperties'] ?? true) === false) {
                    $errors[] = "{$path}: property '{$key}' is not in the spec";
                }
            }
        }

        if (is_array($value) && isset($schema['items'])) {
            foreach (array_values($value) as $index => $item) {
                $errors = array_merge($errors, $this->validate($item, $schema['items'], "{$path}[{$index}]"));
            }
        }

        if (isset($schema['maxLength']) && is_string($value) && mb_strlen($value) > $schema['maxLength']) {
            $errors[] = "{$path}: longer than {$schema['maxLength']} characters";
        }

        if (isset($schema['minimum']) && is_numeric($value) && $value < $schema['minimum']) {
            $errors[] = "{$path}: below the minimum of {$schema['minimum']}";
        }

        return $errors;
    }

    private function typeOf(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'number',
            is_string($value) => 'string',
            is_array($value) && array_is_list($value) => 'array',
            is_array($value) => 'object',
            default => get_debug_type($value),
        };
    }
}

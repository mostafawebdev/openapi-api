<?php

namespace App\Http\Controllers;

use App\Support\OpenApi\Spec;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class DocsController extends Controller
{
    public function __construct(private Spec $spec) {}

    public function index(): View
    {
        $document = $this->spec->document();

        $operations = [];

        $verbs = ['get', 'post', 'put', 'patch', 'delete', 'head', 'options'];
        $globalSecurity = $document['security'] ?? [];

        foreach ($document['paths'] as $path => $methods) {
            foreach ($methods as $method => $operation) {
                if (! in_array(strtolower($method), $verbs, true)) {
                    continue; // path-level parameters, summary, description
                }

                $operations[] = [
                    'method' => strtoupper($method),
                    'path' => $path,
                    'summary' => $operation['summary'] ?? '',
                    'responses' => array_keys($operation['responses'] ?? []),
                    'auth' => ! empty($operation['security'] ?? $globalSecurity),
                ];
            }
        }

        return view('docs.index', [
            'info' => $document['info'],
            'operations' => $operations,
            'schemas' => array_keys($document['components']['schemas'] ?? []),
        ]);
    }

    public function spec(): JsonResponse
    {
        return response()->json($this->spec->document());
    }
}

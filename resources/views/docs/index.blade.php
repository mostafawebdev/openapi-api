<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $info['title'] }} · docs</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <main class="wrap">
        <header class="hero">
            <div class="eyebrow">OpenAPI {{ $info['version'] }} · generated from openapi.yaml</div>
            <h1>{{ $info['title'] }}</h1>
            <p class="lede">{{ $info['description'] }}</p>
            <p class="small muted">
                This page is rendered from the same file the contract tests validate against.
                Raw document: <a href="{{ route('docs.spec') }}">/openapi.json</a>.
            </p>
        </header>

        <section>
            <h2>Endpoints</h2>
            <table>
                <thead>
                    <tr><th>Method</th><th>Path</th><th>What it does</th><th>Responses</th></tr>
                </thead>
                <tbody>
                    @foreach ($operations as $operation)
                        <tr>
                            <td><span class="method method-{{ strtolower($operation['method']) }}">{{ $operation['method'] }}</span></td>
                            <td class="path">{{ $operation['path'] }}</td>
                            <td>
                                {{ $operation['summary'] }}
                                @unless ($operation['auth'])
                                    <span class="badge">no token</span>
                                @endunless
                            </td>
                            <td class="small muted">{{ implode(' · ', $operation['responses']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section>
            <h2>Schemas</h2>
            <p class="small muted">{{ implode(' · ', $schemas) }}</p>
        </section>

        <section>
            <h2>Try it</h2>
            <pre class="code">curl -s -X POST http://127.0.0.1:8000/api/v1/tokens \
  -H 'Content-Type: application/json' \
  -d '{"email":"demo@cadence.test","password":"password"}'

curl -s http://127.0.0.1:8000/api/v1/projects \
  -H 'Authorization: Bearer cad_...' \
  -H 'Accept: application/json'</pre>
        </section>
    </main>
</body>
</html>

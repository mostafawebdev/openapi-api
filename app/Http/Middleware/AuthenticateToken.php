<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $plain = $request->bearerToken();
        $token = $plain ? ApiToken::findUsable($plain) : null;

        if ($token === null) {
            return response()->json([
                'message' => 'Unauthenticated. Send an API token as "Authorization: Bearer <token>".',
            ], 401);
        }

        $token->forceFill(['last_used_at' => now()])->save();

        $request->setUserResolver(fn () => $token->user);

        return $next($request);
    }
}

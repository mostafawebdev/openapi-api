<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TokenController extends Controller
{
    /** Exchange an email and password for a bearer token. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'name' => ['nullable', 'string', 'max:60'],
            'expires_in_days' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 401);
        }

        [$token, $plain] = ApiToken::issue(
            $user,
            $data['name'] ?? 'api',
            now()->addDays($data['expires_in_days'] ?? 30),
        );

        return response()->json([
            'token' => $plain,
            'type' => 'Bearer',
            'expires_at' => $token->expires_at->toIso8601String(),
        ], 201);
    }
}

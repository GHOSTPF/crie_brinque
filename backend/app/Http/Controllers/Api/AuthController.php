<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    /**
     * Autentica por e-mail/senha e emite um token Sanctum (Bearer).
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();

        $user = User::query()->where('email', $credentials['email'])->first();

        // Mensagem genérica para não revelar se o e-mail existe.
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'E-mail ou senha inválidos.',
            ]);
        }

        $expiresAt = ($minutes = (int) config('sanctum.expiration')) > 0
            ? now()->addMinutes($minutes)
            : null;

        $token = $user->createToken(
            $credentials['device_name'] ?? 'printcost3d-spa',
            ['*'],
            $expiresAt
        );

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt?->toIso8601String(),
            'user' => (new UserResource($user))->resolve($request),
        ]);
    }

    /**
     * Revoga somente o token utilizado nesta sessão.
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Sessão encerrada.']);
    }

    public function user(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}

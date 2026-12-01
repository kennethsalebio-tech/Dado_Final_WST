<?php

namespace App\Http\Controllers\Api;

use App\Auth\JwtGuard;
use App\Auth\JwtService;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    public function __construct(private readonly JwtService $jwt) {}

    /**
     * Register a new account and return an access token.
     */
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $user = User::create($data);

        return ApiResponse::success(
            $this->tokenResponse($user),
            'Account registered.',
            201,
        );
    }

    /**
     * Exchange credentials for an access token.
     */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            return ApiResponse::error(
                'The provided credentials are incorrect.',
                401,
                code: 'invalid_credentials',
            );
        }

        return ApiResponse::success($this->tokenResponse($user), 'Authenticated.');
    }

    /**
     * Return the authenticated user.
     */
    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(
            ['user' => $this->userData($request->user())],
            'Authenticated user retrieved.',
        );
    }

    /**
     * Revoke the current token and issue a replacement.
     */
    public function refresh(Request $request): JsonResponse
    {
        $guard = $this->guard();
        $payload = $guard->payload();
        $user = $guard->user();

        if ($payload === null || $user === null) {
            return ApiResponse::error('A valid token is required.', 401);
        }

        $this->jwt->revoke($payload);

        $abilities = is_array($payload->abilities ?? null) ? $payload->abilities : ['*'];

        return ApiResponse::success([
            'user' => $this->userData($user),
            ...$this->jwt->issue($user, $abilities),
        ], 'Token refreshed.');
    }

    /**
     * Revoke the current token.
     */
    public function logout(Request $request): JsonResponse
    {
        $payload = $this->guard()->payload();

        if ($payload !== null) {
            $this->jwt->revoke($payload);
        }

        return ApiResponse::success(null, 'Signed out.');
    }

    /**
     * Shape a token response for the client.
     *
     * @return array<string, mixed>
     */
    private function tokenResponse(User $user): array
    {
        return [
            'user' => $this->userData($user),
            ...$this->jwt->issue($user, ['*']),
        ];
    }

    /**
     * Shape a user for the API.
     *
     * @return array<string, mixed>
     */
    private function userData(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $user->created_at?->toIso8601String(),
        ];
    }

    private function guard(): JwtGuard
    {
        /** @var JwtGuard $guard */
        $guard = auth('jwt');

        return $guard;
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Auth\JwtGuard;
use App\Auth\JwtService;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Knuckles\Scribe\Attributes\Group;

#[Group('Authentication', 'Register an account, sign in, inspect the current user, and manage tokens.')]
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

        $data['role'] = UserRole::Viewer->value;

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
            ['user' => new UserResource($request->user())],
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

        return ApiResponse::success([
            'user' => new UserResource($user),
            ...$this->jwt->issue($user, $this->abilitiesFor($user)),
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
            'user' => new UserResource($user),
            ...$this->jwt->issue($user, $this->abilitiesFor($user)),
        ];
    }

    /**
     * The abilities granted to a newly issued token.
     *
     * @return list<string>
     */
    private function abilitiesFor(User $user): array
    {
        return $user->role->abilities();
    }

    private function guard(): JwtGuard
    {
        /** @var JwtGuard $guard */
        $guard = auth('jwt');

        return $guard;
    }
}

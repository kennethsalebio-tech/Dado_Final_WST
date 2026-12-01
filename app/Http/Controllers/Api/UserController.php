<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Queries\SortQuery;
use App\Http\Queries\UserFilter;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Http\Responses\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Knuckles\Scribe\Attributes\Group;

#[Group('Users', 'Administrator-only account management and role assignment.')]
class UserController extends Controller
{
    /**
     * List accounts.
     */
    public function index(UserFilter $filter, SortQuery $sort): JsonResponse
    {
        $this->authorize('viewAny', User::class);

        $query = User::query();

        $filter->apply($query);
        $sort->apply($query, [
            'name',
            'email',
            'role',
            'created_at',
        ], ['name' => 'asc']);

        $users = $query->paginate(15);

        return ApiResponse::paginated(
            $users,
            UserResource::collection($users->getCollection()),
            'Users retrieved.',
        );
    }

    /**
     * Create an account.
     */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $user = User::create($request->validated());

        return ApiResponse::success(new UserResource($user), 'User created.', 201);
    }

    /**
     * Show an account.
     */
    public function show(User $user): JsonResponse
    {
        $this->authorize('view', $user);

        return ApiResponse::success(new UserResource($user), 'User retrieved.');
    }

    /**
     * Replace an account's mutable fields.
     */
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();

        if (empty($data['password'])) {
            unset($data['password']);
        }

        if (isset($data['role']) && UserRole::from($data['role']) !== UserRole::Admin) {
            $this->ensureAnotherAdminRemains($user);
        }

        $user->update($data);

        return ApiResponse::success(new UserResource($user), 'User updated.');
    }

    /**
     * Delete an account.
     */
    public function destroy(User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $user->delete();

        return ApiResponse::success(null, 'User deleted.');
    }

    /**
     * Prevent the last administrator from losing admin access.
     */
    private function ensureAnotherAdminRemains(User $user): void
    {
        if ($user->role !== UserRole::Admin) {
            return;
        }

        $hasAnotherAdmin = User::query()
            ->where('role', UserRole::Admin->value)
            ->whereKeyNot($user->id)
            ->exists();

        if (! $hasAnotherAdmin) {
            throw ValidationException::withMessages([
                'role' => 'At least one administrator must remain.',
            ]);
        }
    }
}

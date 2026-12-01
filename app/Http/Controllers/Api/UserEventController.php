<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Queries\EventFilter;
use App\Http\Queries\EventIncludes;
use App\Http\Queries\SortQuery;
use App\Http\Resources\EventResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Group;

#[Group('Users', 'Administrator-only account management and role assignment.')]
class UserEventController extends Controller
{
    /**
     * List the events belonging to a user.
     */
    public function index(
        User $user,
        EventFilter $filter,
        SortQuery $sort,
        EventIncludes $includes,
    ): JsonResponse {
        $this->authorize('viewAny', Event::class);

        $query = $user->events()
            ->with(['user', ...$includes->relations()]);

        $filter->apply($query);
        $sort->apply($query, [
            'name',
            'location',
            'starts_at',
            'status',
            'budget',
            'created_at',
        ], ['starts_at' => 'asc']);

        $events = $query->paginate(15);

        return ApiResponse::paginated(
            $events,
            EventResource::collection($events->getCollection()),
            'User events retrieved.',
        );
    }

    /**
     * Show one of a user's events.
     */
    public function show(User $user, Event $event, EventIncludes $includes): JsonResponse
    {
        $this->authorize('view', $event);

        $event->load(['user', ...$includes->relations()]);

        return ApiResponse::success(new EventResource($event), 'User event retrieved.');
    }
}

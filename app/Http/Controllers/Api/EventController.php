<?php

namespace App\Http\Controllers\Api;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Queries\EventFilter;
use App\Http\Queries\EventIncludes;
use App\Http\Queries\SortQuery;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Knuckles\Scribe\Attributes\Group;

#[Group('Events', 'Create and browse RSVP events, budgets, and finance summaries.')]
class EventController extends Controller
{
    /**
     * List every event.
     */
    public function index(
        Request $request,
        EventFilter $filter,
        SortQuery $sort,
        EventIncludes $includes,
    ): JsonResponse {
        $this->authorize('viewAny', Event::class);

        $query = Event::query()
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
            'Events retrieved.',
        );
    }

    /**
     * Create a new event for the authenticated user.
     */
    public function store(StoreEventRequest $request): JsonResponse
    {
        $this->authorize('create', Event::class);

        $data = $request->validated();
        $data['status'] ??= EventStatus::Draft->value;

        $event = $request->user()->events()->create($data);
        $event->load('user');

        return ApiResponse::success(new EventResource($event), 'Event created.', 201);
    }

    /**
     * Replace an event's mutable fields.
     */
    public function update(UpdateEventRequest $request, Event $event): JsonResponse
    {
        $this->authorize('update', $event);

        $event->update($request->validated());
        $event->load('user');

        return ApiResponse::success(new EventResource($event), 'Event updated.');
    }

    /**
     * Delete an event and everything that belongs to it.
     */
    public function destroy(Event $event): JsonResponse
    {
        $this->authorize('delete', $event);

        $event->delete();

        return ApiResponse::success(null, 'Event deleted.');
    }

    /**
     * Show a single event.
     */
    public function show(Event $event, EventIncludes $includes): JsonResponse
    {
        $this->authorize('view', $event);

        $event->load(['user', ...$includes->relations()]);

        return ApiResponse::success(new EventResource($event), 'Event retrieved.');
    }
}

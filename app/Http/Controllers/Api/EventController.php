<?php

namespace App\Http\Controllers\Api;

use App\Enums\EventStatus;
use App\Http\Controllers\Controller;
use App\Http\Queries\EventFilter;
use App\Http\Queries\SortQuery;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EventController extends Controller
{
    /**
     * Relations a client may request through the include parameter.
     *
     * @var list<string>
     */
    private const ALLOWED_INCLUDES = [
        'organizer',
        'guests',
        'expenses',
        'contributions',
        'finance',
    ];

    /**
     * List every event.
     */
    public function index(Request $request, EventFilter $filter, SortQuery $sort): JsonResponse
    {
        $this->authorize('viewAny', Event::class);

        $includes = $this->parseIncludes($request);

        $query = Event::query()
            ->with(['user', ...$this->relationsFor($includes)]);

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
    public function show(Request $request, Event $event): JsonResponse
    {
        $this->authorize('view', $event);

        $event->load(['user', ...$this->relationsFor($this->parseIncludes($request))]);

        return ApiResponse::success(new EventResource($event), 'Event retrieved.');
    }

    /**
     * Validate and normalise the requested includes.
     *
     * @return list<string>
     */
    private function parseIncludes(Request $request): array
    {
        $includes = collect(explode(',', (string) $request->query('include')))
            ->map(fn (string $include) => trim($include))
            ->filter()
            ->unique()
            ->values();

        $unknown = $includes->diff(self::ALLOWED_INCLUDES);

        if ($unknown->isNotEmpty()) {
            throw ValidationException::withMessages([
                'include' => 'Unknown include(s): '.$unknown->implode(', ').'.',
            ]);
        }

        return $includes->all();
    }

    /**
     * Map requested includes to eager loads.
     *
     * @param  list<string>  $includes
     * @return list<string>
     */
    private function relationsFor(array $includes): array
    {
        $relations = array_values(array_intersect(
            $includes,
            ['guests', 'expenses', 'contributions'],
        ));

        if (in_array('finance', $includes, true)) {
            $relations = array_values(array_unique([
                ...$relations,
                'expenses',
                'contributions',
            ]));
        }

        return $relations;
    }
}

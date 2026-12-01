<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

class EventController extends Controller
{
    /**
     * List every event.
     */
    public function index(): JsonResponse
    {
        $events = Event::query()
            ->with('user')
            ->orderBy('starts_at')
            ->paginate(15);

        return ApiResponse::success(
            EventResource::collection($events->getCollection()),
            'Events retrieved.',
            meta: [
                'current_page' => $events->currentPage(),
                'per_page' => $events->perPage(),
                'last_page' => $events->lastPage(),
                'total' => $events->total(),
            ],
        );
    }

    /**
     * Show a single event.
     */
    public function show(Event $event): JsonResponse
    {
        $event->load('user');

        return ApiResponse::success(new EventResource($event), 'Event retrieved.');
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
            ->get()
            ->map(fn (Event $event) => $this->eventData($event));

        return ApiResponse::success($events, 'Events retrieved.');
    }

    /**
     * Show a single event.
     */
    public function show(Event $event): JsonResponse
    {
        $event->load('user');

        return ApiResponse::success($this->eventData($event), 'Event retrieved.');
    }

    /**
     * Shape an event for the API.
     *
     * @return array<string, mixed>
     */
    private function eventData(Event $event): array
    {
        return [
            'id' => $event->id,
            'name' => $event->name,
            'description' => $event->description,
            'location' => $event->location,
            'starts_at' => $event->starts_at->toIso8601String(),
            'status' => $event->status->value,
            'budget' => (float) $event->budget,
            'organizer' => [
                'id' => $event->user->id,
                'name' => $event->user->name,
            ],
            'created_at' => $event->created_at->toIso8601String(),
            'updated_at' => $event->updated_at->toIso8601String(),
        ];
    }
}

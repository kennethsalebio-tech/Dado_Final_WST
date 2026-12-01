<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\GuestResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Http\JsonResponse;

class GuestController extends Controller
{
    /**
     * List the guest list for an event.
     */
    public function index(Event $event): JsonResponse
    {
        $guests = $event->guests()->orderBy('name')->paginate(30);

        return ApiResponse::paginated(
            $guests,
            GuestResource::collection($guests->getCollection()),
            'Guests retrieved.',
        );
    }

    /**
     * Show a guest from an event's guest list.
     */
    public function show(Event $event, Guest $guest): JsonResponse
    {
        return ApiResponse::success(new GuestResource($guest), 'Guest retrieved.');
    }
}

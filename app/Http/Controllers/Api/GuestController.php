<?php

namespace App\Http\Controllers\Api;

use App\Enums\RsvpStatus;
use App\Http\Controllers\Controller;
use App\Http\Queries\SortQuery;
use App\Http\Requests\StoreGuestRequest;
use App\Http\Requests\UpdateGuestRequest;
use App\Http\Resources\GuestResource;
use App\Http\Responses\ApiResponse;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Group;

#[Group('Guests', 'Manage the guest list and RSVP status for an event.')]
class GuestController extends Controller
{
    /**
     * List the guest list for an event.
     */
    public function index(Event $event, SortQuery $sort): JsonResponse
    {
        $this->authorize('viewAny', [Guest::class, $event]);

        $query = $event->guests();

        $sort->apply($query, [
            'name',
            'email',
            'rsvp_status',
            'party_size',
            'responded_at',
            'created_at',
        ], ['name' => 'asc']);

        $guests = $query->paginate(30);

        return ApiResponse::paginated(
            $guests,
            GuestResource::collection($guests->getCollection()),
            'Guests retrieved.',
        );
    }

    /**
     * Add a guest to the event's guest list.
     */
    public function store(StoreGuestRequest $request, Event $event): JsonResponse
    {
        $this->authorize('create', [Guest::class, $event]);

        $data = $request->validated();

        if (
            ($data['rsvp_status'] ?? RsvpStatus::Invited->value) !== RsvpStatus::Invited->value
            && empty($data['responded_at'])
        ) {
            $data['responded_at'] = now();
        }

        $guest = $event->guests()->create($data);

        return ApiResponse::success(new GuestResource($guest), 'Guest created.', 201);
    }

    /**
     * Replace a guest's mutable fields.
     */
    public function update(UpdateGuestRequest $request, Event $event, Guest $guest): JsonResponse
    {
        $this->authorize('update', [$guest, $event]);

        $data = $request->validated();

        if (
            isset($data['rsvp_status'])
            && $data['rsvp_status'] !== RsvpStatus::Invited->value
            && empty($data['responded_at'])
        ) {
            $data['responded_at'] = now();
        }

        $guest->update($data);

        return ApiResponse::success(new GuestResource($guest), 'Guest updated.');
    }

    /**
     * Remove a guest from the event.
     */
    public function destroy(Event $event, Guest $guest): JsonResponse
    {
        $this->authorize('delete', [$guest, $event]);

        $guest->delete();

        return ApiResponse::success(null, 'Guest deleted.');
    }

    /**
     * Show a guest from an event's guest list.
     */
    public function show(Event $event, Guest $guest): JsonResponse
    {
        $this->authorize('view', [$guest, $event]);

        return ApiResponse::success(new GuestResource($guest), 'Guest retrieved.');
    }
}

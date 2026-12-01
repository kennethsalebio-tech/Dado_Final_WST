<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Queries\SortQuery;
use App\Http\Requests\StoreContributionRequest;
use App\Http\Requests\UpdateContributionRequest;
use App\Http\Resources\ContributionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Contribution;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Knuckles\Scribe\Attributes\Group;

#[Group('Contributions', 'Record and review money collected for an event.')]
class ContributionController extends Controller
{
    /**
     * List the contributions collected for an event.
     */
    public function index(Event $event, SortQuery $sort): JsonResponse
    {
        $this->authorize('viewAny', [Contribution::class, $event]);

        $query = $event->contributions();

        $sort->apply($query, [
            'contributor_name',
            'amount',
            'method',
            'received_on',
            'created_at',
        ], ['received_on' => 'desc']);

        $contributions = $query->paginate(30);

        return ApiResponse::paginated(
            $contributions,
            ContributionResource::collection($contributions->getCollection()),
            'Contributions retrieved.',
        );
    }

    /**
     * Record a contribution for the event.
     */
    public function store(StoreContributionRequest $request, Event $event): JsonResponse
    {
        $this->authorize('create', [Contribution::class, $event]);

        $contribution = $event->contributions()->create($request->validated());
        $contribution->load('guest');

        return ApiResponse::success(new ContributionResource($contribution), 'Contribution recorded.', 201);
    }

    /**
     * Replace a contribution's mutable fields.
     */
    public function update(UpdateContributionRequest $request, Event $event, Contribution $contribution): JsonResponse
    {
        $this->authorize('update', [$contribution, $event]);

        $contribution->update($request->validated());
        $contribution->load('guest');

        return ApiResponse::success(new ContributionResource($contribution), 'Contribution updated.');
    }

    /**
     * Remove a contribution from the event.
     */
    public function destroy(Event $event, Contribution $contribution): JsonResponse
    {
        $this->authorize('delete', [$contribution, $event]);

        $contribution->delete();

        return ApiResponse::success(null, 'Contribution deleted.');
    }

    /**
     * Show a single contribution for an event.
     */
    public function show(Event $event, Contribution $contribution): JsonResponse
    {
        $this->authorize('view', [$contribution, $event]);

        $contribution->load('guest');

        return ApiResponse::success(new ContributionResource($contribution), 'Contribution retrieved.');
    }
}

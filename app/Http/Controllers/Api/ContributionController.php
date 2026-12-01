<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ContributionResource;
use App\Http\Responses\ApiResponse;
use App\Models\Contribution;
use App\Models\Event;
use Illuminate\Http\JsonResponse;

class ContributionController extends Controller
{
    /**
     * List the contributions collected for an event.
     */
    public function index(Event $event): JsonResponse
    {
        $contributions = $event->contributions()
            ->orderByDesc('received_on')
            ->paginate(30);

        return ApiResponse::paginated(
            $contributions,
            ContributionResource::collection($contributions->getCollection()),
            'Contributions retrieved.',
        );
    }

    /**
     * Show a single contribution for an event.
     */
    public function show(Event $event, Contribution $contribution): JsonResponse
    {
        $contribution->load('guest');

        return ApiResponse::success(new ContributionResource($contribution), 'Contribution retrieved.');
    }
}

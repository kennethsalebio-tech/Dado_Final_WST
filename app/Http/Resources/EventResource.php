<?php

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Event
 */
class EventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->when(
                ! $request->routeIs('events.index'),
                $this->description,
            ),
            'location' => $this->location,
            'starts_at' => $this->starts_at->toIso8601String(),
            'status' => $this->status->value,
            'budget' => (float) $this->budget,
            'finance' => $this->when(
                $this->relationLoaded('expenses') && $this->relationLoaded('contributions'),
                fn () => $this->financeSummary(),
            ),
            'organizer' => new UserResource($this->whenLoaded('user')),
            'guests' => GuestResource::collection($this->whenLoaded('guests')),
            'expenses' => ExpenseResource::collection($this->whenLoaded('expenses')),
            'contributions' => ContributionResource::collection($this->whenLoaded('contributions')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Summarise the event budget, spending, and collections.
     *
     * @return array<string, float>
     */
    private function financeSummary(): array
    {
        $budget = (float) $this->budget;
        $expenses = (float) $this->expenses->sum('amount');
        $contributions = (float) $this->contributions->sum('amount');

        return [
            'budget' => $budget,
            'total_expenses' => $expenses,
            'total_contributions' => $contributions,
            'balance' => round($budget - $expenses + $contributions, 2),
        ];
    }
}

<?php

namespace App\Http\Resources;

use App\Models\Contribution;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Contribution
 */
class ContributionResource extends JsonResource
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
            'contributor_name' => $this->contributor_name,
            'amount' => (float) $this->amount,
            'method' => $this->method,
            'received_on' => $this->received_on->toDateString(),
            'guest' => new GuestResource($this->whenLoaded('guest')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

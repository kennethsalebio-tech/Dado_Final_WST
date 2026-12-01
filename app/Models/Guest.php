<?php

namespace App\Models;

use App\Enums\RsvpStatus;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['event_id', 'name', 'email', 'phone', 'rsvp_status', 'party_size', 'responded_at'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    /**
     * Default attribute values for a new guest.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'rsvp_status' => 'invited',
        'party_size' => 1,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rsvp_status' => RsvpStatus::class,
            'party_size' => 'integer',
            'responded_at' => 'datetime',
        ];
    }

    /**
     * The event this guest was invited to.
     *
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}

<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContributionRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Event $event */
        $event = $this->route('event');

        return [
            'guest_id' => [
                'nullable',
                'integer',
                Rule::exists('guests', 'id')
                    ->where(fn ($query) => $query->where('event_id', $event->id)),
            ],
            'contributor_name' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:9999999999'],
            'method' => ['required', Rule::in(['cash', 'gcash', 'bank', 'other'])],
            'received_on' => ['required', 'date'],
        ];
    }
}

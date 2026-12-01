<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContributionRequest extends FormRequest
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
        $presence = $this->isMethod('PATCH') ? 'sometimes' : 'required';

        /** @var Event $event */
        $event = $this->route('event');

        return [
            'guest_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('guests', 'id')
                    ->where(fn ($query) => $query->where('event_id', $event->id)),
            ],
            'contributor_name' => [$presence, 'string', 'max:255'],
            'amount' => [$presence, 'numeric', 'min:0.01', 'max:9999999999'],
            'method' => [$presence, Rule::in(['cash', 'gcash', 'bank', 'other'])],
            'received_on' => [$presence, 'date'],
        ];
    }
}

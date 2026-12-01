<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateExpenseRequest extends FormRequest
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

        return [
            'category' => [$presence, 'string', 'max:100'],
            'description' => [$presence, 'string', 'max:255'],
            'amount' => [$presence, 'numeric', 'min:0.01', 'max:9999999999'],
            'incurred_on' => [$presence, 'date'],
        ];
    }
}

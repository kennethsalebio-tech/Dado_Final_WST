<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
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

        /** @var User $account */
        $account = $this->route('user');

        return [
            'name' => [$presence, 'string', 'max:255'],
            'email' => [
                $presence,
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($account),
            ],
            'password' => ['sometimes', 'nullable', 'confirmed', Password::min(8)],
            'role' => [$presence, Rule::enum(UserRole::class)],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $user = $this->user();
        $reserved = config('app.admin_username');

        return [
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                Rule::unique('users')->ignoreModel($user),
                ...(! $user->is_admin && $reserved ? [Rule::notIn([$reserved])] : []),
            ],
            'country' => ['required', 'string', 'exists:countries,iso2'],
            'avatar_style' => ['required', 'string'],
        ];
    }
}

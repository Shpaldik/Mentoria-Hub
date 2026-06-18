<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
        ];

        $rules += [
            'grade' => ['required', 'integer', 'between:8,11'],
            'interests' => ['required', 'array', 'min:1'],
            'interests.*' => ['string', 'max:50'],
            'subjects' => ['required', 'array', 'min:1'],
            'subjects.*' => ['string', 'max:80'],
            'goals' => ['required', 'array', 'min:1'],
            'goals.*' => ['string', 'max:80'],
            'other_goal' => ['nullable', 'string', 'max:180'],
        ];

        return $rules;
    }
}

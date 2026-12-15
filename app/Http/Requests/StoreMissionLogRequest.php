<?php

namespace App\Http\Requests;

use App\Support\Story;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMissionLogRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nasa_id' => [
                'required', 'string', 'max:255',
                Rule::unique('mission_logs')->where('user_id', $this->user()->id),
            ],
            'chapter' => ['nullable', 'string', Rule::in(array_column(Story::chapters(), 'slug'))],
            'note' => ['nullable', 'string', 'max:1000'],
            'rating' => ['required', 'integer', 'between:1,5'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nasa_id.unique' => 'This photo is already in your Mission Log.',
            'rating.between' => 'Pick a rating from 1 to 5 stars.',
        ];
    }
}

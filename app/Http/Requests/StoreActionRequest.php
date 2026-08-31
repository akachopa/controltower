<?php

namespace App\Http\Requests;

use App\Enums\ActionType;
use App\Enums\EffortLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(ActionType::class)],
            'due_at' => ['nullable', 'date'],
            'effort_level' => ['nullable', Rule::enum(EffortLevel::class)],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}

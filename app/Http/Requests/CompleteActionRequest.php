<?php

namespace App\Http\Requests;

use App\Enums\DoneNextState;
use App\Enums\WaitingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteActionRequest extends FormRequest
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
            'next_state' => ['required', Rule::enum(DoneNextState::class)],
            'next_action_title' => ['nullable', 'string', 'max:255'],
            'next_action_type' => ['nullable', 'string'],
            'next_action_effort' => ['nullable', 'string'],
            'next_action_due_at' => ['nullable', 'date'],
            'waiting_for_name' => ['nullable', 'string', 'max:255'],
            'waiting_for_type' => ['nullable', Rule::enum(WaitingType::class)],
            'next_followup_at' => ['nullable', 'date'],
            'wip_override' => ['sometimes', 'boolean'],
            'wip_override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}

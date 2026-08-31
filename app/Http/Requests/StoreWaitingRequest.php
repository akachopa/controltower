<?php

namespace App\Http\Requests;

use App\Enums\WaitingType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWaitingRequest extends FormRequest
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
            'project_id' => ['required', 'exists:projects,id'],
            'waiting_for_name' => ['required', 'string', 'max:255'],
            'waiting_for_type' => ['required', Rule::enum(WaitingType::class)],
            'next_followup_at' => ['nullable', 'date'],
            'expected_response_at' => ['nullable', 'date'],
            'stale_after_days' => ['nullable', 'integer', 'min:1', 'max:90'],
        ];
    }
}

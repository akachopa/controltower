<?php

namespace App\Http\Requests;

use App\Enums\IdeaStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreIdeaRequest extends FormRequest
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
            'problem' => ['nullable', 'string'],
            'target_user' => ['nullable', 'string', 'max:255'],
            'evidence' => ['nullable', 'string'],
            'potential_revenue' => ['nullable', 'integer', 'min:0'],
            'paying_customer_exists' => ['sometimes', 'boolean'],
            'requested_by_client' => ['sometimes', 'boolean'],
            'estimated_effort' => ['nullable', 'string', 'max:100'],
            'reuses_existing_work' => ['sometimes', 'boolean'],
            'validated_demand' => ['sometimes', 'boolean'],
            'significant_cost_reduction' => ['sometimes', 'boolean'],
            'status' => ['nullable', Rule::enum(IdeaStatus::class)],
        ];
    }
}

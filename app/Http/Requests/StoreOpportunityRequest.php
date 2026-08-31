<?php

namespace App\Http\Requests;

use App\Enums\OpportunityStage;
use App\Enums\OpportunityType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOpportunityRequest extends FormRequest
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
            'type' => ['required', Rule::enum(OpportunityType::class)],
            'potential_one_off' => ['nullable', 'integer', 'min:0'],
            'potential_mrr' => ['nullable', 'integer', 'min:0'],
            'probability' => ['nullable', 'integer', 'min:0', 'max:100'],
            'stage' => ['required', Rule::enum(OpportunityStage::class)],
            'expected_decision_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

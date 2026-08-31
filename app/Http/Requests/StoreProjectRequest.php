<?php

namespace App\Http\Requests;

use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['required', Rule::enum(ProjectCategory::class)],
            'stage' => ['required', Rule::enum(ProjectStage::class)],
            'priority_lane' => ['required', Rule::enum(PriorityLane::class)],
            'strategic_importance' => ['nullable', 'integer', 'min:0', 'max:100'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'target_date' => ['nullable', 'date'],
            'primary_next_action' => ['nullable', 'string', 'max:255'],
            'wip_override' => ['sometimes', 'boolean'],
            'wip_override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}

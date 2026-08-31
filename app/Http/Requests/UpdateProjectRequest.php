<?php

namespace App\Http\Requests;

use App\Enums\PriorityLane;
use App\Enums\ProjectCategory;
use App\Enums\ProjectStage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProjectRequest extends FormRequest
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
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'category' => ['sometimes', Rule::enum(ProjectCategory::class)],
            'stage' => ['sometimes', Rule::enum(ProjectStage::class)],
            'priority_lane' => ['sometimes', Rule::enum(PriorityLane::class)],
            'strategic_importance' => ['nullable', 'integer', 'min:0', 'max:100'],
            'priority_override' => ['nullable', 'integer', 'min:0', 'max:100'],
            'priority_override_reason' => ['nullable', 'string', 'max:500'],
            'client_id' => ['nullable', 'exists:clients,id'],
            'target_date' => ['nullable', 'date'],
            'is_archived' => ['sometimes', 'boolean'],
            'wip_override' => ['sometimes', 'boolean'],
            'wip_override_reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}

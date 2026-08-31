<?php

namespace App\Http\Requests;

use App\Enums\BillingCycle;
use App\Enums\ContractStatus;
use App\Enums\ContractType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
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
            'client_id' => ['nullable', 'exists:clients,id'],
            'contract_type' => ['required', Rule::enum(ContractType::class)],
            'gross_amount' => ['nullable', 'integer', 'min:0'],
            'tracked_net_amount' => ['nullable', 'integer', 'min:0'],
            'billing_cycle' => ['nullable', Rule::enum(BillingCycle::class)],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date'],
            'next_billing_at' => ['nullable', 'date'],
            'status' => ['nullable', Rule::enum(ContractStatus::class)],
            'notes' => ['nullable', 'string'],
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePricingTierRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('pricing_tier');
        return [
            'tier_name' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('mast_pricing_tiers', 'tier_name')
                    ->whereNull('deleted_at')->ignore($id, 'id'),
            ],
            'status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'tier_name.unique'   => 'This pricing tier already exists.',
            'tier_name.max'      => 'Pricing tier name must not exceed 100 characters.',
            'status.in'     => 'Status must be either 0 or 1.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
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
        $id = $this->route('package');
        return [
            'mast_service_id' => 'required|exists:mast_service,service_id',
            'mast_package_type_id' => 'required|exists:mast_package_types,id',
            'mast_package_group_id' => 'exists:mast_package_groups,id|nullable',
            'mast_color_id' => 'required|exists:mast_colors,id',
            'package_name' => [
                'sometimes',
                'string',
                'max:150',
                Rule::unique('mast_packages', 'package_name')
                    ->where('mast_service_id', $this->input('mast_service_id'))
                    ->where('mast_package_type_id', $this->input('mast_package_type_id'))
                    ->whereNull('deleted_at')
                    ->ignore($id, 'id'),
            ],
            'package_price' => 'required|numeric|min:0|decimal:0,2',
            'price_tier_status'=>'required|in:0,1',
            'package_pricing_tiers' => 'required_if:price_tier_status,1|array',
            'package_pricing_tiers.*.mast_pricing_tier_id' => 'required|exists:mast_pricing_tiers,id',
            'package_pricing_tiers.*.pricing_tier_price' => 'nullable|numeric|min:0',
            'status' => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'mast_service_id.required' => 'Service is required.',
            'mast_service_id.exists' => 'Service is not exists.',
            'mast_package_type_id.required' => 'Package type is required.',
            'mast_package_type_id.exists' => 'Package type is not valid.',
            'mast_package_group_id.required' => 'Package group is required.',
            'mast_package_group_id.exists' => 'Package group is not exists.',
            'package_name.unique'   => 'This package already exists for the selected service and package type.',
            'package_name.max'      => 'Package name must not exceed 150 characters.',
            'mast_color_id.required' => 'Handling color is required.',
            'mast_color_id.exists' => 'Handling color is not valid.',
            'status.in'     => 'Status must be either 0 or 1.',
        ];
    }
}

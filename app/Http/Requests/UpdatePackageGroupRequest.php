<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePackageGroupRequest extends FormRequest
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
        $id = $this->route('package_group');
        return [
            'mast_service_id' => 'sometimes|exists:mast_service,service_id',
            'mast_package_type_id' => 'sometimes|exists:mast_package_types,id',
            'group_name' => [
                'sometimes',
                'string',
                'max:150',
                Rule::unique('mast_package_groups', 'group_name')
                    ->whereNull('deleted_at')
                    ->ignore($id, 'id'),
            ],
            'mast_color_id' => 'sometimes|exists:mast_colors,id',
            'status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'mast_service_id.required' => 'Service is required.',
            'mast_service_id.exists' => 'Service is not exists.',
            'mast_package_type_id.required' => 'Package type is required.',
            'mast_package_type_id.exists' => 'Package type is not valid.',
            'group_name.unique'   => 'This package group already exists.',
            'group_name.max'      => 'Package group name must not exceed 150 characters.',
            'mast_color_id.required' => 'Handling color is required.',
            'mast_color_id.exists' => 'Handling color is not valid.',
            'status.in'     => 'Status must be either 0 or 1.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $modelId = $this->route('vehicle_model');

        return [
            'model_make_id' => 'sometimes|exists:mast_make,make_id',
            'model_name' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('mast_model', 'model_name')
                    ->whereNull('deleted_at')
                    ->ignore($modelId, 'model_id'),
            ],
            'model_status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'model_name.unique' => 'This vehicle model already exists.',
            'model_name.max'    => 'Vehicle model name must not exceed 100 characters.',
            'model_status.in'   => 'Status must be either 0 or 1.',
        ];
    }
}

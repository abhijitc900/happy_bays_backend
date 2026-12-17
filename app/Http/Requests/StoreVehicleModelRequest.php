<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'model_make_id' => 'required|exists:mast_make,make_id',
            'model_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('mast_model', 'model_name')
                    ->whereNull('deleted_at'),
            ],
            'model_status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'model_name.required' => 'Vehicle model name is required.',
            'model_name.unique'   => 'This vehicle model already exists.',
            'model_name.max'      => 'Vehicle model name must not exceed 100 characters.',
            'model_status.in'     => 'Status must be either 0 or 1.',
        ];
    }
}

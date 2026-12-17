<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'make_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('mast_make', 'make_name')
                    ->whereNull('deleted_at'),
            ],

            'make_status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'make_name.required' => 'Vehicle make name is required.',
            'make_name.unique'   => 'This vehicle make already exists.',
            'make_name.max'      => 'Vehicle make name must not exceed 100 characters.',
            'make_status.in'     => 'Status must be either 0 or 1.',
        ];
    }
}

<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $makeId = $this->route('vehicle');

        return [
            'make_name' => [
                'sometimes',
                'string',
                'max:100',
                Rule::unique('mast_make', 'make_name')
                    ->whereNull('deleted_at')
                    ->ignore($makeId, 'make_id'),
            ],
            'make_status' => 'nullable|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'make_name.unique' => 'This vehicle make already exists.',
            'make_name.max'    => 'Vehicle make name must not exceed 100 characters.',
            'make_status.in'   => 'Status must be either 0 or 1.',
        ];
    }
}

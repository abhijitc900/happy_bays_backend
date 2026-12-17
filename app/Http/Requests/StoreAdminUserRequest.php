<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAdminUserRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('full_name')) {
            $parts = explode(' ', trim($this->full_name), 2);
            $this->merge([
                'emp_fname' => $parts[0],
                'emp_lname' => $parts[1] ?? '',
            ]);
        }

        if ($this->filled('service_ids') && is_string($this->service_ids)) {
            $this->merge(['service_ids' => array_map('intval', explode(',', $this->service_ids))]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'emp_fname'    => 'required|alpha:ascii|max:75',
            'emp_lname'    => 'nullable|regex:/^[a-zA-Z\s\-_]+$/|max:75',
            'emp_username' => ['required', 'string', 'max:50', 'regex:/^\S+$/', Rule::unique('mast_admin', 'emp_username')->whereNull('deleted_at')],
            'emp_password' => 'nullable|string|min:6',
            'emp_phoneno'  => 'required|numeric|digits_between:8,13',
            'emp_emailid' => [
                'required',
                'email:rfc,dns',
                'max:250',
                Rule::unique('mast_admin', 'emp_emailid')
                    ->whereNull('deleted_at'),
            ],
            'user_type'    => 'required|exists:mast_admin_roles,short_code',
            'emp_status'   => 'nullable|in:0,1',
            'service_ids'   => 'required_if:user_type,C',
            'service_ids.*' => 'integer|exists:mast_service,service_id',
        ];
    }

    public function messages(): array
    {
        return [
            'emp_fname.required'       => 'First name is required.',
            'emp_fname.alpha'          => 'First name must contain only letters.',
            'emp_fname.max'            => 'First name must not exceed 75 characters.',
            'emp_lname.required'       => 'Last name is required.',
            'emp_lname.regex'          => 'Last name must contain only letters, spaces, dashes, and underscores.',
            'emp_lname.max'            => 'Last name must not exceed 75 characters.',
            'emp_emailid.required'     => 'Email address is required.',
            'emp_emailid.email'        => 'Please provide a valid email address.',
            'emp_emailid.unique'       => 'This email address is already registered.',
            'emp_username.unique'       => 'This username is already taken.',
            'emp_username.regex'        => 'Username must not contain spaces.',
            'emp_username.max'          => 'Username must not exceed 50 characters.',
            'emp_password.min'         => 'Password must be at least 6 characters.',
            'emp_phoneno.required'    => 'Phone number is required.',
            'emp_phoneno.numeric'      => 'Phone number must contain only digits.',
            'emp_phoneno.digits_between'=> 'Phone number must be between 8 and 13 digits.',
            'user_type.required'       => 'User role is required.',
            'user_type.exists'         => 'Selected user role is invalid.',
            'emp_status.in'            => 'Status must be either 0 or 1.',
            'service_ids.required_if'  => 'Service IDs are required for this user role.',
            'service_ids.array'        => 'Service IDs must be an array.',
            'service_ids.*.integer'    => 'Each service ID must be a valid integer.',
            'service_ids.*.exists'     => 'The selected service_id is invalid.',
        ];
    }
}

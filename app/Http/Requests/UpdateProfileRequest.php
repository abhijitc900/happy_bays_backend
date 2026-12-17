<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $userId = auth('sanctum')->id();
        return [
            'emp_username' => ['sometimes', 'string', 'max:50', 'regex:/^\S+$/', Rule::unique('mast_admin', 'emp_username')->ignore($userId, 'emp_id')->whereNull('deleted_at')],
            'emp_fname'    => 'required|alpha:ascii|max:75',
            'emp_lname'    => 'nullable|regex:/^[a-zA-Z\s\-_]+$/|max:75',
            'emp_phoneno'  => 'required|numeric|digits_between:8,13',
            'emp_emailid'  => ['required', 'email:rfc,dns', Rule::unique('mast_admin', 'emp_emailid')->ignore($userId, 'emp_id')->whereNull('deleted_at')],
            'emp_status'   => 'nullable|in:0,1'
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
            'emp_password.min'         => 'Password must be at least 6 characters.',
            'emp_phoneno.required'    => 'Phone number is required.',
            'emp_phoneno.numeric'      => 'Phone number must contain only digits.',
            'emp_phoneno.digits_between'=> 'Phone number must be between 8 and 13 digits.',
            'emp_status.in'            => 'Status must be either 0 or 1.',
        ];
    }
}

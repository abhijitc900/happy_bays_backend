<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules()
    {
        return [
            'login'    => 'required|string',
            'password' => 'required|min:6',
            'cf-turnstile-response' => 'required|string|max:4096',
        ];
    }

    public function messages(): array
    {
        return [
            'cf-turnstile-response.required' => 'Please complete the security check.',
        ];
    }

    public function authorize()
    {
        return true;
    }
}
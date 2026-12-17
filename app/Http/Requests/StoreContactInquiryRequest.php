<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StoreContactInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^\+?(?:[0-9][\s().-]*){6,14}[0-9]$/'],
            'service' => ['nullable', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:5000'],
            'g-recaptcha-response' => ['required', 'string', 'max:4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.required' => 'Please enter your full name.',
            'full_name.max' => 'Your name must not exceed 150 characters.',
            'email.required' => 'Please enter your email address.',
            'email.email' => 'Please enter a valid email address.',
            'email.max' => 'Your email address must not exceed 254 characters.',
            'phone.regex' => 'Please enter a valid phone number.',
            'service.max' => 'The selected service must not exceed 150 characters.',
            'message.required' => 'Please enter a message.',
            'message.min' => 'Your message must be at least 10 characters.',
            'message.max' => 'Your message must not exceed 5000 characters.',
            'g-recaptcha-response.required' => 'Please complete the security check.',
        ];
    }

    public function after(): array
    {
        return [
            function (ValidatorContract $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $secret = config('services.recaptcha.secret_key');
                if (! is_string($secret) || $secret === '') {
                    throw new RuntimeException('The reCAPTCHA secret key is not configured.');
                }

                $response = Http::asForm()
                    ->connectTimeout(3)
                    ->timeout(5)
                    ->post('https://www.google.com/recaptcha/api/siteverify', [
                        'secret' => $secret,
                        'response' => $this->input('g-recaptcha-response'),
                        'remoteip' => $this->ip(),
                    ]);

                if (! $response->successful()) {
                    $response->throw();
                }

                if ($response->json('success') !== true) {
                    $validator->errors()->add(
                        'g-recaptcha-response',
                        'The security check could not be verified. Please try again.'
                    );
                }
            },
        ];
    }
}

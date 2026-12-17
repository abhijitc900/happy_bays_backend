<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

use App\Rules\AppointmentTimeAvailable;
use App\Rules\AppointmentServiceAvailable;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;

class UpdateAppointmentRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->customer_phone) {
            try {
                $phoneUtil = PhoneNumberUtil::getInstance();
                $parsed = $phoneUtil->parse($this->customer_phone, 'CA');
                if ($phoneUtil->isValidNumber($parsed)) {
                    $this->merge([
                        'customer_phone' => $phoneUtil->format($parsed, PhoneNumberFormat::E164)
                    ]);
                }else{
                    if (!str_starts_with($phone, '+')){
                        $this->merge([
                            'customer_phone' => '+1'.$this->customer_phone
                        ]);
                    }
                    
                }
            } catch (\Exception $e) {
                // leave as-is, let validation catch it
            }
        }
    }

    public function rules(): array
    {
        $id = $this->route('appointment');
        return [
            'appt_service_id' => 'required|exists:mast_service,service_id',
            'mast_invoice_brand_id' => 'nullable|exists:mast_invoice_brands,id',
            'customer_id' => 'nullable|exists:trans_invoice_customer_details,customer_id',
            'customer_name' => 'required|max:150',
            'customer_phone' => 'required|regex:/^\+[1-9]\d{7,14}$/|max:15',
            'customer_email' => 'nullable|email:rfc,dns|max:150',
            'appt_car_year' => 'nullable|digits:4|integer|min:1900|max:' . date('Y'),
            'appt_make_id' => 'nullable|exists:mast_make,make_id',
            'appt_model_id' => 'nullable|exists:mast_model,model_id',
            'mast_price_tier_id' => 'nullable|exists:mast_pricing_tiers,id',
            // 'appointment_date' => ['required', 'date',
            //     new AppointmentServiceAvailable(
            //         $this->input('appointment_date'),
            //         $this->input('appt_service_id'),
            //         (int) $this->route('appointment')
            //     )],
            'appointment_date' => ['required', 'date'],
            'appointment_drop_time' => ['required', 'date_format:H:i', 'before:appointment_pickup_time'
                // new AppointmentTimeAvailable(
                //     $this->input('appointment_date'),
                //     $this->input('appt_service_id'),
                //     (int) $this->route('appointment')
                // )
            ],
            'appointment_pickup_time' => 'nullable|date_format:H:i|after:appointment_drop_time',
            'appt_status' => 'required|exists:mast_appointment_statuses,id',
            'comment' => 'nullable|string|max:6500',
            'base_packages' => 'nullable|array',
            'base_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            'addon_packages' => 'nullable|array',
            'addon_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            'custom_packages' => 'nullable|array',
            'custom_packages.*.package_name' => 'nullable|string|max:150',
            'custom_packages.*.package_price' => 'nullable|numeric|min:0|decimal:0,2',
            'is_send_message' => 'nullable|integer',
            'customer_notes' => 'nullable|string|max:6500',
            'highlight_comment' => 'required|integer|in:0,1',
            'show_note' => 'required|integer|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'appt_service_id.required' => 'Service is required.',
            'appt_service_id.exists' => 'Service is not exists.',
            'mast_invoice_brand_id.required' => 'Invoice brand is required.',
            'mast_invoice_brand_id.exists' => 'Invoice brand is not exists.',
            'customer_name.required' => 'Customer name is required.',
            'customer_name.regex' => 'Customer name format is invalid.',
            'customer_name.max' => 'Customer name must not exceed 150 characters.',
            'customer_phone.required' => 'Customer phone is required.',
            'customer_phone.regex' => 'Customer phone format is invalid.',
            'customer_phone.min' => 'Customer phone must be at least 10 digits.',
            'customer_phone.max' => 'Customer phone must not exceed 15 digits.',
            'customer_email.required' => 'Customer email is required.',
            'customer_email.email' => 'Customer email format is invalid.',
            'customer_email.max' => 'Customer email must not exceed 150 characters.',
            'appt_car_year.required' => 'Car year is required.',
            'appt_car_year.digits' => 'Car year must be 4 digits.',
            'appt_car_year.integer' => 'Car year must be an integer.',
            'appt_car_year.min' => 'Car year must be greater than 1900.',
            'appt_car_year.max' => 'Car year must not be greater than current year.',
            'appt_make_id.required' => 'Car make is required.',
            'appt_make_id.exists' => 'Car make is not exists.',
            'appt_model_id.required' => 'Car model is required.',
            'appt_model_id.exists' => 'Car model is not exists.',
            'mast_price_tier_id.required' => 'Price tier is required.',
            'mast_price_tier_id.exists' => 'Price tier is not exists.',
            'appointment_date.required' => 'Appointment date is required.',
            'appointment_date.date' => 'Appointment date format is invalid.',
            'appointment_date.after_or_equal' => 'Appointment date must be today or future date.',
            'appointment_drop_time.required' => 'Drop time is required.',
            'appointment_drop_time.date_format' => 'Drop time format is invalid.',
            'appointment_drop_time.before' => 'Drop time must be before pickup time.',
            'appointment_pickup_time.required' => 'Pickup time is required.',
            'appointment_pickup_time.date_format' => 'Pickup time format is invalid.',
            'appointment_pickup_time.after' => 'Pickup time must be after drop time.'
        ];
    }
}

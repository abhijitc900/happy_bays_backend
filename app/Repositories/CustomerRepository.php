<?php

namespace App\Repositories;

use App\Models\TransCustomer;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;

class CustomerRepository
{
    public function all($perPage, $search = null)
    {
        return TransCustomer::select(
            'customer_id',
            'customer_email',
            'customer_name',
            'customer_phone'
        )
            ->when($search, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('customer_name', 'LIKE', "%{$search}%")
                        ->orWhere('customer_email', 'LIKE', "%{$search}%")
                        ->orWhere('customer_phone', 'LIKE', "%{$search}%");
                });
            })
            ->whereNull('exist_same_address_id')
            ->withCount('invoices as visits_count')
            ->withSum('invoices as total_spent', 'gross_total')
            ->orderBy('customer_id', 'desc')
            ->paginate($perPage);
    }

    public function findById($id)
    {
        $customer = TransCustomer::select('customer_id', 'customer_email', 'customer_name', 'customer_phone', 'customer_notes', 'highlight_comment', 'customer_note_updated_by', 'customer_note_updated_at', 'created_at')
        ->with([
            'appointments' => fn($q) => $q
                ->select('appt_id', 'appt_customer_id', 'appt_service_id', 'appt_make_id', 'appt_model_id', 'mast_invoice_brand_id', 'appt_car_year', 'appointment_date', 'appt_status')
                ->withSum('appointmentPackages as total_cost', 'pck_cost'),
            'appointments.service:service_id,service_name',
            'appointments.make:make_id,make_name',
            'appointments.make_model:model_id,model_name',
            'appointments.status:id,name,color_code',
            'invoices:appt_id,customer_id,service_id,invoice_date,invoice_code,gross_total',
            'invoices.service:service_id,service_name',
            'invoices.appointment:appt_id,mast_invoice_brand_id',
            'invoices.appointment.invoice_brand:id,brand_name',
            'quotes:customer_id,service_id,service_name,make_id,model_id,quote_number,quote_date,total',
            'quotes.make:make_id,make_name',
            'quotes.make_model:model_id,model_name',
            'note_updated_by:emp_id,emp_fname,emp_lname'
        ])->withSum('invoices as total_spent', 'gross_total')->withCount('invoices as visits_count')->findOrFail($id);

        // if(!empty($customer->note_updated_by) && !empty($customer->customer_note_updated_at)){
        //     $customer->customer_note_updated_by = 'Last updated by '.$customer->note_updated_by?->emp_fname.' '.$customer->note_updated_by?->emp_lname.'. '.Carbon::parse($customer->customer_note_updated_at)->format('M d, Y, g:i a');
        // }

        return $customer;
    }

    public function findbyPhone($phone)
    {
        $phoneUtil = PhoneNumberUtil::getInstance();
        $phoneNumber = $phoneUtil->parse($phone,
            'CA' // Default country
        );
        if ($phoneUtil->isValidNumber($phoneNumber)) {
            $phone = $phoneUtil->format(
                $phoneNumber,
                PhoneNumberFormat::E164
            );
        }
        // return TransCustomer::select('customer_id', 'customer_email', 'customer_name', 'customer_phone')->with([
        //     'last_appointment',
        //     'last_appointment.base_packages:appointment_id,package_id,pck_type,pck_name,pck_cost',
        //     'last_appointment.addon_packages:appointment_id,package_id,pck_type,pck_name,pck_cost',
        //     'last_appointment.custom_packages:appointment_id,package_id,pck_type,pck_name,pck_cost',
        // ])->where('customer_phone', $phone)->first();
        return TransCustomer::select('customer_id', 'customer_email', 'customer_name', 'customer_phone', 'customer_notes', 'highlight_comment')->with([
            'last_appointment'
        ])->where('customer_phone', $phone)->whereNull('exist_same_address_id')->orderBy('customer_id','desc')->get();
    }

    public function findAppointment($id)
    {
        return TransCustomer::select('customer_id', 'customer_email', 'customer_name', 'customer_phone', 'customer_notes', 'highlight_comment')->with([
            'last_appointment'
        ])->where('customer_id', $id)->orderBy('customer_id','desc')->get();
    }

    public function create(array $data)
    {
        $data['sort_order'] = TransCustomer::max('sort_order') + 1;

        return TransCustomer::create($data);
    }

    public function update($id, array $data)
    {
        $customer = TransCustomer::findOrFail($id);
        $customer->update($data);

        return $customer;
    }

    public function maxSortOrder()
    {
        return TransCustomer::max('sort_order');
    }

    public function reorder(array $items)
    {
        foreach ($items as $item) {
            TransCustomer::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        return true;
    }

    public function delete($id)
    {
        TransCustomer::findOrFail($id)->delete();

        return true;
    }
}

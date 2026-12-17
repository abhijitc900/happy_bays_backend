<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class TransCustomer extends Model
{
    // protected $appends = ['first_name'];

    protected function firstName(): Attribute
    {
        return Attribute::get(fn() => explode(' ', $this->customer_name, 2)[0]);
    }
    protected $table = 'trans_invoice_customer_details';
    protected $primaryKey = 'customer_id';
    protected $fillable = ['customer_email','customer_name','customer_phone','exist_same_address_id', 'customer_notes', 'highlight_comment', 'customer_note_updated_by', 'customer_note_updated_at'];

    public function appointments()
    {
        return $this->hasMany(TransAppointment::class, 'appt_customer_id', 'customer_id');
    }

    public function last_appointment()
    {
        return $this->hasOne(TransAppointment::class, 'appt_customer_id', 'customer_id')
                    ->latestOfMany('appt_id');
    }

    public function appointmentPackages()
    {
        return $this->hasManyThrough(
            TransAppointmentPackage::class,
            TransAppointment::class,
            'appt_customer_id',
            'appointment_id',
            'customer_id',
            'appt_id'
        );
    }

    public function invoices()
    {
        return $this->hasMany(TransInvoice::class, 'customer_id', 'customer_id');
    }

    public function note_updated_by()
    {
        return $this->belongsTo(AdminUser::class, 'customer_note_updated_by', 'emp_id');
    }
    
    public function quotes()
    {
        return $this->hasMany(TransQuote::class, 'customer_id', 'customer_id');
    }
}

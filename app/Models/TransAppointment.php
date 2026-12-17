<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransAppointment extends Model
{
    use SoftDeletes;
    protected $table = 'trans_appointment';
    protected $primaryKey = 'appt_id';
    protected $fillable = ['appt_customer_id','appt_service_id','mast_invoice_brand_id','appointment_date','appointment_drop_time','appointment_pickup_time','appt_car_year', 'appt_make_id', 'appt_model_id', 'appt_tier_type', 'appt_species_id', 'seating', 'appt_emp_id', 'appointment_code', 'comment', 'last_modified_by_user_id', '	last_modified_date_time', 'appt_status','appt_after_max_no_of_events_reached','approve_status', 'mast_price_tier_id', 'is_send_message', 'source', 'customer_notes', 'highlight_comment', 'show_note', 'work_order_notes'];

    public function appointmentPackages()
    {
        return $this->hasMany(TransAppointmentPackage::class, 'appointment_id', 'appt_id');
    }

    public function websiteRequest()
    {
        return $this->hasOne(TransAppointmentRequest::class, 'appointment_id', 'appt_id');
    }

    public function base_packages()
    {
        return $this->hasMany(TransAppointmentPackage::class, 'appointment_id', 'appt_id')->where('pck_type', 'Base');
    }

    public function addon_packages()
    {
        return $this->hasMany(TransAppointmentPackage::class, 'appointment_id', 'appt_id')->where('pck_type', 'Addon');
    }

    public function custom_packages()
    {
        return $this->hasMany(TransAppointmentPackage::class, 'appointment_id', 'appt_id')->where('pck_type', 'Custom');
    }

    public function upgrade_packages()
    {
        return $this->hasMany(TransAppointmentPackage::class, 'appointment_id', 'appt_id')->where('price_tier_status', 1)->where('pricing_tier_price','>', 0);
    }

    public function customer()
    {
        return $this->belongsTo(TransCustomer::class, 'appt_customer_id', 'customer_id');
    }

    public function service()
    {
        return $this->belongsTo(MastService::class, 'appt_service_id', 'service_id');
    }

    public function employee()
    {
        return $this->belongsTo(AdminUser::class, 'appt_emp_id', 'emp_id');
    }

    public function make()
    {
        return $this->belongsTo(MastVehicle::class, 'appt_make_id', 'make_id');
    }

    public function make_model()
    {
        return $this->belongsTo(MastVehicleModel::class, 'appt_model_id', 'model_id');
    }

    public function price_tier()
    {
        return $this->belongsTo(MastPricingTier::class, 'mast_price_tier_id');

    }

    public function booked_by()
    {
        return $this->belongsTo(AdminUser::class, 'appt_emp_id', 'emp_id');
    }

    public function status()
    {
        return $this->belongsTo(MastAppointmentStatus::class, 'appt_status');
    }

    public function invoice_brand()
    {
        return $this->belongsTo(MastInvoiceBrand::class, 'mast_invoice_brand_id');
    }

    public function invoice_brand_details()
    {
        return $this->belongsTo(MastInvoiceBrandDetails::class, 'mast_invoice_brand_id', 'mast_invoice_brand_id');
    }

    public function invoice()
    {
        return $this->hasOne(TransInvoice::class, 'appt_id', 'appt_id');
    }

    public function reminders()
    {
        return $this->hasMany(TransAppointmentMessage::class, 'appointment_id', 'appt_id')->where('message_type', 'reminder');
    }

    public function last_reminder()
    {
        return $this->hasOne(TransAppointmentMessage::class, 'appointment_id', 'appt_id')->where('message_type', 'reminder')->orderBy('id', 'desc');
    }

    public function last_review()
    {
        return $this->hasOne(TransAppointmentMessage::class, 'appointment_id', 'appt_id')->where('message_type', 'review')->orderBy('id', 'desc');
    }

    public function last_feedback_req()
    {
        return $this->hasOne(TransAppointmentMessage::class, 'appointment_id', 'appt_id')->where('message_type', 'feedback')->orderBy('id', 'desc');
    }

    public function last_feedback()
    {
        return $this->hasOne(TransAppointmentFeedback::class, 'appointment_id', 'appt_id')->orderBy('id', 'desc');
    }

    public function work_order()
    {
        return $this->hasOne(TransWorkOrder::class, 'appointment_id', 'appt_id');
    }
}

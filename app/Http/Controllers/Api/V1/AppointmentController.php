<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Mail\WebsiteAppointmentConfirmation;
use App\Mail\WebsiteAppointmentNotification;
use App\Models\MastPackage;
use App\Repositories\AppointmentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\BookingConfirmation;
use Illuminate\Validation\ValidationException;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

class AppointmentController extends BaseController
{
    protected $apptRepo;

    public function __construct(AppointmentRepository $apptRepo)
    {
        $this->apptRepo = $apptRepo;
    }

    public function index(Request $request)
    {
        $appointments = $this->apptRepo->all($request->input('month'), $request->input('year'));

        return $this->success($appointments);
    }

    public function byDate(Request $request)
    {
        $appointments = $this->apptRepo->getAllByDate($request->input('date'), $request->input('service_id'), $request->input('search'));

        return $this->success($appointments);
    }

    public function dailyBrief(Request $request)
    {
        $validated = $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);
        $date = $validated['date'] ?? now()->toDateString();

        return $this->success($this->apptRepo->getDailyBrief($date));
    }

    public function allRequest(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $appointments = $this->apptRepo->getAllRequest($request->input('per_page', 20));

        return $this->success($appointments);
    }

    public function allWebsiteAppointmentRequests(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }

        $requests = $this->apptRepo->getAllWebsiteAppointmentRequests($request->input('per_page', 20));

        return $this->success($requests);
    }

    public function websiteAppointmentRequestDetails(int $id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }

        return $this->success($this->apptRepo->getWebsiteAppointmentRequestById($id));
    }

    public function deleteWebsiteAppointmentRequest(int $id)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('You are not authorized to access this feature.', 403);
        }

        $this->apptRepo->deleteWebsiteAppointmentRequest($id);

        return $this->success(null, 'Appointment request deleted successfully');
    }

    public function allRequestCount(){
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }

        $appointments = $this->apptRepo->getAllRequestCount();

        return $this->success($appointments);
    }

    public function show($appointment)
    {
        return $this->success($this->apptRepo->findById($appointment));
    }

    public function store(StoreAppointmentRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $appointment = $this->apptRepo->create($request->validated());
        $template = \App\Models\MessageTemplate::first();
        if($appointment && ($request->is_send_message==1 && $template->auto_booking_confirmation)){
            $message='';            
            $message = $template->booking_confirmation_text;
            $message = str_replace('{service}', $appointment->service->service_name??'', $message);
            $message = str_replace('{address}', $appointment->invoice_brand_details->business_address??'', $message);
            $message = str_replace('{brand}', $appointment->invoice_brand->brand_name??'', $message);
            $message = str_replace('{date}', date('d M Y', strtotime($appointment->appointment_date)), $message);
            $message = str_replace('{time}', date('h:i A', strtotime($appointment->appointment_drop_time)), $message);
            if(!empty($appointment->customer->customer_email)){
                $subject = "Appointment Confirmation";
                $this->sendAppointmentEmail($appointment, $message, '', $subject);
            }

            $this->sendAppointmentSms($appointment, $message, $appointment->mast_invoice_brand_id??0);
        }

        $msg='Appointment created successfully';
        $exists = $this->apptRepo->serviceAvailability($request->appointment_date, $request->appt_service_id);
        if(!$exists){
            $msg = 'Appointment created successfully, But no appointment limit has been configured';
        }

        return $this->success($appointment, $msg);
    }

    public function update(UpdateAppointmentRequest $request, $appointment)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $updated = $this->apptRepo->update($appointment, $request->validated());
        $template = \App\Models\MessageTemplate::first();
        if($updated->appt_status==3 && $template->auto_ready_for_pickup){
            $message='';
            $message = $template->ready_for_pickup_text;
            $message = str_replace('{vehicle}', $updated->appt_car_year??''.' '.$updated->make?->make_name??''.' '.$updated->make_model?->model_name??'', $message);
            $message = str_replace('{year}', $updated->year ?? '', $message);
            $message = str_replace('{make}', $updated->make?->make_name ?? '', $message);
            $message = str_replace('{model}', $updated->make_model?->model_name ?? '', $message);
            $message = str_replace('{service}', $updated->service->service_name??'', $message);
            $message = str_replace('{address}', $updated->invoice_brand_details->business_address??'', $message);
            $message = str_replace('{brand}', $updated->invoice_brand->brand_name??'', $message);
            $message = str_replace('{date}', date('d M Y', strtotime($updated->appointment_date)), $message);
            $message = str_replace('{time}', date('h:i A', strtotime($updated->appointment_drop_time)), $message);
            if(!empty($updated->customer->customer_email)){
                $subject = "Appointment Confirmation";
                $logo = (!empty($updated->invoice_brand) && $updated->invoice_brand->brand_logo) ? asset($updated->invoice_brand->brand_logo) : '';
                $this->sendAppointmentEmail($updated, $message, $logo, $subject);
            }

            $this->sendAppointmentSms($updated, $message);
            
        }

        $msg='Appointment updated successfully';
        $exists = $this->apptRepo->serviceAvailability($request->appointment_date, $request->appt_service_id);
        if(!$exists){
            $msg = 'Appointment updated successfully, But no appointment limit has been configured';
        }

        return $this->success($updated, $msg);
    }

    public function changeStatus(Request $request)
    {
        $request->validate([
            'appt_id' => 'required|integer|exists:trans_appointment,appt_id',
            'appt_status' => 'required|integer|exists:mast_appointment_statuses,id'
        ]);

        $appointment = $this->apptRepo->changeStatus($request->all());
        $template = \App\Models\MessageTemplate::first();
        if($appointment->appt_status==3 && $template->auto_ready_for_pickup){
            $message='';
            $message = $template->ready_for_pickup_text;
            $message = str_replace('{vehicle}', $appointment->appt_car_year??''.' '.$appointment->make?->make_name??''.' '.$appointment->make_model?->model_name??'', $message);
            $message = str_replace('{year}', $appointment->appt_car_year ?? '', $message);
            $message = str_replace('{make}', $appointment->make?->make_name ?? '', $message);
            $message = str_replace('{model}', $appointment->make_model?->model_name ?? '', $message);
            $message = str_replace('{service}', $appointment->service->service_name??'', $message);
            $message = str_replace('{address}', $appointment->invoice_brand_details->business_address??'', $message);
            $message = str_replace('{brand}', $appointment->invoice_brand->brand_name??'', $message);
            $message = str_replace('{date}', date('d M Y', strtotime($appointment->appointment_date)), $message);
            $message = str_replace('{time}', date('h:i A', strtotime($appointment->appointment_drop_time)), $message);
            
            if(!empty($appointment->customer->customer_email)){
                $this->sendAppointmentEmail($appointment, $message);
            }

            $this->sendAppointmentSms($appointment, $message);
        }

        return $this->success(null, 'Appointment status changed successfully');
    }

    public function changeReqStatus(Request $request)
    {
        $request->validate([
            'appt_id' => 'required|integer|exists:trans_appointment,appt_id',
            'approve_status' => 'required|in:0,1,2'
        ]);

        $updated = $this->apptRepo->changeReqStatus($request->all());

        return $this->success(null, 'Appointment status changed successfully');
    }

    public function changeShopStatus(Request $request)
    {
        $request->validate([
            'appt_id' => 'required|integer|exists:trans_appointment,appt_id',
            'appt_shop_status' => 'required|integer|in:0,1,2,3,4,5'
        ]);

        $updated = $this->apptRepo->changeShopStatus($request->all());
        $template = \App\Models\MessageTemplate::first();
        if($updated->appt_status==3 && $template->auto_ready_for_pickup){
            $message='';
            $message = $template->ready_for_pickup_text;
            $message = str_replace('{vehicle}', $updated->appt_car_year??''.' '.(!empty($updated->make)?$updated->make->make_name:'').' '.(!empty($updated->make_model)?$updated->make_model->model_name:''), $message);
            $message = str_replace('{year}', $updated->year ?? '', $message);
            $message = str_replace('{make}', (!empty($updated->make)?$updated->make->make_name:''), $message);
            $message = str_replace('{model}', (!empty($updated->make_model)?$updated->make_model->model_name:''), $message);
            $message = str_replace('{service}', $updated->service->service_name??'', $message);
            $message = str_replace('{address}', $updated->invoice_brand_details->business_address??'', $message);
            $message = str_replace('{brand}', $updated->invoice_brand->brand_name??'', $message);
            $message = str_replace('{date}', date('d M Y', strtotime($updated->appointment_date)), $message);
            $message = str_replace('{time}', date('h:i A', strtotime($updated->appointment_drop_time)), $message);
            if(!empty($updated->customer->customer_email)){
                $subject = "Appointment Confirmation";
                $logo = (!empty($updated->invoice_brand) && $updated->invoice_brand->brand_logo) ? asset($updated->invoice_brand->brand_logo) : '';
                $this->sendAppointmentEmail($updated, $message, $logo, $subject);
            }

            $this->sendAppointmentSms($updated, $message);
            
        }

        return $this->success(null, 'Appointment shop status changed successfully');
    }

    public function generateInvoice(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $request->validate([
            'appt_id' => 'required|integer|exists:trans_appointment,appt_id|unique:trans_invoice,appt_id',
            'discount_type' => 'required|in:FIXED,PERCENTAGE',
            'discount_value' => 'nullable|numeric|min:0',
            'gst_percent' => 'required|numeric|min:0',
            'car_color' => 'nullable|string|max:50',
            'car_plate_no' => 'nullable|string|max:50'
        ],[
            'appt_id.unique' => 'Invoice already created for this appointment'
        ]);

        $invoice = $this->apptRepo->storeInvoice($request->all());
        if($invoice){
            $this->apptRepo->storeInvoicePackages($invoice, $request->appt_id);
        }

        return $this->success($invoice, 'Appointment invoice created successfully');
    }

    public function invoiceList(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $data['invoice_code'] = $request->input('invoice_code');
        $data['invoice_date'] = $request->input('invoice_date');
        $data['customer_name'] = $request->input('customer_name');
        $data['customer_phone'] = $request->input('customer_phone');

        $invoices = $this->apptRepo->getInvoiceList($request->input('per_page', 20), $data);

        return $this->success($invoices);
    }

    public function updateInvoice(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $request->validate([
            'invoice_id' => 'required|integer|exists:trans_invoice,invoice_id',
            'discount_type' => 'required|in:FIXED,PERCENTAGE',
            'discount_value' => 'nullable|numeric|min:0',
            'car_color' => 'nullable|string|max:50',
            'car_plate_no' => 'nullable|string|max:50'
        ]);

        $invoice = $this->apptRepo->updateInvoice($request->all());

        return $this->success($invoice, 'Appointment invoice updated successfully');
        
    }

    public function updateInvoicePackages(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $request->validate([
            'invoice_id' => 'required|integer|exists:trans_invoice,invoice_id',
            'base_packages' => 'nullable|array',
            'base_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            'addon_packages' => 'nullable|array',
            'addon_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            'custom_packages' => 'nullable|array',
            'custom_packages.*.package_name' => 'nullable|string|max:150',
            'custom_packages.*.package_price' => 'nullable|numeric|min:0|decimal:0,2',
        ]);

        $invoice = $this->apptRepo->updateInvoicePackages($request->all());

        return $this->success($invoice, 'Appointment invoice updated successfully');
        
    }

    public function updateInvoiceStatus(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $request->validate([
            'invoice_id' => 'required|integer|exists:trans_invoice,invoice_id',
            'is_paid' => 'required|in:0,1'
        ]);

        $invoice = $this->apptRepo->updateInvoiceStatus($request->all());

        return $this->success(null, 'Appointment invoice updated successfully');
    }

    public function updateInvoiceComment(Request $request)
    {
        $request->validate([
            'invoice_id' => 'required|integer|exists:trans_invoice,invoice_id',
            'comment' => 'nullable|string|max:500'
        ]);

        $invoice = $this->apptRepo->updateInvoiceComment($request->all());

        return $this->success(null, 'Appointment invoice updated successfully');
    }

    public function getInvoiceDetails($appointment)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        return $this->success($this->apptRepo->getInvoiceDetails($appointment));
    }

    public function getInvoiceDetailsEdit($invoice)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        return $this->success($this->apptRepo->getInvoiceDetailsEdit($invoice));
    }

    public function getShiftReport(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $request->validate([
            'date' => 'nullable|date',
            'service_id' => 'nullable|exists:mast_service,service_id',
            'month' => 'nullable|integer|min:1|max:12',
            'year' => 'nullable|integer|min:2000|max:'.(date('Y') + 1)
        ]);

        $reports = $this->apptRepo->getShiftReport($request->all());

        return $this->success($reports);
    }

    public function createWorkorder(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $request->validate([
            'appt_id' => 'required|integer|exists:trans_appointment,appt_id'
        ]);

        $workorder = $this->apptRepo->createWorkorder($request->appt_id);
        if($workorder){
            return $this->success($workorder, 'Workorder created successfully');
        }else{
            return $this->error('Work orders cannot be sent for completed appointments.', 422);
        }
        
    }

    public function getTimeSlots(Request $request)
    {
        // $request->validate([
        //     'date' => 'required|date',
        //     'type' => 'required|in:drop,pick'
        // ]);

        $slots = [];
        $start = strtotime('07:00');
        $end = strtotime('19:00');

        while ($start <= $end) {
            $time24 = date('H:i', $start);
            $slots['hours'][] = [
                'label' => date('g A', $start),   // 7 AM
                'value' => $time24,               // 07:00
            ];

            $start = strtotime('+1 hour', $start);
        }

        $min_start = 0;
        $min_end = 55;
        $min_gap = 5;
        for ($i=$min_start; $i <= $min_end; $i += $min_gap) { 
            $slots['minutes'][] = [
                'label' => $i.' min',
                'value' => sprintf('%02d', $i)
            ];
        }

        // $avlslots = $this->apptRepo->checkTimeSlotAvailability($request->all(), $slots);
        return $this->success($slots);
    }

    public function getBookedSlots(Request $request)
    {
        $request->validate([
            'date' => 'required|date',
            'service_id' => 'required|exists:mast_service,service_id',
            'type' => 'required|in:drop,pick',
            'hour' => 'required|integer'
        ]);

        $avlslots = $this->apptRepo->getBookedMinutes($request->all());
        return $this->success($avlslots);
    }

    public function destroy($id)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $this->apptRepo->delete($id);

        return $this->success(null, 'Appointment deleted successfully');
    }

    public function deleteInvoice($inv_id)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('You are not authorized to access this feature.', 403);
        }
        $this->apptRepo->deleteInvoice($inv_id);

        return $this->success(null, 'Appointment invoice deleted successfully');
    }

    public function postReview(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|integer|exists:trans_appointment,appt_id|unique:trans_appointment_reviews,appointment_id',
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:500'
        ]);

        $review = $this->apptRepo->saveReview($request->all());

        return $this->success($review, 'Review saved successfully');
    }

    //Get all booked dates for mark in calendar
    public function getAllDates(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer',
            'is_completed' => 'nullable|in:0,1'
        ]);
        $appointments = $this->apptRepo->getAllApptDates($request->input('month'), $request->input('year'), $request->input('is_completed'));

        return $this->success($appointments);
    }

    public function updateCustomerNotes(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|integer|exists:trans_appointment,appt_id|unique:trans_appointment_reviews,appointment_id',
            'customer_notes' => 'nullable|string|max:5000'
        ]);

        $appointment = $this->apptRepo->updateCustomerNotes($request->all());

        return $this->success(null, 'Customer note updated successfully');
    }

    public function updateWorkOrderNotes(Request $request)
    {
        $request->validate([
            'appointment_id' => 'required|integer|exists:trans_appointment,appt_id|unique:trans_appointment_reviews,appointment_id',
            'work_order_notes' => 'nullable|string|max:5000'
        ]);

        $this->apptRepo->updateWorkorderNotes($request->all());

        return $this->success(null, 'Work order note updated successfully');
    }

    private function sendAppointmentEmail($appointment, string $message, string $logo = '', string $subject = 'Appointment Confirmation'): void
    {
        /*
        try {
            Mail::to($appointment->customer->customer_email)->send(
                new BookingConfirmation(
                    $appointment->customer->customer_name,
                    $appointment->customer->customer_email,
                    $message,
                    $logo,
                    $subject
                )
            );
        } catch (\Throwable $exception) {
            Log::error('Appointment email notification failed.', [
                'appointment_id' => $appointment->appt_id,
                'exception' => $exception->getMessage(),
            ]);
        }
*/
    }

    private function sendAppointmentSms($appointment, string $message, $brandId = null): void
    {
        try {
            if ($this->apptRepo->sendSMS($appointment->customer->customer_phone, $message, $brandId) === false) {
                Log::error('Appointment SMS notification failed.', [
                    'appointment_id' => $appointment->appt_id,
                ]);
            }
        } catch (\Throwable $exception) {
            Log::error('Appointment SMS notification failed.', [
                'appointment_id' => $appointment->appt_id,
                'exception' => $exception->getMessage(),
            ]);
        }
    }

    //Website API
    public function website_appointment_request(Request $request)
    {
        $phone = $request->input('customer_phone');
        if (is_string($phone) && $phone !== '') {
            $phoneUtil = PhoneNumberUtil::getInstance();

            try {
                $phoneNumber = $phoneUtil->parse($phone, 'CA');
            } catch (NumberParseException) {
                throw ValidationException::withMessages([
                    'customer_phone' => ['Customer phone format is invalid.'],
                ]);
            }

            if (! $phoneUtil->isValidNumber($phoneNumber)) {
                throw ValidationException::withMessages([
                    'customer_phone' => ['Customer phone format is invalid.'],
                ]);
            }

            $request->merge([
                'customer_phone' => $phoneUtil->format($phoneNumber, PhoneNumberFormat::E164),
            ]);
        }

        $request->validate([
            'customer_name' => 'required|max:150',
            'customer_phone' => 'required|string|regex:/^\+[1-9]\d{7,14}$/|max:16',
            'customer_email' => 'nullable|email:rfc|max:150',
            'service_id' => 'required|exists:mast_service,service_id',
            'base_packages.*' => 'array',
            'base_packages.*.name' => 'nullable|string|max:150',
            'base_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            // 'addon_packages' => 'nullable|array',
            // 'addon_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            'coating_packages' => 'nullable|array',
            'coating_packages.*.mast_package_id' => 'nullable|exists:mast_packages,id',
            'custom_packages' => 'nullable|array',
            'custom_packages.*.package_name' => 'nullable|string|max:150',
            'custom_packages.*.package_price' => 'nullable|numeric|min:0|decimal:0,2',
            'vehicle_year' => 'nullable|digits:4|integer|min:1900|max:' . date('Y'),
            'vehicle_make' => 'nullable|string|max:150',
            'vehicle_model' => 'nullable|string|max:150',
            'appointment_date' => 'nullable|date',
            'comment' => 'nullable|string|max:6500',
            'request_from' => 'nullable|integer|in:1,2,3',
        ]);

        $appointmentRequest = $this->apptRepo->store_appointment_request($request->all());
        
        if($appointmentRequest){
            $packageIds = collect(['base_packages', 'addon_packages', 'coating_packages'])
                ->flatMap(fn (string $key) => collect($request->input($key, []))->pluck('mast_package_id'))
                ->filter()
                ->unique()
                ->values();

            $packageNames = $packageIds->isEmpty()
                ? []
                : MastPackage::whereIn('id', $packageIds)
                    ->orderBy('package_name')
                    ->pluck('package_name')
                    ->all();

            $packageNamesFromRequest = collect(['base_packages', 'addon_packages', 'coating_packages'])
                ->flatMap(fn (string $key) => collect($request->input($key, []))->pluck('name'))
                ->filter()
                ->all();

            $customPackages = collect($request->input('custom_packages', []))
                ->pluck('package_name')
                ->filter()
                ->all();

            $serviceName = DB::table('mast_service')
                ->where('service_id', $request->input('service_id'))
                ->value('service_name');

            $details = [
                'reference' => 'REQ-' . $appointmentRequest->id,
                'customerName' => $request->input('customer_name'),
                'customerEmail' => $request->input('customer_email'),
                'customerPhone' => $request->input('customer_phone'),
                'serviceName' => $serviceName ?? 'Requested service',
                'appointmentDate' => $request->input('appointment_date'),
                'packages' => array_values(array_unique(array_merge(
                    $packageNames,
                    $packageNamesFromRequest,
                    $customPackages,
                ))),
                'vehicleYear' => $request->input('vehicle_year'),
                'vehicleMake' => $request->input('vehicle_make'),
                'vehicleModel' => $request->input('vehicle_model'),
                'comments' => $request->input('comment'),
            ];

            Mail::to(config('mail.from.address'))
                ->send(new WebsiteAppointmentNotification($details));

            if (filled($details['customerEmail'])) {
                Mail::to($details['customerEmail'])
                    ->send(new WebsiteAppointmentConfirmation($details));
            }

            return $this->success([], 'Appointment request send successfully.');
        }else{
            Log::error('Appointment request failed.', $request->validated());
            return $this->error('Appointment request send failed.', 401);
        }
    }

    public function websiteAppointmentRequestsDeclined(Request $request)
    {
        $request->validate([
            'appt_id' => 'required|integer|exists:trans_appointment_requests,id'
        ]);

        $updated = $this->apptRepo->websiteAppointmentRequestsDeclined($request->all());

        return $this->success(null, 'Appointment request declined successfully');
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Repositories\AppointmentRepository;
use App\Models\MessageTemplate;

class MessagingController extends BaseController
{
    protected $customerRepo;

    public function __construct(AppointmentRepository $apptRepo)
    {
        $this->apptRepo = $apptRepo;
    }

    public function getReminders(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $appointments = $this->apptRepo->getAllReminders($request->input('date'));

        return $this->success($appointments);
    }

    public function getApptReviews(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $appointments = $this->apptRepo->getAllReviewsAppt($request->input('date'), $request->input('is_completed'));

        return $this->success($appointments);
    }

    public function getApptFeedback(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $appointments = $this->apptRepo->getAllFeedbackAppt($request->input('date'), $request->input('is_completed'));

        return $this->success($appointments);
    }

    public function sendReminderDetails(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
            ]
        );
        //This is for populate information while clicking on Send button.
        $details = $this->apptRepo->getReminderPopupDetails($request->appt_id, $request->brand_id);

        return $this->success($details);
    }

    public function reqReviewDetails(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
            ]
        );
        //This is for populate information while clicking on Send button.
        $details = $this->apptRepo->getReviewPopupDetails($request->appt_id, $request->brand_id);

        return $this->success($details);
    }

    public function reqFeedbackDetails(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
            ]
        );
        //This is for populate information while clicking on Send button.
        $details = $this->apptRepo->getFeedbackPopupDetails($request->appt_id, $request->brand_id);

        return $this->success($details);
    }

    public function sendReminder(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
                'channel' => 'required|in:sms,email,both'
            ]
        );

        $send = $this->apptRepo->sendReminder($request->appt_id, $request->brand_id, $request->channel);
        $msg = "Reminder send to ".$send->customer->customer_name;
        return $this->success(null, $msg);
    }

    public function sendReminderAll(Request $request)
    {
        $request->validate(
            [
                'appt_ids'=>'required|array',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
                'channel' => 'required|in:sms,email,both'
            ]
        );

        $appt_ids = $request->appt_ids;
        foreach ($appt_ids as $appt_id) {
            $this->apptRepo->sendReminder($appt_id, $request->brand_id, $request->channel);
        }

        return $this->success(null, 'Reminder send successfully.');
    }

    public function sendReviewRequest(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
                'channel' => 'required|in:sms,email,both'
            ]
        );

        $send = $this->apptRepo->sendReviewRequest($request->appt_id, $request->brand_id, $request->channel);
        $msg = "Review request send to ".$send->customer->customer_name;
        return $this->success(null, $msg);
    }

    public function sendReviewRequestAll(Request $request)
    {
        $request->validate(
            [
                'appt_ids'=>'required|array',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
                'channel' => 'required|in:sms,email,both'
            ]
        );

        $appt_ids = $request->appt_ids;
        foreach ($appt_ids as $appt_id) {
            $this->apptRepo->sendReviewRequest($appt_id, $request->brand_id, $request->channel);
        }

        return $this->success(null, 'Review request send successfully.');
    }

    public function sendFeedbackRequest(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'brand_id' => 'required|exists:mast_invoice_brands,id',
                'message' => 'required|string|max:5000'
            ]
        );

        $send = $this->apptRepo->sendFeedbackRequest($request->appt_id, $request->brand_id, $request->message, 'sms');
        $msg = "Feedback request send to ".$send->customer->customer_name;
        return $this->success(null, $msg);
    }

    public function sendFeedbackRequestAll(Request $request)
    {
        $request->validate(
            [
                'appt_ids'=>'required|array',
                'brand_id' => 'required|exists:mast_invoice_brands,id'
            ]
        );

        $appt_ids = $request->appt_ids;
        foreach ($appt_ids as $appt_id) {
            $this->apptRepo->sendFeedbackRequest($appt_id, $request->brand_id, null, 'sms');
        }

        return $this->success(null, 'Feedback request send successfully.');
    }

    public function viewConversation($appt_id)
    {
        $automated_msg = $this->apptRepo->getFeedbackMsg($appt_id);
        $data['automated_msg'] = $automated_msg;
        $data['feedback_msgs'] = $this->apptRepo->getChatMessages($appt_id);

        return $this->success($data, 'Conversation fetched successfully.');
    }

    public function sendChatMessage(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'message' => 'required|string|max:5000'
            ]
        );
        $this->apptRepo->sendChatMessage($request->appt_id, $request->message);

        return $this->success(null, 'Message send successfully.');
    }

    public function updateConversationStatus(Request $request)
    {
        $request->validate(
            [
                'appt_id'=>'required|exists:trans_appointment,appt_id',
                'status' => 'required|in:1,2'
            ]
        );

        $this->apptRepo->updateChatStatus($request->appt_id, $request->status);
        $msg = '';
        if ($request->status == 1) {
            $msg = 'Conversation opened successfully.';
        } elseif ($request->status == 2) {
            $msg = 'Conversation closed successfully.';
        }
        return $this->success(null, $msg);
    }

    public function getTemplates()
    {
        return $this->success(MessageTemplate::all());
    }

    public function updateTemplate(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $request->validate([
            'auto_booking_confirmation'=>'required|boolean',
            'auto_ready_for_pickup'=>'required|boolean',
            'booking_confirmation_text'=>'required|string|max:5000',
            'ready_for_pickup_text'=>'required|string|max:5000',
            'reminder_text'=>'required|string|max:5000',
            'review_request_text'=>'required|string|max:5000',
            'feedback_request_text'=>'required|string|max:5000',
            'feedback_autoreply_text'=>'required|string|max:5000'
        ]);
        
        $template = MessageTemplate::first();
        if (!$template) {
            $template = new MessageTemplate();
            $template->created_at = date('Y-m-d H:i:s');
        }
        $template->auto_booking_confirmation = $request->input('auto_booking_confirmation');
        $template->auto_ready_for_pickup = $request->input('auto_ready_for_pickup');
        $template->booking_confirmation_text = $request->input('booking_confirmation_text');
        $template->ready_for_pickup_text = $request->input('ready_for_pickup_text');
        $template->reminder_text = $request->input('reminder_text');
        $template->review_request_text = $request->input('review_request_text');
        $template->feedback_request_text = $request->input('feedback_request_text');
        $template->feedback_autoreply_text = $request->input('feedback_autoreply_text');
        $template->updated_at = date('Y-m-d H:i:s');
        $template->save();

        return $this->success($template);
    }
}

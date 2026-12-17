<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Models\TransAppointment;
use App\Models\TransWorkOrder;
use Illuminate\Support\Facades\Log;

class WebhookController extends BaseController
{
    public function jotform(Request $request, $form_brand)
    {
        Log::info('Jotform webhook.', $request->all());
        // Log webhook metadata without dumping the large signature image payload.
        Log::info('Jotform webhook received.', [
            'formID' => $request->input('formID'),
            'submissionID' => $request->input('submissionID'),
        ]);

        $rawSubmission = $request->input('rawRequest');

        $rawRequest = is_string($rawSubmission)
            ? json_decode($rawSubmission, true)
            : $rawSubmission;

        if (!is_array($rawRequest)) {
            Log::warning('Jotform webhook received an invalid submission payload.');

            return response()->json([
                'success' => false,
                'message' => 'Invalid submission payload',
            ], 400);
        }

        // Extract values using the actual field names in your webhook.
        $workOrderId = $this->jotformAnswer(
            $rawRequest,
            'q80_workOrderNumber'
        );

        $submissionID = $request->input('submissionID');

        $customerPhone = $this->jotformAnswer(
            $rawRequest,
            'q6_phoneNumber.full'
        );

        $customerName = $this->jotformAnswer(
            $rawRequest,
            'q3_fullName'
        );

        $customerEmail = $this->jotformAnswer(
            $rawRequest,
            'q7_email'
        );

        if($form_brand=='happy-bays'){
            $customerPhone = $this->jotformAnswer(
                $rawRequest,
                'q6_phoneNumber.full'
            );

            $customerName = $this->jotformAnswer(
                $rawRequest,
                'q3_fullName'
            );

            $customerEmail = $this->jotformAnswer(
                $rawRequest,
                'q7_email'
            );
            $additionalNotes = $this->jotformAnswer($rawRequest, 'q17_additionalNotes');
        }
        else if($form_brand=='cwt'){
            $customerPhone = $this->jotformAnswer(
                $rawRequest,
                'q47_phoneNumber.full'
            );

            $customerName = $this->jotformAnswer(
                $rawRequest,
                'q5_fullName'
            );

            $customerEmail = $this->jotformAnswer(
                $rawRequest,
                'q7_email'
            );

            $additionalNotes = $this->jotformAnswer($rawRequest, 'q36_additionalNotes');
        }
        else if($form_brand=='ccd'){
            $customerPhone = $this->jotformAnswer(
                $rawRequest,
                'q7_phoneNumber.full'
            );

            $customerName = $this->jotformAnswer(
                $rawRequest,
                'q6_fullName'
            );

            $customerEmail = $this->jotformAnswer(
                $rawRequest,
                'q8_email'
            );

            $additionalNotes = $this->jotformAnswer($rawRequest, 'q23_additionalNotes');
        }

        Log::info('Jotform extracted customer details.', [
            'submissionID' => $submissionID,
            'work_order_id' => $workOrderId,
            'phone_received' => !empty($customerPhone),
            'name_received' => !empty($customerName),
            'email_received' => !empty($customerEmail),
        ]);

        // Keep digits only: (403) 618-7500 => 4036187500
        $customerPhone = $customerPhone !== null
            ? preg_replace('/\D+/', '', $customerPhone)
            : null;

        Log::info('Jotform normalized phone number.', [
            'customer_phone' => $customerPhone,
        ]);

        // Do not query the database using a missing phone number.
        if (empty($customerPhone)) {
            Log::warning('Jotform webhook phone number is missing.', [
                'submissionID' => $submissionID,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Customer phone number is missing',
            ], 422);
        }

        // Retain your existing lookup strategy for now.
        $workOrder = TransWorkOrder::where(
            'customer_phone',
            trim($customerPhone)
        )
            ->where('status', 0)
            ->latest()
            ->first();

        if (!$workOrder) {
            Log::warning('Jotform webhook work order was not found.', [
                'work_order_id' => $workOrderId,
                'submissionID' => $submissionID,
                'phone_received' => true,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Webhook received, but no matching work order was found',
            ]);
        }

        $appointment = TransAppointment::with('customer')
            ->find($workOrder->appointment_id);

        if ($appointment && $appointment->customer) {
            $customer = $appointment->customer;

            if (is_string($customerName) && trim($customerName) !== '') {
                $customer->customer_name = trim($customerName);
            }

            if (
                is_string($customerEmail) &&
                filter_var(trim($customerEmail), FILTER_VALIDATE_EMAIL)
            ) {
                $customer->customer_email = trim($customerEmail);
            }

            $customer->save();
            $appointment->work_order_notes = $additionalNotes;
            $appointment->save();

            $workOrder->customer_name = $customer->customer_name;
            $workOrder->customer_email = $customer->customer_email;
            $workOrder->customer_phone = $customer->customer_phone;
        }

        $workOrder->status = 1;
        $workOrder->signed_at = now();
        $workOrder->webhook_response = json_encode($rawRequest);
        $workOrder->submissionID = $submissionID;
        $workOrder->save();

        Log::info('Jotform work order updated successfully.', [
            'work_order_id' => $workOrder->work_order_id ?? null,
            'submissionID' => $submissionID,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Work order updated successfully',
        ]);
    }

    private function jotformAnswer(array $submission, string $field): ?string
    {
        // Support nested fields such as q6_phoneNumber.full.
        $answer = $submission;

        foreach (explode('.', $field) as $key) {
            if (!is_array($answer) || !array_key_exists($key, $answer)) {
                return null;
            }

            $answer = $answer[$key];
        }

        if (is_array($answer)) {
            $answer = $answer['answer'] ?? $answer['text'] ?? null;
        }

        return is_scalar($answer) ? trim((string) $answer) : null;
    }

    public function incomingSms(Request $request)
    {
        $from = $request->input('From');
        $to = $request->input('To');
        $body = $request->input('Body');
        $messageSid = $request->input('MessageSid');

        \Log::info('Twilio Incoming SMS', [
            'from' => $from,
            'to' => $to,
            'body' => $body,
            'message_sid' => $messageSid,
        ]);

        $last_feedback_req = \App\Models\TransAppointmentMessage::where('customer_phone', $from)->latest()->first();

        if(!empty($last_feedback_req)){
            \App\Models\TransAppointmentFeedback::create([
                'appointment_id'=>$last_feedback_req->appointment_id,
                'brand_id'=>$last_feedback_req->brand_id??0,
                'sent_by'=>$last_feedback_req->customer_id,
                'sent_to'=>$last_feedback_req->sent_by??0,
                'message'=>$body,
                'twilio_message_sid'=>$messageSid,
                'direction'=>'inbound',
                'is_sent'=>0
            ]);

            //Send feedback reply
            $template = \App\Models\MessageTemplate::first();
            $message = $template->feedback_autoreply_text;
            //Thank you for your feedback, {name}! We appreciate you taking the time to share your thoughts. We look forward to seeing you again!
            $message = str_replace('{name}', $last_feedback_req->customer_name??'User', $message);
            $msg = $this->sendSMS($last_feedback_req->customer_phone, $message, $last_feedback_req->brand_id);
            if(!empty($msg->sid))
            {
                $message_sid=$msg->sid;
            }
            \App\Models\TransAppointmentFeedback::create([
                'appointment_id'=>$last_feedback_req->appointment_id,
                'brand_id'=>$last_feedback_req->brand_id??0,
                'sent_by'=>$last_feedback_req->sent_by,
                'sent_to'=>$last_feedback_req->customer_id??0,
                'message'=>$message,
                'twilio_message_sid'=>$message_sid,
                'direction'=>'outbound',
                'is_sent'=>1
            ]);
        }

        return response(
            '<?xml version="1.0" encoding="UTF-8"?>
            <Response></Response>',
            200
        )->header('Content-Type', 'text/xml');
    }
}

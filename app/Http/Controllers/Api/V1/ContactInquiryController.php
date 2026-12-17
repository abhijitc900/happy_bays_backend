<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactInquiryRequest;
use App\Mail\ContactInquiryReceived;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;

class ContactInquiryController extends Controller
{
    public function inquiry(StoreContactInquiryRequest $request): JsonResponse
    {
        $inquiry = $request->safe()->only([
            'full_name',
            'email',
            'phone',
            'service',
            'message',
        ]);
        Mail::to(config('mail.from.address'))->send(new ContactInquiryReceived(
            full_name: $inquiry['full_name'],
            email: $inquiry['email'],
            phone: $inquiry['phone'] ?? null,
            service: $inquiry['service'] ?? null,
            inquiryMessage: $inquiry['message'],
        ));

        return response()->json([
            'success' => true,
            'message' => 'Your message has been sent successfully.',
        ], 201);
    }
}

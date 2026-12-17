@extends('emails.layout')

@section('content')
    <p style="display:inline-block; margin:0 0 16px; padding:6px 11px; border-radius:20px; background-color:#e7f5f0; color:#24734f; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
        Request received
    </p>
    <h1 style="margin:0 0 10px; color:#15345b; font-size:28px; line-height:1.25;">Thanks, {{ $details['customerName'] }}!</h1>
    <p style="margin:0 0 22px; color:#64748b; font-size:16px;">We've received your appointment request. Our team will contact you to confirm the details and availability.</p>

    <!-- <p style="margin:0 0 20px; padding:12px 15px; border-radius:9px; background-color:#f8fafc; color:#475569; font-size:13px;">
        Your request reference: <strong style="color:#15345b;">{{ $details['reference'] }}</strong>
    </p> -->

    <h2 style="margin:0 0 10px; color:#15345b; font-size:16px;">Your request</h2>
    @include('emails.partials.appointment-details')

    <p style="margin:24px 0 0; color:#64748b; font-size:13px;">This email confirms that we received your request; your appointment is not confirmed until our team contacts you.</p>
    <p style="margin:14px 0 0; color:#334155;">We look forward to helping you get back to a clean, comfortable ride.</p>
@endsection

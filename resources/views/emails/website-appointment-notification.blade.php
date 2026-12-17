@extends('emails.layout')

@section('content')
    <p style="display:inline-block; margin:0 0 16px; padding:6px 11px; border-radius:20px; background-color:#fff4df; color:#a66400; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
        New booking request
    </p>
    <h1 style="margin:0 0 8px; color:#15345b; font-size:27px; line-height:1.25;">A customer would like to book</h1>
    <p style="margin:0 0 20px; color:#64748b;">Review the request and contact the customer to confirm availability.</p>

    <!-- <p style="margin:0 0 20px; padding:12px 15px; border-radius:9px; background-color:#f8fafc; color:#475569; font-size:13px;">
        Request reference: <strong style="color:#15345b;">{{ $details['reference'] }}</strong>
    </p> -->

    <h2 style="margin:0 0 10px; color:#15345b; font-size:16px;">Customer</h2>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-bottom:24px; border:1px solid #e5eaf0; border-radius:12px; overflow:hidden;">
        <tr>
            <td style="width:36%; padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Name</td>
            <td style="padding:12px 15px; color:#172033; font-weight:600;">{{ $details['customerName'] }}</td>
        </tr>
        <tr>
            <td style="padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Email</td>
            <td style="padding:12px 15px; color:#172033;">
                @if($details['customerEmail'])
                    <a href="mailto:{{ $details['customerEmail'] }}" style="color:#176b87; text-decoration:none;">{{ $details['customerEmail'] }}</a>
                @else
                    Not provided
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:12px 15px; background-color:#f8fafc; color:#64748b; font-size:13px;">Phone</td>
            <td style="padding:12px 15px; color:#172033;">{{ $details['customerPhone'] }}</td>
        </tr>
    </table>

    <h2 style="margin:0 0 10px; color:#15345b; font-size:16px;">Request details</h2>
    @include('emails.partials.appointment-details')

    @if($details['customerEmail'])
        <p style="margin:24px 0 0;">
            <a href="mailto:{{ $details['customerEmail'] }}" style="display:inline-block; padding:12px 20px; border-radius:8px; background-color:#176b87; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none;">Reply to customer</a>
        </p>
    @endif
@endsection

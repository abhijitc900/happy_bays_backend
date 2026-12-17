@extends('emails.layout')

@section('content')
    <p style="display:inline-block; margin:0 0 16px; padding:6px 11px; border-radius:20px; background-color:#e7f5f8; color:#176b87; font-size:11px; font-weight:700; letter-spacing:1px; text-transform:uppercase;">
        Contact Us
    </p>
    <h1 style="margin:0 0 8px; color:#15345b; font-size:27px; line-height:1.25;">New Website Inquiry</h1>
    <p style="margin:0 0 26px; color:#64748b;">Here are the details submitted through your website.</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #e5eaf0; border-radius:12px; overflow:hidden;">
        <tr>
            <td style="padding:13px 16px; background-color:#f8fafc; color:#64748b; font-size:13px; width:34%;">Full name</td>
            <td style="padding:13px 16px; color:#172033; font-weight:600;">{{ $full_name }}</td>
        </tr>
        <tr>
            <td style="padding:13px 16px; background-color:#f8fafc; color:#64748b; font-size:13px;">Email address</td>
            <td style="padding:13px 16px;"><a href="mailto:{{ $email }}" style="color:#176b87; text-decoration:none;">{{ $email }}</a></td>
        </tr>
        <tr>
            <td style="padding:13px 16px; background-color:#f8fafc; color:#64748b; font-size:13px;">Phone number</td>
            <td style="padding:13px 16px; color:#172033;">{{ $phone ?: 'Not provided' }}</td>
        </tr>
        <tr>
            <td style="padding:13px 16px; background-color:#f8fafc; color:#64748b; font-size:13px;">Interested in</td>
            <td style="padding:13px 16px; color:#172033;">{{ $service ?: 'No service selected' }}</td>
        </tr>
    </table>

    <h2 style="margin:26px 0 10px; color:#15345b; font-size:17px;">Their message</h2>
    <div style="padding:18px 20px; border-left:3px solid #2c8a9e; border-radius:0 10px 10px 0; background-color:#f3f8fa; color:#334155; white-space:pre-wrap;">{{ $inquiryMessage }}</div>

    <p style="margin:25px 0 0;">
        <a href="mailto:{{ $email }}" style="display:inline-block; padding:12px 20px; border-radius:8px; background-color:#176b87; color:#ffffff; font-size:14px; font-weight:700; text-decoration:none;">Reply to {{ $full_name }}</a>
    </p>
@endsection

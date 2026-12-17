<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $brandName ?? config('app.name') }}</title>
</head>

<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:Arial, Helvetica, sans-serif; color:#172033;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#f1f5f9; padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:640px; background-color:#ffffff; border-radius:16px; overflow:hidden; box-shadow:0 8px 30px rgba(15, 23, 42, .08);">
                    <tr>
                        <td style="padding:28px 36px; background-color:#15345b; background-image:linear-gradient(120deg, #15345b, #1d5b78);">
                            @if(!empty($logo))
                                <img src="{{ $logo }}" alt="{{ $brandName ?? config('app.name') }}" style="display:block; max-width:180px; max-height:64px;">
                            @else
                                <p style="margin:0; color:#ffffff; font-size:22px; font-weight:700; letter-spacing:.2px;">{{ $brandName ?? config('app.name') }}</p>
                            @endif
                            <p style="margin:7px 0 0; color:#c7d9e8; font-size:12px; letter-spacing:1.5px; text-transform:uppercase;">{{ $brandSubtitle ?? 'Bookings & vehicle care' }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px; color:#334155; font-size:15px; line-height:1.65;">
                            @yield('content')
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:22px 36px; background-color:#f8fafc; border-top:1px solid #e8edf3; text-align:center;">
                            <p style="margin:0; color:#64748b; font-size:12px;">
                                &copy; {{ date('Y') }} {{ $brandName ?? config('app.name') }}. Thank you for choosing us.
                            </p>
                            @php($footerEmail = $supportEmail ?? config('mail.from.address'))
                            @if($footerEmail)
                                <p style="margin:7px 0 0; color:#64748b; font-size:12px;">
                                    Questions? <a href="mailto:{{ $footerEmail }}" style="color:#176b87; text-decoration:none;">{{ $footerEmail }}</a>
                                </p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
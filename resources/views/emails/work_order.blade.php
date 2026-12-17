@extends('emails.layout')

@section('content')

<h2 style="margin-top: 0; color: #111827;">
    Work Order Review and Signature Required
</h2>

<p>
    Hello {{ $customerName }},
</p>

<p>
    Your work order has been prepared and is ready for your review.
</p>

<p>
    Please review the work order details carefully and provide your electronic signature to confirm your approval.
</p>

<!-- Work Order Details -->
<table width="100%" cellpadding="12" cellspacing="0" border="0"
    style="background-color: #f9fafb; border-radius: 6px; margin: 20px 0;">

    <tr>
        <td style="color: #6b7280;">
            Work Order Number
        </td>

        <td align="right" style="font-weight: bold; color: #111827;">
            {{ $workOrderNumber }}
        </td>
    </tr>

    @if(!empty($workOrderDate))
    <tr>
        <td style="color: #6b7280;">
            Date
        </td>

        <td align="right" style="font-weight: bold; color: #111827;">
            {{ $workOrderDate }}
        </td>
    </tr>
    @endif

</table>

<!-- Button -->
<table width="100%" cellpadding="0" cellspacing="0" border="0">
    <tr>
        <td align="center" style="padding: 20px 0;">

            <a href="{{ $workOrderLink }}"
               style="
                    display: inline-block;
                    background-color: #cf123f;
                    color: #ffffff;
                    text-decoration: none;
                    padding: 10px 20px;
                    border-radius: 6px;
                    font-size: 16px;
                    font-weight: bold;
               ">
                Review & Sign Work Order
            </a>

        </td>
    </tr>
</table>

<p style="font-size: 13px; color: #6b7280;">
    If the button above does not work, you can copy and paste the following link into your browser:
</p>

<p style="font-size: 13px; word-break: break-all;">
    <a href="{{ $workOrderLink }}"
       style="color: #2563eb;">
        {{ $workOrderLink }}
    </a>
</p>

<p>
    If you have any questions or concerns regarding this work order, please contact us before signing.
</p>

<p>
    Thank you,<br>
    <strong>{{ config('app.name') }}</strong>
</p>
```

@endsection

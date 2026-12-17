<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <link rel="icon" type="image/svg+xml" href="https://developer-beta.com/happy_bays/favicon.svg">
    <title>Signed Work Order</title>
    <style>
        body { margin: 0; padding: 24px; background: #f3f4f6; color: #1f2937; font-family: Arial, sans-serif; }
        main { max-width: 760px; margin: 0 auto; padding: 28px; background: #fff; border-radius: 8px; }
        h1 { margin-top: 0; }
        h2 { margin-top: 28px; font-size: 1.15rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: top; }
        th { width: 34%; }
        .signature { display: block; max-width: 100%; height: 130px; object-fit: contain; object-position: left center; border: 1px solid #9ca3af; }
        .status { padding: 12px; background: #ecfdf5; color: #065f46; border-radius: 6px; }
        @media print {
            body { padding: 0; background: #fff; }
            main { max-width: none; padding: 0; }
        }
    </style>
</head>
<body>
<main>
    <h1>Thank you</h1>
    <p class="status">Your signed work order has been submitted successfully. This is your copy.</p>

    <h2>Work Order Details</h2>
    <table>
        <tbody>
        @foreach ([
            'Work Order ID' => 'workOrderNumber',
            'Full Name' => 'fullName',
            'Phone Number' => 'phoneNumber',
            'Email' => 'email',
            'Year' => 'year',
            'Make' => 'make',
            'Model' => 'model',
            'License Plate' => 'licensePlate',
            'Color' => 'color',
        ] as $label => $key)
            @if (!empty($signedCopy[$key]))
                <tr><th>{{ $label }}</th><td>{{ $signedCopy[$key] }}</td></tr>
            @endif
        @endforeach
        @if ($workOrder->signed_at)
            <tr><th>Signed At</th><td>{{ $workOrder->signed_at }}</td></tr>
        @endif
        </tbody>
    </table>

    @if (!empty($signedCopy['completeDetailing']) || !empty($signedCopy['interiorExteriorPackages']) || !empty($signedCopy['exteriorAddons']) || !empty($signedCopy['interiorAddons']))
        <h2>Selected Services</h2>
        <table>
            <tbody>
            @if (!empty($signedCopy['completeDetailing']))
                <tr><th>Complete Detailing Package</th><td>{{ $signedCopy['completeDetailing'] }}</td></tr>
            @endif
            @if (!empty($signedCopy['interiorExteriorPackages']))
                <tr><th>Interior &amp; Exterior Package</th><td>{{ $signedCopy['interiorExteriorPackages'] }}</td></tr>
            @endif
            @if (!empty($signedCopy['exteriorAddons']))
                <tr>
                    <th>Exterior Add-ons</th>
                    <td>{{ implode(', ', $signedCopy['exteriorAddons']) }}@if (!empty($signedCopy['exteriorOther'])): {{ $signedCopy['exteriorOther'] }}@endif</td>
                </tr>
            @endif
            @if (!empty($signedCopy['interiorAddons']))
                <tr>
                    <th>Interior Add-ons</th>
                    <td>{{ implode(', ', $signedCopy['interiorAddons']) }}@if (!empty($signedCopy['interiorOther'])): {{ $signedCopy['interiorOther'] }}@endif</td>
                </tr>
            @endif
            </tbody>
        </table>
    @endif

    @if (array_key_exists('additionalNotes', $signedCopy) && $signedCopy['additionalNotes'] !== '')
        <h2>Additional Notes</h2>
        <p>{!! nl2br(e($signedCopy['additionalNotes'])) !!}</p>
    @endif

    @if (!empty($signedCopy['termsAccepted']))
        <h2>Terms of Service</h2>
        <div class="terms">
            <p>By signing this form, I confirm that the information provided is accurate and authorize Robina Corporation, operating as Calgary Car Detailing, Happy Bays Car Wash &amp; Detail Centre, and Calgary Window Tinting, to perform the requested services.</p>
            <p>I understand that detailing, shampooing, steam cleaning, upholstery cleaning, engine bay cleaning, and similar services involve water, moisture, chemicals, and cleaning equipment. While every reasonable precaution will be taken, I accept the inherent risk that moisture may affect pre-existing faults, aftermarket accessories, or components that are not fully sealed by the manufacturer.</p>
            <p>I confirm that I have disclosed any known vehicle damage, leaks, warning lights, electrical issues, aftermarket modifications, or other conditions that may affect the service.</p>
            <p>Vehicle services are performed on a best-efforts basis. Results may vary depending on the vehicle's condition, age, previous repairs, contamination, or prior film applications.</p>
            <p>For window tinting, I acknowledge that Alberta law prohibits aftermarket film on the windshield and front driver and passenger windows. I am responsible for ensuring my requested installation complies with applicable laws.</p>
            <p>Manufacturer warranties, where applicable, are provided by the product manufacturer and are subject to their terms and approval.</p>
            <p>Please remove valuables before leaving your vehicle. While reasonable care is taken, Robina Corporation is not responsible for personal belongings left inside the vehicle.</p>
            <p>If additional work or time is required beyond the original scope, we will make reasonable efforts to obtain your approval before proceeding.</p>
            <p>Payment is due upon completion of the services unless otherwise agreed in writing.</p>
            <p>By signing below, I acknowledge that I have read and agree to these Terms of Service and authorize the requested work to be performed.</p>
        </div>
        <p><strong>Accepted when signed.</strong></p>
    @endif

    @if (!empty($signedCopy['signature']))
        <h2>Signature</h2>
        <img class="signature" src="{{ $signedCopy['signature'] }}" alt="Customer signature">
    @endif
</main>
</body>
</html>

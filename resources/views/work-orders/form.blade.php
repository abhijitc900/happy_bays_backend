<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <link rel="icon" type="image/svg+xml" href="https://developer-beta.com/happy_bays/favicon.svg">
    <title>Work Order Review and Signature</title>
    <style>
        body { margin: 0; background: #f3f4f6; color: #1f2937; font-family: Arial, sans-serif; }
        main { max-width: 1000px; margin: 24px auto; padding: 24px; background: #fff; border-radius: 8px; }
        h1 { margin-top: 0; font-size: 1.5rem; }
        .packages { padding: 14px 18px; background: #f9fafb; border-radius: 6px; }
        iframe { display: block; width: 100%; min-height: 1200px; border: 0; }
        @media (max-width: 600px) {
            main { margin: 0; padding: 16px 8px; border-radius: 0; }
            iframe { min-height: 1500px; }
        }
    </style>
</head>
<body>
<main>
    <h1>Work Order Review and Signature</h1>

    <section class="packages" aria-labelledby="packages-heading">
        <h2 id="packages-heading">Appointment Packages</h2>
        @if (count($packages))
            <ul>
                @foreach ($packages as $package)
                    <li>{{ $package['name'] }} ({{ $package['type'] }})</li>
                @endforeach
            </ul>
        @else
            <p>No packages are currently selected for this appointment.</p>
        @endif
    </section>

    <iframe
        id="JotFormIFrame-{{ config('services.jotform.form_id') }}"
        title="Work Order Review and Signature"
        src="{{ $jotformUrl }}"
        allow="geolocation; camera; microphone; clipboard-write"
        referrerpolicy="no-referrer"
        loading="eager">
        Loading work order form...
    </iframe>
</main>
</body>
</html>

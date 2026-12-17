<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <link rel="icon" type="image/svg+xml" href="https://developer-beta.com/happy_bays/favicon.svg">
    <title>Work Order Review and Signature</title>
    <style>
        :root { color-scheme: light; font-family: Arial, sans-serif; color: #1f2937; }
        body { margin: 0; background: #f3f4f6; }
        main { max-width: 760px; margin: 32px auto; padding: 28px; background: #fff; border-radius: 8px; }
        h1 { margin-top: 0; font-size: 1.6rem; }
        h2 { margin-top: 28px; font-size: 1.15rem; }
        p { line-height: 1.55; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; }
        input[type="text"], input[type="email"], input[type="tel"], textarea, select {
            box-sizing: border-box; width: 100%; padding: 10px; border: 1px solid #9ca3af; border-radius: 4px;
        }
        input[readonly] { background: #f3f4f6; }
        .choice { margin: 10px 0; }
        .choice label { display: inline; font-weight: 400; }
        .terms { padding: 16px; background: #f9fafb; border-radius: 6px; }
        #signature-pad { width: 100%; height: 180px; border: 1px solid #6b7280; border-radius: 4px; touch-action: none; }
        .error { color: #b91c1c; }
        button { padding: 11px 18px; border: 0; border-radius: 5px; cursor: pointer; }
        .submit { margin-top: 20px; background: #cf123f; color: #fff; font-weight: 700; }
        @media (max-width: 600px) {
            main { margin: 0; padding: 20px 16px; border-radius: 0; }
            .grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<main>
    <h1>Work Order Review and Signature</h1>
    <p>Please review your vehicle and work order details, then sign to confirm your approval.</p>

    @if ($errors->any())
        <div class="error" role="alert">
            <p>{{ $errors->first('submission') ?: 'Please review the highlighted fields and try again.' }}</p>
        </div>
    @endif
    @php
        $selectedExteriorAddons = old('exteriorAddons', []);
        $selectedInteriorAddons = old('interiorAddons', []);
        $selectedExteriorAddons = is_array($selectedExteriorAddons) ? $selectedExteriorAddons : [];
        $selectedInteriorAddons = is_array($selectedInteriorAddons) ? $selectedInteriorAddons : [];
    @endphp

    <form method="post" action="{{ route('work-order.submit', ['token' => request()->route('token')]) }}" id="work-order-form">
        @csrf
        <h2>Work Order Details</h2>
        <div class="grid">
            <div>
                <label for="work-order-number">Work Order ID</label>
                <input id="work-order-number" type="text" value="{{ $formData['workOrderNumber'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="full-name">Full Name</label>
                <input id="full-name" type="text" value="{{ $formData['fullName'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="phone-number">Phone Number</label>
                <input id="phone-number" type="tel" value="{{ $formData['phoneNumber'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" type="email" value="{{ $formData['email'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="year">Year</label>
                <input id="year" type="text" value="{{ $formData['year'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="make">Make</label>
                <input id="make" type="text" value="{{ $formData['make'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="model">Model</label>
                <input id="model" type="text" value="{{ $formData['model'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="license-plate">License Plate</label>
                <input id="license-plate" type="text" value="{{ $formData['licensePlate'] ?? '' }}" readonly>
            </div>
            <div>
                <label for="color">Color</label>
                <input id="color" type="text" value="{{ $formData['color'] ?? '' }}" readonly>
            </div>
        </div>

        <h2>Services</h2>
        <div class="choice">
            <label for="complete-detailing">Complete Detailing Packages</label>
            <select id="complete-detailing" name="completeDetailing">
                <option value="">Please select one (Optional)</option>
                @foreach (['Economy Detail', 'Executive Detail', 'Presidential Restore'] as $package)
                    <option value="{{ $package }}" @selected(old('completeDetailing', $formData['completeDetailing'] ?? '') === $package)>{{ $package }}</option>
                @endforeach
            </select>
        </div>

        <div class="choice">
            <label for="interior-exterior-packages">Interior &amp; Exterior Packages</label>
            <select id="interior-exterior-packages" name="interiorExteriorPackages">
                <option value="">Please Select (If applicable)</option>
                @foreach (['Interior Lite', 'Interior Plus', 'Interior Comprehensive', 'Exterior Lite', 'Exterior Plus', 'Exterior Comprehensive'] as $package)
                    <option value="{{ $package }}" @selected(old('interiorExteriorPackages') === $package)>{{ $package }}</option>
                @endforeach
            </select>
        </div>

        <fieldset>
            <legend>Exterior Add-ons</legend>
            @foreach (['Buffing Polishing & Hand Wax COMBO', 'Paint Correction', 'Ceramic Coating', 'Head Lights Restoration', 'Engine Shampoo'] as $addon)
                <div class="choice">
                    <input id="exterior-{{ $loop->index }}" type="checkbox" name="exteriorAddons[]" value="{{ $addon }}" @checked(in_array($addon, $selectedExteriorAddons, true))>
                    <label for="exterior-{{ $loop->index }}">{{ $addon }}</label>
                </div>
            @endforeach
            <div class="choice">
                <input id="exterior-other-choice" type="checkbox" name="exteriorAddons[]" value="Other" @checked(in_array('Other', $selectedExteriorAddons, true))>
                <label for="exterior-other-choice">Other</label>
                <input type="text" name="exteriorOther" value="{{ old('exteriorOther') }}" aria-label="Other exterior add-on">
            </div>
        </fieldset>

        <fieldset>
            <legend>Interior Add-ons</legend>
            @foreach (['Shampooing & Steam Cleaning', 'Headliner Shampoo', 'Fabric Guard'] as $addon)
                <div class="choice">
                    <input id="interior-{{ $loop->index }}" type="checkbox" name="interiorAddons[]" value="{{ $addon }}" @checked(in_array($addon, $selectedInteriorAddons, true))>
                    <label for="interior-{{ $loop->index }}">{{ $addon }}</label>
                </div>
            @endforeach
            <div class="choice">
                <input id="interior-other-choice" type="checkbox" name="interiorAddons[]" value="Other" @checked(in_array('Other', $selectedInteriorAddons, true))>
                <label for="interior-other-choice">Other</label>
                <input type="text" name="interiorOther" value="{{ old('interiorOther') }}" aria-label="Other interior add-on">
            </div>
        </fieldset>

        <div class="choice">
            <label for="additional-notes">Additional Notes</label>
            <textarea id="additional-notes" name="additionalNotes" rows="4">{{ old('additionalNotes', $formData['additionalNotes'] ?? '') }}</textarea>
        </div>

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

        <p class="choice">
            <input id="terms-accepted" type="checkbox" name="termsAccepted" value="1" @checked(old('termsAccepted')) required>
            <label for="terms-accepted">I have read and agree to the Terms of Service.</label>
        </p>

        <h2>Signature</h2>
        <canvas id="signature-pad" aria-label="Signature pad"></canvas>
        <input type="hidden" id="signature" name="signature" value="{{ old('signature') }}">
        <button type="button" id="clear-signature">Clear signature</button>
        @error('signature')
            <p class="error">{{ $message }}</p>
        @enderror
        <p id="signature-error" class="error" hidden>Please sign before submitting.</p>

        <button class="submit" type="submit">Review &amp; Sign Work Order</button>
    </form>
</main>
<script>
(() => {
    const canvas = document.getElementById('signature-pad');
    const context = canvas.getContext('2d');
    const signatureInput = document.getElementById('signature');
    const form = document.getElementById('work-order-form');
    const signatureError = document.getElementById('signature-error');
    let drawing = false;
    let signed = false;

    const resizeCanvas = () => {
        const existing = signed ? canvas.toDataURL('image/png') : signatureInput.value;
        const bounds = canvas.getBoundingClientRect();
        const ratio = window.devicePixelRatio || 1;
        canvas.width = bounds.width * ratio;
        canvas.height = bounds.height * ratio;
        context.scale(ratio, ratio);
        context.lineWidth = 2;
        context.lineCap = 'round';
        context.strokeStyle = '#111827';
        if (existing) {
            const image = new Image();
            image.onload = () => context.drawImage(image, 0, 0, bounds.width, bounds.height);
            image.src = existing;
            signed = true;
        }
    };

    const point = event => {
        const bounds = canvas.getBoundingClientRect();
        return { x: event.clientX - bounds.left, y: event.clientY - bounds.top };
    };

    canvas.addEventListener('pointerdown', event => {
        drawing = true;
        canvas.setPointerCapture(event.pointerId);
        const { x, y } = point(event);
        context.beginPath();
        context.moveTo(x, y);
    });

    canvas.addEventListener('pointermove', event => {
        if (!drawing) return;
        const { x, y } = point(event);
        context.lineTo(x, y);
        context.stroke();
        signed = true;
    });

    canvas.addEventListener('pointerup', () => { drawing = false; });
    canvas.addEventListener('pointercancel', () => { drawing = false; });

    document.getElementById('clear-signature').addEventListener('click', () => {
        context.clearRect(0, 0, canvas.width, canvas.height);
        signatureInput.value = '';
        signed = false;
        signatureError.hidden = true;
    });

    form.addEventListener('submit', event => {
        if (!signed) {
            event.preventDefault();
            signatureError.hidden = false;
            return;
        }
        signatureInput.value = canvas.toDataURL('image/png');
    });

    resizeCanvas();
})();
</script>
</body>
</html>

<?php

namespace App\Http\Controllers;

use App\Models\TransWorkOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WorkOrderLinkController extends Controller
{
    private const EXTERIOR_ADDONS = [
        'Buffing Polishing & Hand Wax COMBO',
        'Paint Correction',
        'Ceramic Coating',
        'Head Lights Restoration',
        'Engine Shampoo',
        'Other',
    ];

    private const INTERIOR_ADDONS = [
        'Shampooing & Steam Cleaning',
        'Headliner Shampoo',
        'Fabric Guard',
        'Other',
    ];

    public function show(string $token)
    {
        $workOrder = $this->findWorkOrder($token);

        if ($workOrder->status) {
            return $this->signedResponse($workOrder);
        }

        return $this->formResponse($workOrder);
    }

    public function submit(Request $request, string $token)
    {
        $workOrder = $this->findWorkOrder($token);

        if ($workOrder->status) {
            return $this->signedResponse($workOrder);
        }

        $formData = json_decode($workOrder->form_data, true);
        if (!is_array($formData)) {
            abort(404);
        }

        $validated = $request->validate([
            'completeDetailing' => 'nullable|string|in:Economy Detail,Executive Detail,Presidential Restore',
            'interiorExteriorPackages' => 'nullable|string|in:Interior Lite,Interior Plus,Interior Comprehensive,Exterior Lite,Exterior Plus,Exterior Comprehensive',
            'exteriorAddons' => 'nullable|array',
            'exteriorAddons.*' => 'string|in:' . implode(',', self::EXTERIOR_ADDONS),
            'exteriorOther' => 'nullable|string|max:500',
            'interiorAddons' => 'nullable|array',
            'interiorAddons.*' => 'string|in:' . implode(',', self::INTERIOR_ADDONS),
            'interiorOther' => 'nullable|string|max:500',
            'additionalNotes' => 'nullable|string|max:5000',
            'termsAccepted' => 'accepted',
            'signature' => ['required', 'string', 'max:700000', function ($attribute, $value, $fail) {
                if (!preg_match('/^data:image\/png;base64,([A-Za-z0-9+\/]+={0,2})$/D', $value, $matches)) {
                    $fail('Please provide a valid signature.');
                    return;
                }

                $signature = base64_decode($matches[1], true);
                if ($signature === false || substr($signature, 0, 8) !== "\x89PNG\r\n\x1a\n") {
                    $fail('Please provide a valid signature.');
                }
            }],
        ]);

        $answers = [
            6 => $formData['fullName'] ?? '',
            '7_full' => $formData['phoneNumber'] ?? '',
            8 => $formData['email'] ?? '',
            12 => $validated['completeDetailing'] ?? '',
            13 => $validated['interiorExteriorPackages'] ?? '',
            14 => $validated['exteriorAddons'] ?? [],
            '14_other' => $validated['exteriorOther'] ?? '',
            16 => $validated['interiorAddons'] ?? [],
            '16_other' => $validated['interiorOther'] ?? '',
            19 => $formData['year'] ?? '',
            20 => $formData['make'] ?? '',
            21 => $formData['model'] ?? '',
            23 => $validated['additionalNotes'] ?? ($formData['additionalNotes'] ?? ''),
            24 => $validated['signature'],
            25 => $formData['licensePlate'] ?? '',
            27 => $formData['color'] ?? '',
            80 => $formData['workOrderNumber'] ?? $workOrder->work_order_id,
        ];

        $responseData = $this->submitToJotform($answers);
        if ($responseData === null) {
            return redirect()->back()->withInput()->withErrors([
                'submission' => 'We could not submit your signed work order. Please try again.',
            ]);
        }

        $signedCopy = [
            'fullName' => $formData['fullName'] ?? '',
            'phoneNumber' => $formData['phoneNumber'] ?? '',
            'email' => $formData['email'] ?? '',
            'year' => $formData['year'] ?? '',
            'make' => $formData['make'] ?? '',
            'model' => $formData['model'] ?? '',
            'licensePlate' => $formData['licensePlate'] ?? '',
            'color' => $formData['color'] ?? '',
            'workOrderNumber' => $formData['workOrderNumber'] ?? $workOrder->work_order_id,
            'completeDetailing' => $validated['completeDetailing'] ?? '',
            'interiorExteriorPackages' => $validated['interiorExteriorPackages'] ?? '',
            'exteriorAddons' => $validated['exteriorAddons'] ?? [],
            'exteriorOther' => $validated['exteriorOther'] ?? '',
            'interiorAddons' => $validated['interiorAddons'] ?? [],
            'interiorOther' => $validated['interiorOther'] ?? '',
            'additionalNotes' => $validated['additionalNotes'] ?? ($formData['additionalNotes'] ?? ''),
            'signature' => $validated['signature'],
            'termsAccepted' => true,
        ];

        $workOrder->status = 1;
        $workOrder->signed_at = now();
        $workOrder->webhook_response = json_encode([
            'jotform_response' => $responseData,
            'signed_copy' => $signedCopy,
        ]);
        $workOrder->save();

        return $this->signedResponse($workOrder);
    }

    private function submitToJotform(array $answers): ?array
    {
        $apiKey = config('services.jotform.api_key');
        $response = null;
        $failureReason = null;

        if (empty($apiKey)) {
            $failureReason = 'missing_api_key';
        } else {
            try {
                $response = Http::asForm()
                    ->timeout(30)
                    ->post(
                        'https://api.jotform.com/form/' .
                            urlencode(config('services.jotform.form_id')) .
                            '/submissions?apiKey=' . urlencode($apiKey),
                        ['submission' => $answers]
                    );
            } catch (\Illuminate\Http\Client\ConnectionException $exception) {
                $failureReason = 'connection_failed';
            }
        }

        $responseData = $response ? $response->json() : null;
        $submitted = $response
            && $response->successful()
            && is_array($responseData)
            && (int) ($responseData['responseCode'] ?? 0) === 200
            && isset($responseData['content']);

        if (!$submitted) {
            Log::error('Jotform work order submission failed.', [
                'reason' => $failureReason ?? 'rejected',
                'http_status' => $response ? $response->status() : null,
                'response_code' => is_array($responseData) ? ($responseData['responseCode'] ?? null) : null,
            ]);
        }

        return $submitted ? $responseData : null;
    }

    private function findWorkOrder(string $token): TransWorkOrder
    {
        $link = rtrim(config('app.url'), '/') . '/work-order/' . $token;

        return TransWorkOrder::where('link', $link)->firstOrFail();
    }

    private function formResponse(TransWorkOrder $workOrder)
    {
        $formData = json_decode($workOrder->form_data, true);
        if (!is_array($formData)) {
            abort(404);
        }

        return response()
            ->view('work-orders.form', compact('formData'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function signedResponse(TransWorkOrder $workOrder)
    {
        $signedCopy = [];
        $storedResponse = json_decode($workOrder->webhook_response ?? '', true);

        if (is_array($storedResponse) && isset($storedResponse['signed_copy']) && is_array($storedResponse['signed_copy'])) {
            $signedCopy = $storedResponse['signed_copy'];
        } else {
            $formData = json_decode($workOrder->form_data, true);
            if (is_array($formData)) {
                $signedCopy = $formData;
            }
        }

        return response()
            ->view('work-orders.signed', compact('signedCopy', 'workOrder'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }
}

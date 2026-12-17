<?php

namespace App\Http\Controllers;

use App\Models\TransWorkOrder;
use App\Models\TransAppointment;
use Illuminate\Support\Facades\Http;

class WorkOrderLinkController extends Controller
{
    public function show(string $token)
    {
        $workOrder = $this->findWorkOrder($token);

        if ($workOrder->status) {
            return $this->downloadJotformPdf($workOrder->submissionID, $workOrder->formID);
        }

        [, $customer, $packages] = $this->appointmentDetails($workOrder);
        $formData = json_decode($workOrder->form_data, true);
        if (!is_array($formData)) {
            abort(404);
        }

        $formData['fullName'] = $workOrder->customer_name ?? $formData['fullName'] ?? '';
        $formData['email'] = $workOrder->customer_email ?? $formData['email'] ?? '';
        $formData['phoneNumber'] = $workOrder->customer_phone ?? $formData['phoneNumber'] ?? '';
        $packageNames = array_column($packages, 'name');
        $notes = trim($formData['additionalNotes'] ?? '');
        if ($packageNames) {
            $notes .= ($notes === '' ? '' : "\n\n") .
                "Appointment packages:\n- " . implode("\n- ", $packageNames);
        }
        $formData['additionalNotes'] = $notes;

        $jotformUrl = 'https://form.jotform.com/' .
            urlencode($workOrder->formID) . '?' .
            http_build_query([
                'fullName' => $formData['fullName'],
                'phoneNumber' => ltrim($formData['phoneNumber'], '+'),
                'email' => $formData['email'],
                'year' => $formData['year'] ?? '',
                'make' => $formData['make'] ?? '',
                'model' => $formData['model'] ?? '',                
                'licensePlate' => $formData['licensePlate'] ?? '',
                'color' => $formData['color'] ?? '',
            ], '', '&', PHP_QUERY_RFC3986);

        // return response()
        //     ->view('work-orders.form', compact('jotformUrl', 'packages'))
        //     ->header('Cache-Control', 'no-store, private')
        //     ->header('Referrer-Policy', 'no-referrer');
        $response = redirect()->away($jotformUrl);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }

    private function findWorkOrder(string $token): TransWorkOrder
    {
        $link = rtrim(config('app.url'), '/') . '/work-order/' . $token;

        return TransWorkOrder::where('link', $link)->firstOrFail();
    }

    private function appointmentDetails(TransWorkOrder $workOrder): array
    {
        $appointment = TransAppointment::with(['customer', 'appointmentPackages'])
            ->findOrFail($workOrder->appointment_id);

        $packages = $appointment->appointmentPackages
            ->map(function ($package) {
                $name = $package->pck_name;
                if (!empty($package->pricing_tier_name)) {
                    $name .= ' - ' . $package->pricing_tier_name;
                }

                return [
                    'name' => $name,
                    'type' => $package->pck_type,
                ];
            })
            ->values()
            ->all();

        return [$appointment, $appointment->customer, $packages];
    }

    private function signedResponse(TransWorkOrder $workOrder)
    {
        $storedResponse = json_decode($workOrder->webhook_response ?? '', true);
        $appointmentDetails = $this->appointmentDetails($workOrder);
        $signedCopy = $this->resolveSignedCopy($workOrder, $storedResponse, $appointmentDetails[1]);

        if (!array_key_exists('appointmentPackages', $signedCopy)) {
            $signedCopy['appointmentPackages'] = $appointmentDetails[2];
        }

        return response()
            ->view('work-orders.signed', compact('signedCopy', 'workOrder'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function resolveSignedCopy(TransWorkOrder $workOrder, $storedResponse, $customer): array
    {
        if (is_array($storedResponse) && is_array($storedResponse['signed_copy'] ?? null)) {
            return $storedResponse['signed_copy'];
        }

        $formData = json_decode($workOrder->form_data, true);
        $signedCopy = is_array($formData) ? $formData : [];

        if (is_array($storedResponse)) {
            foreach ([
                'fullName' => 'q6_fullName',
                'email' => 'q8_email',
                'additionalNotes' => 'q23_additionalNotes',
            ] as $key => $field) {
                $answer = $this->jotformAnswer($storedResponse, $field);
                if ($answer !== null) {
                    $signedCopy[$key] = $answer;
                }
            }
        }

        if ($customer) {
            $signedCopy['fullName'] = $customer->customer_name;
            $signedCopy['email'] = $customer->customer_email;
            $signedCopy['phoneNumber'] = $customer->customer_phone;
        }

        return $signedCopy;
    }

    private function jotformAnswer(array $submission, string $field): ?string
    {
        $answer = $submission[$field] ?? null;
        if (is_array($answer)) {
            $answer = $answer['answer'] ?? $answer['text'] ?? null;
        }

        return is_scalar($answer) ? (string) $answer : null;
    }

    public function downloadJotformPdf($submissionId, $formId)
    {
        $apiKey = config('services.jotform.api_key');

        $response = Http::timeout(60)
            ->withHeaders([
                'APIKEY' => $apiKey,
            ])
            ->get('https://api.jotform.com/generatePDF', [
                'formid'       => $formId,
                'submissionid' => $submissionId,
                'download'     => 1,
            ]);

        if (!$response->successful()) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to download Jotform PDF.',
            ], 500);
        }

        return response($response->body(), 200)
            ->header('Content-Type', 'application/pdf')
            ->header(
                'Content-Disposition',
                'attachment; filename="vehicle-intake-' . $submissionId . '.pdf"'
            );
    }
}

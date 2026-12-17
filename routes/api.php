<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CommonController;
use App\Http\Controllers\Api\V1\AppointmentController;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::prefix('v1')->middleware('api.key')->group(function () {
    require base_path('routes/api_v1.php');
});

//Webhook Jotform
Route::any('v1/webhook/jotform/{any}', [\App\Http\Controllers\Api\V1\WebhookController::class, 'jotForm']);
//Twilio Webhook
Route::any('v1/twilio/sms/webhook', [\App\Http\Controllers\Api\V1\WebhookController::class, 'incomingSms']);

//Happy Bays API
Route::get('master-services', [CommonController::class, 'website_services']);
Route::get('packages-by-service/{service_id}', [CommonController::class, 'website_packages_by_service']);
Route::get('ceremic-coatings/{service_id}', [CommonController::class, 'website_ceremic_coatings']);
Route::post('appointment-request', [AppointmentController::class, 'website_appointment_request'])
    ->withoutMiddleware(\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class);
Route::post('contact-inquiry', [\App\Http\Controllers\Api\V1\ContactInquiryController::class, 'inquiry'])
    ->withoutMiddleware(\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class);
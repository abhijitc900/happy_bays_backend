<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\CommonController;
use \App\Http\Controllers\Api\V1\VehicleController;
use \App\Http\Controllers\Api\V1\VehicleModelController;
use \App\Http\Controllers\Api\V1\PackageGroupController;

Route::post('/login', [AuthController::class, 'login']);
// Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/validate-reset-token', [AuthController::class, 'validateResetToken']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

// Public contact form submission.
// Route::post('contact-requests', [\App\Http\Controllers\Api\V1\ContactInquiryController::class, 'store'])
//     ->middleware('throttle:10,1')
//     ->withoutMiddleware('api.key');

//Test SMS
Route::get('test-sms', [CommonController::class, 'testSMS']);

//Phonenumber Normalization
Route::post('normalize-phone', [\App\Http\Controllers\Api\V1\AuthController::class, 'normalizePhoneNumber']);
//Merge Customers with same phone number
Route::post('merge-customer-data', [\App\Http\Controllers\Api\V1\AuthController::class, 'mergeCustomersWithSamePhoneNumber']);

//Masters Data for guest users
Route::get('/admin-roles', [AuthController::class, 'adminUserRoles']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);

    //Profile Management
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);

    //Masters Data
    Route::get('master-services', [CommonController::class, 'services']);
    Route::get('package-types', [CommonController::class, 'packageTypes']);
    Route::get('colors', [CommonController::class, 'colors']);
    Route::get('pricing-tier-lists', [CommonController::class, 'pricingTiers']);
    Route::get('vehicle-lists', [CommonController::class, 'vehicles']);
    Route::get('vehicle-model-list/{make_id}', [CommonController::class, 'vehicleModels']);

    //Vehicle Management
    Route::apiResource('vehicles', VehicleController::class);
    //Vehicle Model
    Route::apiResource('vehicle-models', VehicleModelController::class);
    //Package Group
    Route::apiResource('package-groups', PackageGroupController::class);
    Route::post('package-groups/reorder', [PackageGroupController::class, 'reorder']);
    Route::get('package-groups-by-service', [PackageGroupController::class, 'packagesByService']);
    //Pricing Tiers
    Route::apiResource('pricing-tiers', \App\Http\Controllers\Api\V1\PricingTierController::class);
    Route::post('pricing-tiers/reorder', [\App\Http\Controllers\Api\V1\PricingTierController::class, 'reorder']);
    //Packages
    Route::apiResource('packages', \App\Http\Controllers\Api\V1\PackageController::class);
    Route::post('packages/reorder', [\App\Http\Controllers\Api\V1\PackageController::class, 'reorder']);
    //Invoice
    Route::get('invoice-brands', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'invoiceBrands']);
    Route::get('invoice-settings', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'getInvoiceSettings']);
    Route::post('invoice-settings-update', [\App\Http\Controllers\Api\V1\InvoiceController::class, 'updateInvoiceSettings']);
    //Manage Events
    Route::get('events', [\App\Http\Controllers\Api\V1\ManageEventController::class, 'index']);
    Route::post('events/update', [\App\Http\Controllers\Api\V1\ManageEventController::class, 'update']);
    Route::post('events/update-multiple', [\App\Http\Controllers\Api\V1\ManageEventController::class, 'updateMultiple']);
    //Customers
    Route::get('customers', [\App\Http\Controllers\Api\V1\CustomerController::class, 'index']);
    Route::get('customers/find-by-phone/{phone}', [\App\Http\Controllers\Api\V1\CustomerController::class, 'findbyPhone']);
    Route::get('customer/{id}', [\App\Http\Controllers\Api\V1\CustomerController::class, 'show']);
    Route::post('customer/{id}/update', [\App\Http\Controllers\Api\V1\CustomerController::class, 'update']);
    Route::post('customer/{id}/update-notes', [\App\Http\Controllers\Api\V1\CustomerController::class, 'updateNotes']);
    Route::get('customer/{id}/appointments', [\App\Http\Controllers\Api\V1\CustomerController::class, 'getAppointments']);
    //Appointment
    Route::get('appointment-time-slots', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'getTimeSlots']);
    Route::post('appointment-booked-slots', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'getBookedSlots']);
    Route::get('appointments-by-date', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'byDate']);
    Route::get('daily-brief', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'dailyBrief']);
    Route::get('appointments-requests', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'allRequest']);
    Route::get('website-appointment-requests', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'allWebsiteAppointmentRequests']);
    Route::get('website-appointment-requests/{id}', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'websiteAppointmentRequestDetails'])
        ->whereNumber('id');
    Route::delete('website-appointment-requests/{id}', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'deleteWebsiteAppointmentRequest'])
        ->whereNumber('id');
    Route::post('website-appointment-requests-declined', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'websiteAppointmentRequestsDeclined']);
    Route::get('appointments-requests-counts', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'allRequestCount']);
    Route::post('appointments/change-shop-status', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'changeShopStatus']);
    Route::post('appointments/change-status', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'changeStatus']);
    Route::post('appointments/change-request-status', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'changeReqStatus']);
    Route::post('appointments/generate-invoice', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'generateInvoice']);
    Route::get('appointments/invoice-list', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'invoiceList']);
    Route::post('appointments/update-invoice', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'updateInvoice']);
    Route::post('appointments/update-invoice-packages', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'updateInvoicePackages']);
    Route::post('appointments/update-invoice-status', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'updateInvoiceStatus']);
    Route::post('appointments/update-invoice-comment', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'updateInvoiceComment']);
    Route::get('appointments/invoice/{appt_id}', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'getInvoiceDetails']);
    Route::delete('appointments/delete-invoice/{inv_id}', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'deleteInvoice']);
    Route::get('appointments/invoice-details/{inv_id}', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'getInvoiceDetailsEdit']);
    Route::get('appointments/shift-report', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'getShiftReport']);
    Route::post('appointments/create-workorder', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'createWorkorder']);
    Route::get('appointments/all-appointment-dates', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'getAllDates']);
    // Route::post('appointments/update-customer-notes', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'updateCustomerNotes']);
    Route::post('appointments/update-work-order-notes', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'updateWorkOrderNotes']);
    Route::apiResource('appointments', \App\Http\Controllers\Api\V1\AppointmentController::class);

    // Quotes
    Route::get('quotes/next-number', [\App\Http\Controllers\Api\V1\QuoteController::class, 'nextNumber']);
    Route::get('quotes-customer-search/{phone}', [\App\Http\Controllers\Api\V1\QuoteController::class, 'findbyPhone']);
    Route::apiResource('quotes', \App\Http\Controllers\Api\V1\QuoteController::class);
   
    //Messaging
    Route::get('messaging/reminders', [\App\Http\Controllers\Api\V1\MessagingController::class, 'getReminders']);
    Route::get('messaging/reviews', [\App\Http\Controllers\Api\V1\MessagingController::class, 'getApptReviews']);
    Route::get('messaging/get-feedback', [\App\Http\Controllers\Api\V1\MessagingController::class, 'getApptFeedback']);
    Route::post('messaging/send_reminder_details', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendReminderDetails']);
    Route::post('messaging/send-reminder', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendReminder']);
    Route::post('messaging/send-reminder-all', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendReminderAll']);
    Route::post('messaging/request_review_details', [\App\Http\Controllers\Api\V1\MessagingController::class, 'reqReviewDetails']);
    Route::post('messaging/request_feedback_details', [\App\Http\Controllers\Api\V1\MessagingController::class, 'reqFeedbackDetails']);
    Route::post('messaging/send-review-request', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendReviewRequest']);
    Route::post('messaging/send-review-request-all', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendReviewRequestAll']);
    Route::post('messaging/send-feedback-request', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendFeedbackRequest']);
    Route::post('messaging/send-feedback-request-all', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendFeedbackRequestAll']);
    Route::get('messaging/view-conversation/{appt_id}', [\App\Http\Controllers\Api\V1\MessagingController::class, 'viewConversation']);
    Route::post('messaging/send-chat-message', [\App\Http\Controllers\Api\V1\MessagingController::class, 'sendChatMessage']);
    Route::post('messaging/update-conversation-status', [\App\Http\Controllers\Api\V1\MessagingController::class, 'updateConversationStatus']);
    Route::get('messaging/templates', [\App\Http\Controllers\Api\V1\MessagingController::class, 'getTemplates']);
    Route::post('messaging/update-template', [\App\Http\Controllers\Api\V1\MessagingController::class, 'updateTemplate']);
    //Post Review
    // Route::post('appointments/post-review', [\App\Http\Controllers\Api\V1\AppointmentController::class, 'postReview']);


    // Admin Users
    Route::get('/admin-users', [AdminUserController::class, 'index']);
    Route::get('/admin-users/{id}', [AdminUserController::class, 'show']);
    Route::post('/admin-users', [AdminUserController::class, 'store']);
    Route::put('/admin-users/{admin_user}', [AdminUserController::class, 'update']);
    Route::delete('/admin-users/{admin_user}', [AdminUserController::class, 'destroy']);
    Route::post('validate-username', [AdminUserController::class, 'validateUsername']);

    //Test Jotform
    Route::get('jot-form-test', [\App\Http\Controllers\Api\V1\AuthController::class, 'jotFormTest']);
});

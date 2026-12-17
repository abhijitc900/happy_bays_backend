<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Jobs\MergeDuplicateCustomersChunk;
use App\Jobs\MergeDuplicateCustomersJob;
use App\Models\AdminUser;
use App\Models\UserLoginLog;
use App\Models\UserRole;
use App\Notifications\AdminPasswordResetNotification;
use App\Repositories\UserRepository;
use App\Services\AuthService;
use App\Services\TurnstileVerificationService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Carbon\Carbon;
use LogicException;

use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;
use App\Models\TransCustomer;

class AuthController extends BaseController
{
    protected $authService;
    protected $turnstileVerificationService;

    public function __construct(
        AuthService $authService,
        TurnstileVerificationService $turnstileVerificationService
    ) {
        $this->authService = $authService;
        $this->turnstileVerificationService = $turnstileVerificationService;
    }

    public function login(LoginRequest $request)
    {
        try {
            $turnstileVerified = $this->turnstileVerificationService->verify(
                $request->input('cf-turnstile-response')
            );
        } catch (ConnectionException|RequestException|LogicException $exception) {
            Log::error('Cloudflare Turnstile verification is unavailable.', [
                'exception_type' => $exception::class,
            ]);

            return $this->error('Security verification is temporarily unavailable. Please try again.', 503);
        }

        if (! $turnstileVerified) {
            return $this->error('Security check failed. Please try again.', 422);
        }

        $result = $this->authService->login($request);
        if (!empty($result) && $result['user']->emp_status != 1) {
            $user = auth('sanctum')->user();
            if ($user) $user->currentAccessToken()->delete();
            return $this->error("Your account has been disabled. Please contact admin.", 403);
        }

        if (!$result) return $this->error("Incorrect login credentials. Please try again.", 401);

        return $this->success($result, "Login successful");
    }

    public function logout()
    {
        $user = auth('sanctum')->user();
        if (!$user) return $this->error('Unauthenticated', 401);
        $user->currentAccessToken()->delete();
        return $this->success(null, 'Logged out successfully');
    }

    public function adminUserRoles()
    {
        $roles = UserRole::select('id', 'short_code', 'title')->where('status', 1)->orderBy('id')->get();
        return $this->success($roles, 'Admin roles fetched successfully.');
    }

    public function profile()
    {
        $user = auth('sanctum')->user();
        $profile = AdminUser::select('emp_id', 'emp_fname', 'emp_lname', 'emp_emailid', 'emp_phoneno', 'user_type', 'emp_status')
            ->with(['userRole', 'services'])
            ->find($user->emp_id);
        if($profile){
            $profile->emp_status = (int) $profile->emp_status;
        }

        return $this->success($profile, 'Profile fetched successfully.');
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = auth('sanctum')->user();
        $user->update($request->only('emp_fname', 'emp_lname', 'emp_emailid', 'emp_phoneno'));

        $profile = AdminUser::select('emp_id', 'emp_fname', 'emp_lname', 'emp_emailid', 'emp_phoneno', 'user_type', 'emp_status')
            ->with(['userRole', 'services'])
            ->find($user->emp_id);

        return $this->success($profile, 'Profile updated successfully.');
    }

    public function changePassword(ChangePasswordRequest $request)
    {
        $user = auth('sanctum')->user();

        if (!Hash::check($request->current_password, $user->emp_password)) {
            return $this->error('Current password is incorrect.', 422);
        }

        $user->update(['emp_password' => Hash::make($request->new_password)]);

        return $this->success(null, 'Password changed successfully.');
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email:rfc,dns|exists:mast_admin,emp_emailid']);

        $user = AdminUser::where('emp_emailid', $request->email)->first();

        if (!$user) {
            return $this->error('No account found with this email address.', 404);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            ['email' => $request->email, 'token' => $token, 'created_at' => now()]
        );

        $user->notify(new AdminPasswordResetNotification($token));

        return $this->success(null, 'Password reset link has been sent to your email.');
    }

    public function validateResetToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $record = DB::table('password_reset_tokens')->where('token', $request->token)->first();

        if (!$record) {
            return $this->error('Reset token is invalid. Please request a new one.', 422);
        }

        if (Carbon::parse($record->created_at)->addMinutes(5)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return $this->error('Reset token has expired. Please request a new one.', 422);
        }

        return $this->success(null, 'Token is valid.');
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token'                 => 'required|string',
            'password'              => 'required|string|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')->where('token', $request->token)->first();

        if (!$record) {
            return $this->error('Reset token is invalid. Please request a new one.', 422);
        }

        if (now()->diffInMinutes($record->created_at) > 30) {
            DB::table('password_reset_tokens')->where('email', $record->email)->delete();
            return $this->error('Reset token has expired. Please request a new one.', 422);
        }

        $user = AdminUser::where('emp_emailid', $record->email)->first();
        $user->update(['emp_password' => Hash::make($request->password)]);

        DB::table('password_reset_tokens')->where('email', $record->email)->delete();

        return $this->success(null, 'Password has been reset successfully.');
    }

    //Test JotForm
    public function jotFormTest()
    {
        $baseUrl = "https://form.jotform.com/262021351707043"; 
        $params = [     'customerName'     => 'John Smith',     'address'          => 'New York',     'contact'          => '9876543210',     'workOrderNumber'  => 'WO-1001',     'serviceDate'      => '2026-07-22',     'jobDescription'   => 'AC Repair',     'additionalNotes'  => 'Customer approved' ]; 
        $link = $baseUrl . '?' . http_build_query($params); 
        return $link;
        
    }

    //Normalize Phonenumbers
    public function normalizePhoneNumber() {
        $phoneUtil = PhoneNumberUtil::getInstance();

        TransCustomer::select('customer_id', 'customer_phone')
            ->chunkById(500, function ($customers) use ($phoneUtil) {
                foreach ($customers as $customer) {
                    try {
                        $phoneNumber = $phoneUtil->parse(
                            $customer->customer_phone,
                            'CA' // Default country
                        );

                        if ($phoneUtil->isValidNumber($phoneNumber)) {
                            $customer->customer_phone = $phoneUtil->format(
                                $phoneNumber,
                                PhoneNumberFormat::E164
                            );

                            $customer->save();
                        }
                    } catch (\Exception $e) {
                        // Invalid number - handle or skip
                    }
                }
            }, 'customer_id');
    }

    //Merging customers with same phone number
    public function mergeCustomersWithSamePhoneNumber() {
        // MergeDuplicateCustomersChunk::dispatch()
        //     ->onConnection('database');

        MergeDuplicateCustomersJob::dispatch();

        return response()->json([
            'success' => true,
            'message' => 'Duplicate customer merge job has been queued.',
        ]);
    }
}

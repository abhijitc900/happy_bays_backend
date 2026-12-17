<?php

namespace App\Services;

use App\Models\UserLoginLog;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Hash;

class AuthService
{
    protected $userRepo;

    public function __construct(UserRepository $userRepo)
    {
        $this->userRepo = $userRepo;
    }

    public function login($request)
    {
        $user = $this->userRepo->findByEmailOrUsername($request->login);

        if (!$user) {
            return false;
        }

        if (!Hash::check($request->password, $user->emp_password)) {
            return false;
        }

        $user = $this->userRepo->findById($user->emp_id);
        $expiration = (int) config('sanctum.expiration');
        $token = $user->createToken(
            'API_TOKEN',
            ['*'],
            $expiration ? now()->addMinutes($expiration) : null
        )->plainTextToken;

        UserLoginLog::create([
            'mast_admin_id'    => $user->emp_id,
            'login_at'         => now(),
            'ip_address'       => request()->ip(),
            'latitude'         => $request->latitude ?? null,
            'longitude'        => $request->longitude ?? null,
            'user_device_info' => $request->header('User-Agent'),
        ]);

        return [
            'user'  => $user,
            'token' => $token
        ];
    }
}
<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StoreAdminUserRequest;
use App\Http\Requests\UpdateAdminUserRequest;
use App\Models\AdminUser;
use App\Services\AdminUserService;
use Illuminate\Http\Request;

class AdminUserController extends BaseController
{
    protected $adminUserService;

    public function __construct(AdminUserService $adminUserService)
    {
        $this->adminUserService = $adminUserService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('Unauthorized', 403);
        }
        $users = $this->adminUserService->getAllUsers($request->input('per_page', 15), $request->input('search'));

        return $this->success($users);
    }

    public function show($id)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('Unauthorized', 403);
        }
        $user = $this->adminUserService->getUserById($id);

        return $this->success($user);
    }

    public function validateUsername(Request $request)
    {
        $request->validate([
            'emp_username' => 'required|string|max:50'
        ]);

        $username = $request->emp_username;

        if (str_contains($username, ' ')) {
            return $this->error('Username must not contain spaces.', 422);
        }

        $exists = AdminUser::where('emp_username', $username)
            ->when($request->emp_id, fn($q) => $q->where('emp_id', '!=', $request->emp_id))
            ->exists();

        if ($exists) {
            return $this->error('Username is already taken.', 422);
        }

        return $this->success(null, 'Username is available.');
    }

    public function store(StoreAdminUserRequest $request)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('Unauthorized', 403);
        }
        $user = $this->adminUserService->store($request->validated());

        return $this->success($user, 'User created successfully');
    }

    public function update(UpdateAdminUserRequest $request, $admin_user)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('Unauthorized', 403);
        }
        $user = $this->adminUserService->update($admin_user, $request->validated());

        return $this->success($user, 'User updated successfully');
    }

    public function destroy($admin_user)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error('Unauthorized', 403);
        }

        $this->adminUserService->delete($admin_user);

        return $this->success(null, 'User deleted successfully');
    }
}

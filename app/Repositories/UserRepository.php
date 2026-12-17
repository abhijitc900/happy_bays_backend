<?php

namespace App\Repositories;

use App\Models\AdminUser;
use App\Models\AdminAssignedServices;

class UserRepository
{
    public function findByEmailOrUsername($login)
    {
        return AdminUser::select('emp_id', 'emp_username', 'emp_emailid', 'emp_password', 'user_type', 'emp_status')
            ->where('emp_emailid', $login)
            ->orWhere('emp_username', $login)
            ->first();
    }

    public function create($data)
    {
        $user = AdminUser::create($data);
        if($user && $data['user_type']=='C'){
            $services = $data['service_ids'];
            foreach($services as $service){
                AdminAssignedServices::create([
                    'mast_admin_id'=> $user->emp_id,
                    'mast_service_id'=>$service
                ]);
            }
        }

        return $user;
    }

    public function update($id, array $data)
    {
        $user = AdminUser::findOrFail($id);
        $user->update($data);

        if (isset($data['service_ids'])) {
            AdminAssignedServices::where('mast_admin_id', $id)->delete();
            foreach ($data['service_ids'] as $service) {
                AdminAssignedServices::create(['mast_admin_id' => $id, 'mast_service_id' => $service]);
            }
        }

        return $user;
    }

    public function delete($id)
    {
        $user = AdminUser::findOrFail($id);
        $user->delete();

        return true;
    }

    public function findById($id)
    {
        return AdminUser::select('emp_id', 'emp_username', 'emp_fname', 'emp_lname', 'emp_emailid', 'emp_phoneno', 'user_type', 'emp_status')->with(['userRole','services'])->find($id);
    }

    public function all($perPage = 15, $search = null)
    {
        $user_type = auth()->user()->user_type!='A'?auth()->user()->user_type:'';
        return AdminUser::select('emp_id', 'emp_username', 'emp_fname', 'emp_lname', 'emp_emailid', 'emp_phoneno', 'user_type', 'emp_status', 'created_at')
            ->with(['userRole', 'services'])
            ->when($search, fn($q) => $q->where(fn($q) => $q
                ->whereRaw("CONCAT(emp_fname, ' ', emp_lname) LIKE ?", ["%{$search}%"])
                ->orWhere('emp_emailid', 'like', "%{$search}%")
                ->orWhere('emp_phoneno', 'like', "%{$search}%")
            ))
            ->when($user_type, fn($q) => $q->where('user_type', $user_type))
            ->orderBy('emp_id', 'desc')
            ->paginate($perPage);
    }
}
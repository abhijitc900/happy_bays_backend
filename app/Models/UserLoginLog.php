<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserLoginLog extends Model
{
    protected $table = 'mast_admin_login_logs';
    protected $fillable = ['mast_admin_id', 'login_at', 'ip_address', 'latitude', 'longitude', 'user_device_info'];
}

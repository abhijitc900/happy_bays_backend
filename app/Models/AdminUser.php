<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class AdminUser extends Authenticatable
{
    use HasApiTokens, SoftDeletes, Notifiable;

    public function routeNotificationForMail(): string
    {
        return $this->emp_emailid;
    }
    protected $table = "mast_admin";
    protected $primaryKey = 'emp_id';
    protected $fillable = [
        'emp_fname', 'emp_lname', 'emp_emailid', 'emp_username', 'emp_password', 'emp_phoneno', 'user_type', 'emp_status', 'user_ip'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->user_ip = request()->ip();
        });

        static::updating(function ($model) {
            $model->user_ip = request()->ip();
        });
    }

    public function userRole()
    {
        return $this->belongsTo(UserRole::class, 'user_type', 'short_code')
            ->select('id', 'short_code', 'title');
    }

    public function services()
    {
        return $this->belongsToMany(MastService::class, 'admin_assigned_services', 'mast_admin_id', 'mast_service_id', 'emp_id', 'service_id')
            ->select('mast_service.service_id', 'mast_service.service_name');
    }
}

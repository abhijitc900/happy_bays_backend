<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAssignedServices extends Model
{
    protected $fillable = ['mast_admin_id', 'mast_service_id'];
}

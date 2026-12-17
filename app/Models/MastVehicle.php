<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MastVehicle extends Model
{
    use SoftDeletes;
    protected $table = 'mast_make';
    protected $primaryKey = 'make_id';
    protected $fillable = ['make_name', 'make_status'];
}

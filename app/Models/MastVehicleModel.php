<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MastVehicleModel extends Model
{
    use SoftDeletes;
    protected $table = 'mast_model';
    protected $primaryKey = 'model_id';
    protected $fillable = ['model_make_id', 'model_name', 'model_status'];

    public function make()
    {
        return $this->belongsTo(MastVehicle::class, 'model_make_id', 'make_id')->select('make_id','make_name');
    }
}

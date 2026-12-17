<?php

namespace App\Repositories;

use App\Models\MastVehicleModel;

class VehicleModelRepository
{
    public function all($perPage = 15, $make_id=null, $search = null)
    {
        return MastVehicleModel::select('model_id','model_make_id','model_name','model_status','created_at')->with('make')
            ->when($search, fn($q) => $q->where(fn($q) => $q->where('model_name', 'like', "%{$search}%")
                ->orWhereHas('make', fn($q) => $q->where('make_name', 'like', "%{$search}%"))))
            ->when($make_id, fn($q) => $q->where('model_make_id', $make_id))
            ->orderBy('model_id', 'desc')
            ->paginate($perPage);
    }

    public function findById($id)
    {
        return MastVehicleModel::findOrFail($id);
    }

    public function create(array $data)
    {
        return MastVehicleModel::create($data);
    }

    public function update($id, array $data)
    {
        $vehicle = MastVehicleModel::findOrFail($id);
        $vehicle->update($data);

        return $vehicle;
    }

    public function delete($id)
    {
        MastVehicleModel::findOrFail($id)->delete();

        return true;
    }
}

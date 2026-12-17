<?php

namespace App\Repositories;

use App\Models\MastVehicle;

class VehicleRepository
{
    public function all($perPage = 15, $search = null)
    {
        return MastVehicle::select('make_id','make_name','make_status','created_at')->when($search, fn($q) => $q->where('make_name', 'like', "%{$search}%"))
            ->orderBy('make_id', 'desc')
            ->paginate($perPage);
    }

    public function findById($id)
    {
        return MastVehicle::findOrFail($id);
    }

    public function create(array $data)
    {
        return MastVehicle::create($data);
    }

    public function update($id, array $data)
    {
        $vehicle = MastVehicle::findOrFail($id);
        $vehicle->update($data);

        return $vehicle;
    }

    public function delete($id)
    {
        MastVehicle::findOrFail($id)->delete();

        return true;
    }
}

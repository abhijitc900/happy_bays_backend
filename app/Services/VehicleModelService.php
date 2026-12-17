<?php

namespace App\Services;

use App\Repositories\VehicleModelRepository;

class VehicleModelService
{
    protected $vehicleRepo;

    public function __construct(VehicleModelRepository $vehicleRepo)
    {
        $this->vehicleRepo = $vehicleRepo;
    }

    public function getAll($perPage = 15, $make_id=null, $search = null)
    {
        return $this->vehicleRepo->all($perPage, $make_id, $search);
    }

    public function getById($id)
    {
        return $this->vehicleRepo->findById($id);
    }

    public function store(array $data)
    {
        $data['model_status'] = $data['model_status'] ?? 1;

        return $this->vehicleRepo->create($data);
    }

    public function update($id, array $data)
    {
        return $this->vehicleRepo->update($id, $data);
    }

    public function delete($id)
    {
        return $this->vehicleRepo->delete($id);
    }
}

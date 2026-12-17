<?php

namespace App\Services;

use App\Repositories\VehicleRepository;

class VehicleService
{
    protected $vehicleRepo;

    public function __construct(VehicleRepository $vehicleRepo)
    {
        $this->vehicleRepo = $vehicleRepo;
    }

    public function getAll($perPage = 15, $search = null)
    {
        return $this->vehicleRepo->all($perPage, $search);
    }

    public function getById($id)
    {
        return $this->vehicleRepo->findById($id);
    }

    public function store(array $data)
    {
        $data['make_status'] = $data['make_status'] ?? 1;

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

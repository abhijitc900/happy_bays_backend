<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StoreVehicleRequest;
use App\Http\Requests\UpdateVehicleRequest;
use App\Services\VehicleService;
use Illuminate\Http\Request;

class VehicleController extends BaseController
{
    protected $vehicleService;

    public function __construct(VehicleService $vehicleService)
    {
        $this->vehicleService = $vehicleService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $vehicles = $this->vehicleService->getAll($request->input('per_page', 15), $request->input('search'));

        return $this->success($vehicles);
    }

    public function show($vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->vehicleService->getById($vehicle));
    }

    public function store(StoreVehicleRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $vehicle = $this->vehicleService->store($request->validated());

        return $this->success($vehicle, 'Vehicle created successfully');
    }

    public function update(UpdateVehicleRequest $request, $vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $updated = $this->vehicleService->update($vehicle, $request->validated());

        return $this->success($updated, 'Vehicle updated successfully');
    }

    public function destroy($vehicle)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $this->vehicleService->delete($vehicle);

        return $this->success(null, 'Vehicle deleted successfully');
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Http\Requests\StoreVehicleModelRequest;
use App\Http\Requests\UpdateVehicleModelRequest;
use App\Services\VehicleModelService;
use Illuminate\Http\Request;

class VehicleModelController extends BaseController
{
    protected $vehicleModelService;

    public function __construct(VehicleModelService $vehicleModelService)
    {
        $this->vehicleModelService = $vehicleModelService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $vehicles = $this->vehicleModelService->getAll($request->input('per_page', 15), $request->input('make_id'), $request->input('search'));

        return $this->success($vehicles);
    }

    public function show($vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->vehicleModelService->getById($vehicle));
    }

    public function store(StoreVehicleModelRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $vehicle = $this->vehicleModelService->store($request->validated());

        return $this->success($vehicle, 'Vehicle model created successfully');
    }

    public function update(UpdateVehicleModelRequest $request, $vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $updated = $this->vehicleModelService->update($vehicle, $request->validated());

        return $this->success($updated, 'Vehicle model updated successfully');
    }

    public function destroy($vehicle)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $this->vehicleModelService->delete($vehicle);

        return $this->success(null, 'Vehicle model deleted successfully');
    }
}

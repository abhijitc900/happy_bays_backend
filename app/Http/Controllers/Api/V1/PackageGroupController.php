<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Http\Requests\StorePackageGroupRequest;
use App\Http\Requests\UpdatePackageGroupRequest;
use App\Services\PackageGroupService;

class PackageGroupController extends BaseController
{
    protected $packageGrpService;

    public function __construct(PackageGroupService $packageGrpService)
    {
        $this->packageGrpService = $packageGrpService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $packageGrps = $this->packageGrpService->getAll($request->input('service_id'), $request->input('package_type_id'), $request->input('search'));

        return $this->success($packageGrps);
    }

    public function show($vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->packageGrpService->getById($vehicle));
    }

    public function store(StorePackageGroupRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $packageGrps = $this->packageGrpService->store($request->validated());

        return $this->success($packageGrps, 'Package group created successfully');
    }

    public function update(UpdatePackageGroupRequest $request, $vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $updated = $this->packageGrpService->update($vehicle, $request->validated());

        return $this->success($updated, 'Package group updated successfully');
    }

    public function packagesByService(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $packageGrps = $this->packageGrpService->getByService($request->input('service_id'), $request->input('package_type_id'));

        return $this->success($packageGrps);
    }

    public function reorder(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $request->validate([
            'items'            => 'required|array',
            'items.*.id'       => 'required|integer|exists:mast_package_groups,id',
            'items.*.sort_order' => 'required|integer',
        ]);

        $this->packageGrpService->reorder($request->items);

        return $this->success(null, 'Order updated successfully');
    }

    public function destroy($vehicle)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $this->packageGrpService->delete($vehicle);

        return $this->success(null, 'Package group deleted successfully');
    }
}

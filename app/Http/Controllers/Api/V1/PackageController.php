<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Http\Requests\StorePackageRequest;
use App\Http\Requests\UpdatePackageRequest;
use App\Services\PackageService;

class PackageController extends BaseController
{
    protected $packageService;

    public function __construct(PackageService $packageService)
    {
        $this->packageService = $packageService;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $packages = $this->packageService->getAll($request->input('service_id'), $request->input('package_type_id'), $request->input('search'));

        return $this->success($packages);
    }

    public function show($vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->packageService->getById($vehicle));
    }

    public function store(StorePackageRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $packages = $this->packageService->store($request->validated());

        return $this->success($packages, 'Package created successfully');
    }

    public function update(UpdatePackageRequest $request, $vehicle)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $updated = $this->packageService->update($vehicle, $request->validated());

        return $this->success($updated, 'Package updated successfully');
    }

    public function reorder(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $request->validate([
            'items'            => 'required|array',
            'items.*.id'       => 'required|integer|exists:mast_packages,id',
            'items.*.sort_order' => 'required|integer',
        ]);

        $this->packageService->reorder($request->items);

        return $this->success(null, 'Package order updated successfully');
    }

    public function destroy($id)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $this->packageService->delete($id);

        return $this->success(null, 'Package deleted successfully');
    }
}

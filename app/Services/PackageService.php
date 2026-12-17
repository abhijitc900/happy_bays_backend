<?php

namespace App\Services;

use App\Repositories\PackageRepository;

class PackageService
{
    protected $packageRepo;

    public function __construct(PackageRepository $packageRepo)
    {
        $this->packageRepo = $packageRepo;
    }

    public function getAll($mast_service_id=null, $mast_package_type_id=null, $search = null)
    {
        return $this->packageRepo->all($mast_service_id, $mast_package_type_id, $search);
    }

    public function getById($id)
    {
        return $this->packageRepo->findById($id);
    }

    public function store(array $data)
    {
        $data['status'] = $data['make_status'] ?? 1;
        $data['sort_order'] = $this->packageRepo->maxSortOrder() + 1;

        $package = $this->packageRepo->create($data);
        if($package && $data['price_tier_status']==1)
        {
            $package->packagePricingTiers()->createMany($data['package_pricing_tiers']);
        }

        return $package;
    }

    public function update($id, array $data)
    {
        $package = $this->packageRepo->update($id, $data);
        if ($data['price_tier_status'] == 1) {
            $package->packagePricingTiers()->delete();
            $package->packagePricingTiers()->createMany($data['package_pricing_tiers']);
        } else {
            $package->packagePricingTiers()->delete();
        }

        return $package;
    }

    public function reorder(array $items)
    {
        return $this->packageRepo->reorder($items);
    }

    public function delete($id)
    {
        return $this->packageRepo->delete($id);
    }
}

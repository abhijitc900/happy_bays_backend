<?php

namespace App\Services;

use App\Repositories\AppointmentRepository;

class AppointmentService
{
    protected $apptRepo;

    public function __construct(AppointmentRepository $apptRepo)
    {
        $this->apptRepo = $apptRepo;
    }

    public function getAll($month=null, $year=null)
    {
        return $this->apptRepo->all($month, $year);
    }

    public function getById($id)
    {
        return $this->apptRepo->findById($id);
    }

    public function store(array $data)
    {
        $data['status'] = $data['make_status'] ?? 1;
        $data['sort_order'] = $this->apptRepo->maxSortOrder() + 1;

        $package = $this->apptRepo->create($data);
        if($package && $data['price_tier_status']==1)
        {
            $package->packagePricingTiers()->createMany($data['package_pricing_tiers']);
        }

        return $package;
    }

    public function update($id, array $data)
    {
        $package = $this->apptRepo->update($id, $data);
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
        return $this->apptRepo->reorder($items);
    }

    public function delete($id)
    {
        return $this->apptRepo->delete($id);
    }
}

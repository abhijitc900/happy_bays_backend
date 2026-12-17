<?php

namespace App\Services;

use App\Repositories\PackageGroupRepository;

class PackageGroupService
{
    protected $packageGrpRepo;

    public function __construct(PackageGroupRepository $packageGrpRepo)
    {
        $this->packageGrpRepo = $packageGrpRepo;
    }

    public function getAll($mast_service_id=null, $mast_package_type_id=null, $search = null)
    {
        return $this->packageGrpRepo->all($mast_service_id, $mast_package_type_id, $search);
    }

    public function getByService($mast_service_id=null, $mast_package_type_id=null)
    {
        return $this->packageGrpRepo->getByService($mast_service_id, $mast_package_type_id);
    }

    public function getById($id)
    {
        return $this->packageGrpRepo->findById($id);
    }

    public function store(array $data)
    {
        $data['make_status'] = $data['make_status'] ?? 1;
        $data['sort_order'] = $this->packageGrpRepo->maxSortOrder() + 1;

        return $this->packageGrpRepo->create($data);
    }

    public function update($id, array $data)
    {
        return $this->packageGrpRepo->update($id, $data);
    }

    public function reorder(array $items)
    {
        return $this->packageGrpRepo->reorder($items);
    }

    public function delete($id)
    {
        return $this->packageGrpRepo->delete($id);
    }
}

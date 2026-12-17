<?php

namespace App\Repositories;

use App\Models\MastPackageGroup;

class PackageGroupRepository
{
    public function all($mast_service_id=null, $mast_package_type_id=null, $search = null)
    {
        return MastPackageGroup::select('id','mast_service_id','mast_package_type_id','group_name','mast_color_id','status','sort_order','created_at')->with(['serviceType','packageType','color'])->when($search, fn($q) => $q->where('name', 'like', "%{$search}%"))
            ->when($mast_service_id, fn($q) => $q->where('mast_service_id', $mast_service_id))
            ->when($mast_package_type_id, fn($q) => $q->where('mast_package_type_id', $mast_package_type_id))
            ->orderBy('sort_order', 'asc')
            ->get();
    }

    public function getByService($mast_service_id=null, $mast_package_type_id=null)
    {
        return MastPackageGroup::select('id','mast_service_id','mast_package_type_id','group_name','sort_order')
            ->when($mast_service_id, fn($q) => $q->where('mast_service_id', $mast_service_id))
            ->when($mast_package_type_id, fn($q) => $q->where('mast_package_type_id', $mast_package_type_id))
            ->orderBy('sort_order', 'asc')
            ->get();
    }

    public function findById($id)
    {
        return MastPackageGroup::findOrFail($id);
    }

    public function create(array $data)
    {
        $data['sort_order'] = MastPackageGroup::max('sort_order') + 1;

        return MastPackageGroup::create($data);
    }

    public function update($id, array $data)
    {
        $vehicle = MastPackageGroup::findOrFail($id);
        $vehicle->update($data);

        return $vehicle;
    }

    public function maxSortOrder()
    {
        return MastPackageGroup::max('sort_order');
    }

    public function reorder(array $items)
    {
        foreach ($items as $item) {
            MastPackageGroup::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        return true;
    }

    public function delete($id)
    {
        MastPackageGroup::findOrFail($id)->delete();

        return true;
    }
}

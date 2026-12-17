<?php

namespace App\Repositories;

use App\Models\MastPackageGroup;
use App\Models\MastPackage;

class PackageRepository
{
    public function all($mast_service_id=null, $mast_package_type_id=null, $search = null)
    {
        // return MastPackage::select(
        //     'id',
        //     'mast_service_id',
        //     'mast_package_type_id',
        //     'mast_package_group_id',
        //     'mast_color_id',
        //     'package_name',
        //     'package_price',
        //     'price_tier_status',
        //     'status',
        //     'sort_order',
        //     'created_at'
        // )
        // ->with(['serviceType', 'packageType', 'packageGroup', 'color'])
        // ->when($search, fn($q) => $q->where('package_name', 'like', "%{$search}%"))
        // ->when($mast_service_id, fn($q) => $q->where('mast_service_id', $mast_service_id))
        // ->when($mast_package_type_id, fn($q) => $q->where('mast_package_type_id', $mast_package_type_id))
        // ->orderBy('mast_package_group_id', 'asc')   // Group first
        // ->orderBy('sort_order', 'asc')              // Then sort within group
        // ->paginate($perPage);
        $groups = MastPackageGroup::select('id','mast_service_id','mast_package_type_id','group_name','mast_color_id','status','sort_order')
            ->with(['color',
                'packages' => function ($q) use ($search) {
                    if ($search) {
                        $q->where('package_name', 'like', "%{$search}%");
                    }
                    $q->orderBy('sort_order');
                }
            ])
            ->withCount([
                'packages as packages_count' => function ($q) use ($search) {
                    if ($search) {
                        $q->where('package_name', 'like', "%{$search}%");
                    }
                }
            ])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->where('group_name', 'like', "%{$search}%")
                        ->orWhereHas('packages', function ($packageQuery) use ($search) {
                            $packageQuery->where('package_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($mast_service_id, fn($q) => $q->where('mast_service_id', $mast_service_id))
            ->when($mast_package_type_id, fn($q) => $q->where('mast_package_type_id', $mast_package_type_id))
            ->orderBy('sort_order', 'asc')
            ->get();
        
        $ungroupedPackages = MastPackage::with(['serviceType', 'packageType', 'color'])
                ->when($search, fn($q) => $q->where('package_name', 'like', "%{$search}%"))
                ->when($mast_service_id, fn($q) => $q->where('mast_service_id', $mast_service_id))
                ->when($mast_package_type_id, fn($q) => $q->where('mast_package_type_id', $mast_package_type_id))
                ->where(function ($q) {
                    $q->whereNull('mast_package_group_id')
                    ->orWhere('mast_package_group_id', 0);
                })
                ->orderBy('sort_order')
                ->get();

        if ($ungroupedPackages->isNotEmpty()) {
            $groups->push((object)[
                'id' => 0,
                'mast_service_id' => $mast_service_id,
                'mast_package_type_id' => $mast_package_type_id,
                'group_name' => 'Ungrouped',
                'mast_color_id' => null,
                'status' => 1,
                'sort_order' => 99999,
                'packages_count' => $ungroupedPackages->count(),
                'color' => [
                    "id"=>0,
                    "color_name"=>"Grey",
                    "color_code"=>"#99a1af"
                ],
                'packages' => $ungroupedPackages,
            ]);
        }

        return $groups;
    }

    public function findById($id)
    {
        return MastPackage::select('id','mast_service_id','mast_package_type_id','mast_package_group_id','mast_color_id','package_name','package_price','price_tier_status','status','sort_order','created_at')->with(['serviceType','packageType','packageGroup','color','packagePricingTiers'])->findOrFail($id);
    }

    public function create(array $data)
    {
        $data['sort_order'] = MastPackage::max('sort_order') + 1;

        return MastPackage::create($data);
    }

    public function update($id, array $data)
    {
        $package = MastPackage::findOrFail($id);
        $package->update($data);

        return $package;
    }

    public function maxSortOrder()
    {
        return MastPackage::max('sort_order');
    }

    public function reorder(array $items)
    {
        foreach ($items as $item) {
            MastPackage::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        return true;
    }

    public function delete($id)
    {
        MastPackage::findOrFail($id)->delete();

        return true;
    }
}

<?php

namespace App\Repositories;

use App\Models\MastPricingTier;

class PricingTierRepository
{
    public function all($perPage = 15, $search = null)
    {
        return MastPricingTier::select('id','tier_name','baseline_price','is_baseline','status','sort_order','created_at')->when($search, fn($q) => $q->where('tier_name', 'like', "%{$search}%"))
            ->orderBy('sort_order', 'asc')
            ->paginate($perPage);
    }

    public function findById($id)
    {
        return MastPricingTier::findOrFail($id);
    }

    public function create(array $data)
    {
        $data['baseline_price'] = 0;
        $data['is_baseline'] = 0;
        $data['sort_order'] = MastPricingTier::max('sort_order') + 1;

        return MastPricingTier::create($data);
    }

    public function update($id, array $data)
    {
        $vehicle = MastPricingTier::findOrFail($id);
        $vehicle->update($data);

        return $vehicle;
    }

    public function maxSortOrder()
    {
        return MastPricingTier::max('sort_order');
    }

    public function reorder(array $items)
    {
        foreach ($items as $item) {
            MastPricingTier::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        return true;
    }

    public function delete($id)
    {
        MastPricingTier::findOrFail($id)->delete();

        return true;
    }
}

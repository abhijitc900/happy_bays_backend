<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Http\Requests\StorePricingTierRequest;
use App\Http\Requests\UpdatePricingTierRequest;
use App\Repositories\PricingTierRepository;

class PricingTierController extends BaseController
{
    protected $pricingTierRepo;

    public function __construct(PricingTierRepository $pricingTierRepo)
    {
        $this->pricingTierRepo = $pricingTierRepo;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $this->pricingTierRepo->all($request->input('per_page', 15), $request->input('search'));
        return $this->success($data);
    }

    public function show($id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->pricingTierRepo->findById($id));
    }

    public function store(StorePricingTierRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 1;
        $data['sort_order'] = $this->pricingTierRepo->maxSortOrder() + 1;

        $pricingTiers = $this->pricingTierRepo->create($data);

        return $this->success($pricingTiers, 'Pricing tier created successfully');
    }

    public function update(UpdatePricingTierRequest $request, $id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $updated = $this->pricingTierRepo->update($id, $request->validated());

        return $this->success($updated, 'Pricing tier updated successfully');
    }

    public function reorder(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $request->validate([
            'items'            => 'required|array',
            'items.*.id'       => 'required|integer|exists:mast_pricing_tiers,id',
            'items.*.sort_order' => 'required|integer',
        ]);

        $this->pricingTierRepo->reorder($request->items);

        return $this->success(null, 'Order updated successfully');
    }

    public function destroy($id)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $this->pricingTierRepo->delete($id);

        return $this->success(null, 'Pricing tier deleted successfully');
    }
}

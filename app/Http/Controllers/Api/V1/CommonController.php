<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Models\MastService;
use App\Models\MastPackageType;
use App\Models\MastColors;
use App\Models\MastPricingTier;
use App\Models\MastInvoiceBrand;
use App\Services\TwilioService;

class CommonController extends BaseController
{
    public function services()
    {
        // $user_type = auth()->user()->user_type;
        // $service_ids = auth()->user()->services->pluck('service_id')->toArray();
        // $services = MastService::select('service_id','service_name')->when($user_type === 'C', fn($q) => $q->whereIn('service_id', $service_ids))->where('service_status', 1)->get();
        $services = MastService::select('service_id','service_name')->where('service_status', 1)->get();

        return $this->success($services, 'Master services fetched successfully.');
    }

    public function packageTypes()
    {
        $packageTypes = MastPackageType::select('id', 'name')->where('status', 1)->get();

        return $this->success($packageTypes, 'Master package types fetched successfully.');
    }

    public function colors()
    {
        $colors = MastColors::select('id', 'color_name', 'color_code')->where('status', 1)->get();
        return $this->success($colors, 'Master colors fetched successfully.');
    }

    public function pricingTiers()
    {
        $pricingTiers = MastPricingTier::select('id', 'tier_name', 'baseline_price')->where('status', 1)->where('is_baseline', 0)->orderBy('sort_order')->get();
        return $this->success($pricingTiers, 'Master pricing tiers fetched successfully.');
    }

    public function vehicles()
    {
        $vehicles = \App\Models\MastVehicle::select('make_id', 'make_name')->where('make_status', 1)->orderBy('make_name')->get();
        return $this->success($vehicles, 'Master makes fetched successfully.');
    }

    public function vehicleModels($make_id)
    {
        $vehicles = \App\Models\MastVehicleModel::select('model_id', 'model_make_id', 'model_name')->where('model_make_id', $make_id)->where('model_status', 1)->orderBy('model_name')->get();
        return $this->success($vehicles, 'Master make models fetched successfully.');
    }

    //Testing SMS featurtes
    public function testSMS(Request $request)
    {
        $mobile_number = '+917001921416';
        $message = "Hi Test Customer, thank you for choosing Happy Bays! We hope your recent Happy Bays met your expectations. If you have any feedback or questions, feel free to reply to this message — we'd love to hear from you.";
        $twilio = new TwilioService;
        $response =$twilio->sendSms($mobile_number, $message);
        return $this->success($response, 'SMS sent successfully.');
    }

    //Website API
    public function website_services()
    {
        $services = MastService::without('default_brand')->select('service_id','service_name')->where('service_status', 1)->whereIn('service_id', [1,2])->get();

        $services->transform(function ($service) {
            if( $service->service_id == 1 )
                $service->short_description = "Refresh your vehicle inside and out with our professional detailing packages.";
            else if( $service->service_id == 2 )
            $service->short_description = "Protect your vehicle's paint from rock chips, road debris, and everyday wear.";

            return $service;
        });

        return $this->success($services, 'Services fetched successfully.');
    }

    public function website_packages_by_service($service_id)
    {
        $services_ids[1] = [322,323,325,326];
        $services_ids[2] = [316,336,337,338,339,340];
        if(!in_array($service_id, [1,2])) {
            return $this->error('Invalid service id.');
        }
        $packages = \App\Models\MastPackage::select('id', 'mast_service_id', 'package_name', 'package_price')->where('status', 1)->whereIn('id', $services_ids[$service_id])->orderBy('sort_order')->get();

        return $this->success($packages, 'Packages fetched successfully.');
    }

    public function website_ceremic_coatings($service_id)
    {
        $group_id = $service_id==1?15:12;
        $packages = \App\Models\MastPackage::select('id', 'mast_service_id', 'package_name', 'package_price')->where('status', 1)->where('mast_package_group_id', $group_id)->orderBy('sort_order')->get();

        return $this->success($packages, 'Ceremic coatings fetched successfully.');
    }
}

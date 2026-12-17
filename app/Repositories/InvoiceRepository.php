<?php

namespace App\Repositories;

use App\Models\MastInvoiceBrand;
use App\Models\MastInvoiceBrandDetails;
use App\Models\MastDefaultBrand;

class InvoiceRepository
{
    public function all($perPage = 15, $search = null)
    {
        // return MastInvoiceBrandDetails::select('make_id','make_name','make_status','created_at')->when($search, fn($q) => $q->where('make_name', 'like', "%{$search}%"))
        //     ->orderBy('make_id', 'desc')
        //     ->paginate($perPage);
    }

    public function findById($id)
    {
        return MastInvoiceBrandDetails::findOrFail($id);
    }

    public function create(array $data)
    {
        return MastInvoiceBrandDetails::create($data);
    }

    public function update($id, array $data)
    {
        $vehicle = MastInvoiceBrandDetails::findOrFail($id);
        $vehicle->update($data);

        return $vehicle;
    }

    public function invoiceBrands()
    {
        return MastInvoiceBrand::select('id', 'brand_name', 'brand_logo', 'status')->where('status', 1)->get();
    }

    public function getInvoiceSettings()
    {
        return MastInvoiceBrand::select('id', 'brand_name', 'brand_logo', 'status')->where('status', 1)->with(['brandDetails'])->get();
    }

    public function updateInvoiceSettings($data)
    {
        foreach ($data['brands'] as $item) {
            $invoiceBrand = MastInvoiceBrand::find($item['mast_invoice_brand_id']);
            $invoiceBrand->brandDetails()->updateOrCreate(
                [
                    'mast_invoice_brand_id' => $invoiceBrand->id
                ],
                [
                    'company_name'   => $item['company_name'],
                    'subtitle'       => $item['subtitle'] ?? null,
                    'company_phone'  => $item['company_phone'] ?? null,
                    'company_email'  => $item['company_email'] ?? null,
                    'website'        => $item['website'] ?? null,
                    'header_message' => $item['header_message'] ?? null,
                    'footer_message' => $item['footer_message'] ?? null,
                    'quote_footer_message' => $item['quote_footer_message'] ?? null,
                    'business_address' => $item['business_address'] ?? null,
                    'gst_reg_no'     => $item['gst_reg_no'] ?? null,
                ]
            );
        }

        foreach ($data['default_brands'] as $item) {

            MastDefaultBrand::updateOrCreate(
                [
                    'service_id' => $item['service_id'],
                ],
                [
                    'brand_id' => $item['brand_id'],
                ]
            );
        }
        return true;
    }
}

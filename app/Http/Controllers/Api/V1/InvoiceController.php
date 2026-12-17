<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Repositories\InvoiceRepository;
use Illuminate\Validation\Rule;

class InvoiceController extends BaseController
{
    protected $InvoiceRepo;

    public function __construct(InvoiceRepository $InvoiceRepo)
    {
        $this->InvoiceRepo = $InvoiceRepo;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $this->InvoiceRepo->all($request->input('per_page', 15), $request->input('search'));
        return $this->success($data);
    }

    public function show($id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->InvoiceRepo->findById($id));
    }

    public function store(StoreInvoiceRequest $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $request->validated();
        $data['status'] = $data['status'] ?? 1;
        $data['sort_order'] = $this->InvoiceRepo->maxSortOrder() + 1;

        $Invoices = $this->InvoiceRepo->create($data);

        return $this->success($Invoices, 'Pricing tier created successfully');
    }

    public function update(UpdateInvoiceRequest $request, $id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $updated = $this->InvoiceRepo->update($id, $request->validated());

        return $this->success($updated, 'Pricing tier updated successfully');
    }

    public function getInvoiceSettings()
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $settings = $this->InvoiceRepo->getInvoiceSettings();
        return $this->success($settings);
    }

    public function updateInvoiceSettings(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $request->validate([
            'brands' => 'required|array|min:1',
            'brands.*.mast_invoice_brand_id' => [
                'required',
                'integer',
                Rule::exists('mast_invoice_brands', 'id'),
            ],
            
            'brands.*.company_name' => 'required|string|max:255',
            'brands.*.subtitle' => 'nullable|string|max:255',
            'brands.*.company_phone' => 'nullable|string|max:20',
            'brands.*.company_email' => 'nullable|email:rfc,dns|max:255',
            'brands.*.website' => 'nullable|regex:/^(https?:\/\/)?(www\.)?[a-zA-Z0-9-]+\.[a-zA-Z]{2,}(\.[a-zA-Z]{2,})?(\/.*)?$/|max:255',
            'brands.*.header_message' => 'nullable|string',
            'brands.*.footer_message' => 'nullable|string',
            'brands.*.quote_footer_message' => 'nullable|string',
            'brands.*.business_address' => 'nullable|string|max:500',
            'brands.*.gst_reg_no' => 'nullable|string|max:50',
            'default_brands' => 'required|array|min:1',
            'default_brands.*.brand_id' => [
                    'required',
                    'integer',
                    Rule::exists('mast_invoice_brands', 'id'),
                ],
            'default_brands.*.service_id' => [
                'required',
                'integer',
                Rule::exists('mast_service', 'service_id'),
            ]
        ]);

        $this->InvoiceRepo->updateInvoiceSettings($request->all());

        return $this->success(null, 'Invoice settings updated successfully.');
    }

    public function invoiceBrands()
    {
        $brands = $this->InvoiceRepo->invoiceBrands();
        return $this->success($brands, 'Invoice brands fetched successfully.');
    }
}

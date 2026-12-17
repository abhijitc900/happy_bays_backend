<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use App\Models\MastInvoiceBrand;
use App\Models\MastPricingTier;
use App\Models\MastService;
use App\Models\MastVehicle;
use App\Models\MastVehicleModel;
use App\Models\TransQuote;
use App\Models\TransCustomer;
use App\Services\QuotePricingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;

class QuoteController extends BaseController
{
    public function __construct(private readonly QuotePricingService $pricingService) {}

    public function index(Request $request)
    {
        if ($response = $this->customerForbidden()) {
            return $response;
        }

        $filters = $request->validate([
            'quote_number' => ['nullable', 'string', 'max:50'],
            'quote_date' => ['nullable', 'date'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $quotes = TransQuote::query()
            ->with(['service', 'brand', 'make:make_id,make_name',
                'make_model:model_id,model_name', 'items'])
            ->when($filters['quote_number'] ?? null, fn ($query, $number) => $query->where('quote_number', 'like', "%{$number}%"))
            ->when($filters['quote_date'] ?? null, fn ($query, $date) => $query->whereDate('quote_date', $date))
            ->when($filters['customer_name'] ?? null, fn ($query, $name) => $query->where('customer_name', 'like', "%{$name}%"))
            ->when($filters['customer_phone'] ?? null, fn ($query, $phone) => $query->where('customer_phone', 'like', "%{$phone}%"))
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? 15);

        return $this->success($quotes);
    }

    public function findbyPhone($phone)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $phoneUtil = PhoneNumberUtil::getInstance();
        $phoneNumber  = $phoneUtil->parse($phone, 'CA');
        $phone = $phoneUtil->format(
                        $phoneNumber,
                        PhoneNumberFormat::E164
                    );
        $data = TransQuote::select('customer_id', 'customer_email', 'customer_name', 'customer_phone')->where('customer_phone', $phone)->orderBy('id','desc')->get();
        if($data->isEmpty()){
            $data = TransCustomer::select('customer_id', 'customer_email', 'customer_name', 'customer_phone', 'customer_notes', 'highlight_comment')->where('customer_phone', $phone)->whereNull('exist_same_address_id')->orderBy('customer_id','desc')->get();
        }

        return $this->success($data);
    }

    public function store(Request $request)
    {
        if ($response = $this->customerForbidden()) {
            return $response;
        }

        $data = $this->validateQuote($request);
        $quote = DB::transaction(fn () => $this->persistQuote($data));

        return $this->success($quote, 'Quote created successfully');
    }

    public function show(TransQuote $quote)
    {
        if ($response = $this->customerForbidden()) {
            return $response;
        }

        return $this->success($quote->load(['service', 'brand:id,brand_name,brand_logo', 'items','employee:emp_id,emp_fname,emp_lname']));
    }

    public function update(Request $request, TransQuote $quote)
    {
        if ($response = $this->customerForbidden()) {
            return $response;
        }

        $data = $this->validateQuote($request);
        $updated = DB::transaction(function () use ($data, $quote) {
            $quote->items()->delete();

            return $this->persistQuote($data, $quote);
        });

        return $this->success($updated, 'Quote updated successfully');
    }

    public function destroy(TransQuote $quote)
    {
        if (auth()->user()->user_type !== 'A') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }

        $quote->delete();

        return $this->success(null, 'Quote deleted successfully');
    }

    public function nextNumber()
    {
        if ($response = $this->customerForbidden()) {
            return $response;
        }

        return $this->success([
            'quote_number' => $this->nextQuoteNumber(),
        ]);
    }

    private function validateQuote(Request $request): array
    {
        $data = $request->validate([
            'quote_date' => ['required', 'date'],
            'customer_id' => ['nullable', 'integer', 'exists:trans_invoice_customer_details,customer_id'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:40'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'service_id' => ['required', 'integer', 'exists:mast_service,service_id'],
            'brand_id' => ['nullable', 'integer', 'exists:mast_invoice_brands,id'],
            'vehicle_year' => ['nullable', 'integer', 'between:1886,2100'],
            'make_id' => ['nullable', 'integer', 'exists:mast_make,make_id'],
            'model_id' => ['nullable', 'integer', 'exists:mast_model,model_id'],
            'license_plate' => ['nullable', 'string', 'max:50'],
            'pricing_tier_id' => ['nullable', 'integer', 'exists:mast_pricing_tiers,id'],
            'pricing_tier_name' => ['nullable', 'string', 'max:100'],
            'items' => ['nullable', 'array'],
            'items.*.package_id' => [
                'nullable',
                'integer',
                Rule::exists('mast_packages', 'id')->whereNull('deleted_at'),
            ],
            'items.*.package_type' => ['required', Rule::in(['base', 'addon', 'custom'])],
            'items.*.package_name' => ['required', 'string', 'max:150'],
            'items.*.unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.pricing_tier_id' => ['nullable', 'integer', 'exists:mast_pricing_tiers,id'],
            'items.*.pricing_tier_name' => ['nullable', 'string', 'max:100'],
            'items.*.pricing_tier_price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'discount_type' => ['required', Rule::in(['percentage', 'fixed'])],
            'discount_value' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'gst_percent' => ['sometimes', 'numeric', 'decimal:0,2', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $data['gst_percent'] = $data['gst_percent'] ?? 5;
        $data['pricing'] = $this->pricingService->calculate(
            $data['items'],
            $data['discount_type'],
            (float) $data['discount_value'],
            (float) $data['gst_percent'],
        );

        return $data;
    }

    private function persistQuote(array $data, ?TransQuote $quote = null): TransQuote
    {
        $service = MastService::findOrFail($data['service_id']);
        $brand = isset($data['brand_id']) ? MastInvoiceBrand::find($data['brand_id']) : null;
        $make = isset($data['make_id']) ? MastVehicle::withTrashed()->find($data['make_id']) : null;
        $model = isset($data['model_id']) ? MastVehicleModel::withTrashed()->find($data['model_id']) : null;
        $tier = isset($data['pricing_tier_id']) ? MastPricingTier::withTrashed()->find($data['pricing_tier_id']) : null;
        $pricing = $data['pricing'];

        $quote ??= new TransQuote;
        $quote->fill([
            'quote_date' => $data['quote_date'],
            'customer_id' => $data['customer_id'] ?? null,
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_email' => $data['customer_email'] ?? null,
            'service_id' => $service->service_id,
            'service_name' => $service->service_name,
            'mast_invoice_brand_id' => $brand?->id,
            'vehicle_year' => $data['vehicle_year'] ?? null,
            'make_id' => $make?->make_id,
            'model_id' => $model?->model_id,
            'license_plate' => $data['license_plate'] ?? null,
            'pricing_tier_id' => $tier?->id,
            'discount_type' => $data['discount_type'],
            'discount_value' => $data['discount_value'],
            'discount_amount' => $pricing['discount_amount'],
            'subtotal' => $pricing['subtotal'],
            'gst_percent' => $data['gst_percent'],
            'gst_amount' => $pricing['gst_amount'],
            'total' => $pricing['total'],
            'notes' => $data['notes'] ?? null,
            'modified_by' => auth()->id(),
        ]);
        if (! $quote->exists) {
            $quote->created_by = auth()->id();
        }
        if (! $quote->quote_number) {
            $quote->quote_number = $this->nextQuoteNumber();
        }

        $quote->save();

        $quote->items()->createMany($pricing['items']);

        return $quote->load(['service', 'brand', 'items']);
    }

    private function nextQuoteNumber(): string
    {
        $maxNumber = DB::table('trans_quotes')
            ->where('quote_number', 'like', 'Q-%')
            ->selectRaw('MAX(CAST(SUBSTR(quote_number, 3) AS DECIMAL(20, 0))) as max_number')
            ->value('max_number');

        return 'Q-'.(((int) $maxNumber ?: 1000) + 1);
    }

    private function customerForbidden()
    {
        if (auth()->user()->user_type === 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }

        return null;
    }
}

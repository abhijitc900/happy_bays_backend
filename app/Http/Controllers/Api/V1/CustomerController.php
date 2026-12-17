<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Http\Requests\StorePricingTierRequest;
use App\Http\Requests\UpdatePricingTierRequest;
use App\Repositories\CustomerRepository;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\PhoneNumberFormat;
use Auth;

class CustomerController extends BaseController
{
    protected $customerRepo;

    public function __construct(CustomerRepository $customerRepo)
    {
        $this->customerRepo = $customerRepo;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $this->customerRepo->all($request->input('per_page', 15), $request->input('search'));
        return $this->success($data);
    }

    public function show($id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->customerRepo->findById($id));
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
        return $this->success($this->customerRepo->findbyPhone($phone));
    }

    public function getAppointments($customer_id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }

        return $this->success($this->customerRepo->findAppointment($customer_id));
    }

    public function update(Request $request, $id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $request->only(['customer_name', 'customer_phone', 'customer_email']);
        return $this->success($this->customerRepo->update($id, $data));
    }

    public function updateNotes(Request $request, $id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $request->only(['customer_notes', 'highlight_comment']);
        $data['customer_note_updated_by'] = Auth::id();
        $data['customer_note_updated_at'] = date('Y-m-d H:i:s');
        
        return $this->success($this->customerRepo->update($id, $data));
    }
}

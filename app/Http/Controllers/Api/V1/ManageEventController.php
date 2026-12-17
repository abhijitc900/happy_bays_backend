<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseController;
use Illuminate\Http\Request;
use App\Repositories\ManageEventRepository;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class ManageEventController extends BaseController
{
    protected $manageEventRepo;

    public function __construct(ManageEventRepository $manageEventRepo)
    {
        $this->manageEventRepo = $manageEventRepo;
    }

    public function index(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $data = $this->manageEventRepo->all($request->input('month'), $request->input('year'), $request->input('service_id'));
        return $this->success($data);
    }

    public function show($id)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        return $this->success($this->manageEventRepo->findById($id));
    }

    public function update(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $validator = Validator::make($request->all(), [
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer',
            'service_id' => 'required|exists:mast_service,service_id',
            'day' => 'required|integer|between:1,31',
            'no_of_events' => 'required|integer|min:0',
        ]);

        $selectedDate = Carbon::create(
            $request->year,
            $request->month,
            $request->day
        )->toDateString();

        $request->merge([
            'selected_date' => $selectedDate,
        ]);

        // $validator->after(function ($validator) use ($request) {

        //     if (Carbon::parse($request->selected_date)->lt(today())) {
        //         $validator->errors()->add(
        //             'day',
        //             'The selected date cannot be in the past.'
        //         );
        //     }
        // });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $updated = $this->manageEventRepo->update($request->all());

        return $this->success($updated, 'Event updated successfully');
    }

    public function updateMultiple(Request $request)
    {
        if (auth()->user()->user_type == 'C') {
            return $this->error(self::UNAUTHORIZED_MESSAGE, 403);
        }
        $validator = Validator::make($request->all(), [
            'month' => 'required|integer|between:1,12',
            'year' => 'required|integer',
            'service_id' => 'required|exists:mast_service,service_id',
            'no_of_events' => 'required|integer|min:0',
            'days' => 'required|array|min:1',
            'days.*' => [
                'required',
                Rule::in([
                    'Monday',
                    'Tuesday',
                    'Wednesday',
                    'Thursday',
                    'Friday',
                    'Saturday',
                    'Sunday',
                ]),
            ],
        ]);

        // $validator->after(function ($validator) use ($request) {
        //     $today = Carbon::today();
        //     // Year validation
        //     if ($request->year < $today->year) {
        //         $validator->errors()->add('year', 'The selected year cannot be in the past.');
        //         return;
        //     }
        //     // Month validation
        //     if (
        //         $request->year == $today->year &&
        //         $request->month < $today->month
        //     ) {
        //         $validator->errors()->add('month', 'The selected month cannot be in the past.');
        //     }
        // });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $updated = $this->manageEventRepo->updateMultiple($request->all());

        return $this->success($updated, 'Event updated successfully');
    }
}

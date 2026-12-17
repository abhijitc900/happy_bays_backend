<?php

namespace App\Repositories;

use App\Models\MastPackageGroup;
use App\Models\MastPackage;
use App\Models\TransAppointment;
use App\Models\TransAppointmentPackage;
use App\Models\TransAppointmentRequest;
use App\Models\TransCustomer;
use App\Models\TransInvoice;
use App\Models\TransInvoicePackage;
use App\Models\MessageTemplate;
use App\Models\MastInvoiceBrand;
use App\Models\MastInvoiceBrandDetails;
use App\Models\TransAppointmentMessage;
use App\Models\TransAppointmentReview;
use App\Models\TransAppointmentFeedback;
use App\Models\TransWorkOrder;
use App\Models\MastEventManager;
use App\Models\PackagePricingTier;
use Carbon\Carbon;
use DB;
use Auth;
use Illuminate\Support\Facades\Crypt;
use App\Mail\BookingConfirmation;
use App\Mail\WorkOrder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Services\TwilioService;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Validation\ValidationException;

class AppointmentRepository
{
    public function all($month = null, $year = null)
    {
        $month = (int) ($month ?: Carbon::now()->month);
        $year  = (int) ($year ?: Carbon::now()->year);

        $startDate = Carbon::create($year, $month, 1)->startOfMonth();
        $endDate   = Carbon::create($year, $month, 1)->endOfMonth();

        $user = auth()->user();
        $user_type = $user->user_type;
        $emp_id = $user_type == 'E' ? $user->emp_id : '';

        $service_ids = $user->services->pluck('service_id')->toArray();

        // Fetch appointments
        $appointments = TransAppointment::select(
            'appt_id',
            'appt_customer_id',
            'appt_service_id',
            'appt_emp_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time',
            'appt_status'
        )
            ->with([
                'customer:customer_id,customer_name',
            ])
            ->whereBetween('appointment_date', [
                $startDate->toDateString(),
                $endDate->toDateString(),
            ])
            ->where('approve_status', 1)
            // Uncomment if employee users should see only their appointments.
            // ->when($emp_id, function ($q) use ($emp_id) {
            //     return $q->where('appt_emp_id', $emp_id);
            // })
            ->when($user_type === 'C', function ($q) use ($service_ids) {
                return $q->whereIn('appt_service_id', $service_ids);
            })
            ->orderBy('appointment_date')
            ->orderBy('appointment_drop_time')
            ->get()
            ->each(function ($item) use ($user_type) {
                if ($user_type === 'C' && $item->customer) {
                    $item->customer->customer_name = explode(
                        ' ',
                        $item->customer->customer_name,
                        2
                    )[0];
                }
            })
            ->groupBy(function ($item) {
                return Carbon::parse($item->appointment_date)->toDateString();
            });

        // Generate every date in the selected month.
        // This ensures services appear even when manage_events is empty.
        $dates = collect();
        $currentDate = $startDate->copy();

        while ($currentDate->lte($endDate)) {
            $dates->push($currentDate->toDateString());
            $currentDate->addDay();
        }

        // Build a date subquery using UNION ALL.
        $dateQueries = $dates->map(function ($date) {
            return DB::query()->selectRaw('? as date', [$date]);
        });

        $dateQuery = $dateQueries->shift();

        foreach ($dateQueries as $query) {
            $dateQuery->unionAll($query);
        }

        // Fetch services and appointment counts for every date.
        $serviceCounts = DB::table('mast_service as s')
            ->when($user_type === 'C', function ($q) use ($service_ids) {
                return $q->whereIn('s.service_id', $service_ids);
            })
            ->crossJoinSub($dateQuery, 'dates')
            ->leftJoin('manage_events as em', function ($join) {
                $join->on('em.service_id', '=', 's.service_id')
                    ->on('em.date', '=', 'dates.date');
            })
            ->leftJoin('trans_appointment as a', function ($join) {
                $join->on('a.appointment_date', '=', 'dates.date')
                    ->on('a.appt_service_id', '=', 's.service_id')
                    ->whereNull('a.deleted_at')
                    ->where('a.approve_status', 1);
            })
            ->select(
                'dates.date',
                's.service_id',
                's.service_name',
                DB::raw('COALESCE(MAX(em.no_of_events), 0) as max_appointments'),
                DB::raw('COUNT(DISTINCT a.appt_id) as booked_appointments')
            )
            ->groupBy(
                'dates.date',
                's.service_id',
                's.service_name'
            )
            ->orderBy('dates.date')
            ->get()
            ->groupBy('date');

        // Merge appointment dates and service dates.
        $allDates = collect($appointments->keys())
            ->merge($serviceCounts->keys())
            ->unique()
            ->sort();

        $result = [];

        foreach ($allDates as $date) {
            $result[$date] = [
                'appointments' => $appointments
                    ->get($date, collect())
                    ->values(),

                'services' => $serviceCounts
                    ->get($date, collect())
                    ->map(function ($item) {
                        return [
                            'service_id' => $item->service_id,
                            'service_name' => $item->service_name,
                            'max_appointments' => (int) $item->max_appointments,
                            'booked_appointments' => (int) $item->booked_appointments,
                        ];
                    })
                    ->values(),
            ];
        }

        return $result;
    }

    public function getDailyBrief(string $date): array
    {
        $user = auth()->user();
        $serviceIds = $user->user_type === 'C'
            ? $user->services->pluck('service_id')->all()
            : [];

        $appointments = TransAppointment::query()
            ->select(
                'appt_id',
                'appointment_code',
                'appt_customer_id',
                'appt_service_id',
                'appt_emp_id',
                'appointment_date',
                'appointment_drop_time',
                'appointment_pickup_time',
                'appt_car_year',
                'appt_make_id',
                'appt_model_id',
                'appt_status',
                'comment',
                'customer_notes',
                'highlight_comment',
                'show_note',
                'updated_at'
            )
            ->with([
                'customer:customer_id,customer_name,customer_notes,highlight_comment,updated_at',
                'service:service_id,service_name',
                'make:make_id,make_name',
                'make_model:model_id,model_name',
                'employee:emp_id,emp_fname,emp_lname',
                'status:id,name,color_code',
            ])
            ->whereDate('appointment_date', $date)
            ->where('approve_status', 1)
            ->where(function ($query) {
                $query->where(function ($query) {
                    $query->whereNotNull('comment')
                        ->whereRaw("TRIM(comment) <> ''");
                })->orWhere(function ($query) {
                    $query->whereNotNull('customer_notes')
                        ->whereRaw("TRIM(customer_notes) <> ''");
                })->orWhereHas('customer', function ($query) {
                    $query->whereNotNull('customer_notes')
                        ->whereRaw("TRIM(customer_notes) <> ''");
                });
            })
            ->when(
                $user->user_type === 'C',
                fn ($query) => $query->whereIn('appt_service_id', $serviceIds)
            )
            ->orderBy('appointment_drop_time')
            ->get()
            ->map(function (TransAppointment $appointment): array {
                $customerNote = $appointment->customer?->customer_notes;
                $customerNoteIsCarriedForward = filled($customerNote);

                if (! $customerNoteIsCarriedForward) {
                    $customerNote = $appointment->customer_notes;
                }

                $notes = [];
                if (filled($customerNote)) {
                    $notes[] = [
                        'type' => 'customer',
                        'text' => $customerNote,
                        // 'carries_forward' => $customerNoteIsCarriedForward,
                        // 'highlighted' => (bool) (
                        //     $customerNoteIsCarriedForward
                        //         ? $appointment->customer?->highlight_comment
                        //         : $appointment->highlight_comment
                        // ),
                        'is_highlighted' => (bool) $appointment->highlight_comment,
                        'updated_at' => $customerNoteIsCarriedForward
                            ? $appointment->customer?->updated_at
                            : $appointment->updated_at,
                    ];
                }

                if (filled($appointment->comment)) {
                    $notes[] = [
                        'type' => 'appointment',
                        'text' => $appointment->comment,
                        // 'carries_forward' => false,
                        'is_highlighted' => (bool) $appointment->show_note,
                        'updated_at' => $appointment->updated_at,
                    ];
                }

                return [
                    'appointment_id' => $appointment->appt_id,
                    'appointment_code' => $appointment->appointment_code,
                    'appointment_date' => $appointment->appointment_date,
                    'drop_off_time' => $appointment->appointment_drop_time,
                    'pick_up_time' => $appointment->appointment_pickup_time,
                    'customer' => [
                        'customer_id' => $appointment->customer?->customer_id,
                        'name' => $appointment->customer?->customer_name,
                    ],
                    'service' => [
                        'service_id' => $appointment->service?->service_id,
                        'name' => $appointment->service?->service_name,
                    ],
                    'vehicle' => [
                        'year' => $appointment->appt_car_year,
                        'make' => $appointment->make?->make_name,
                        'model' => $appointment->make_model?->model_name,
                    ],
                    'updated_by' => $appointment->employee
                        ? trim($appointment->employee->emp_fname . ' ' . $appointment->employee->emp_lname)
                        : '',
                    // 'status' => $appointment->status,                   
                    'notes' => $notes,
                ];
            });

        $customerNotesCount = $appointments->sum(
            fn (array $appointment) => collect($appointment['notes'])
                ->where('type', 'customer')
                ->count()
        );
        $totalNotesCount = $appointments->sum(
            fn (array $appointment) => count($appointment['notes'])
        );

        return [
            'date' => $date,
            'summary' => [
                'total_appointments' => $appointments->count(),
                'appointments_with_notes' => $appointments
                    ->filter(fn (array $appointment) => count($appointment['notes']) > 0)
                    ->count(),
                'total_notes' => $totalNotesCount,
                'customer_notes' => $customerNotesCount,
            ],
            'appointments' => $appointments->values(),
        ];
    }

    public function getAllByDate($date, $service_id, $search)
    {
        $user_type = auth()->user()->user_type;

        $service_ids = auth()->user()->services->pluck('service_id')->toArray();

        $date = Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');

        $serviceCounts = DB::table('mast_service as s')
            ->leftJoin('manage_events as em', function ($join) use ($date) {
                $join->on('s.service_id', '=', 'em.service_id')
                    ->whereDate('em.date', $date);
            })
            ->leftJoin('trans_appointment as a', function ($join) use ($date) {
                $join->on('a.appt_service_id', '=', 's.service_id')
                    ->whereDate('a.appointment_date', $date)
                    ->where('a.approve_status', 1)
                    ->whereNull('a.deleted_at');
            })
            ->select(
                DB::raw("'{$date}' as date"),
                's.service_id',
                's.service_name',
                DB::raw('COALESCE(MAX(em.no_of_events),0) as max_appointments'),
                DB::raw('COUNT(a.appt_id) as booked_appointments')
            )
            ->groupBy(
                's.service_id',
                's.service_name'
            )
            ->orderBy('s.service_name')
            ->get();


        $appointments = TransAppointment::select([
                'appt_id',
                'appointment_code',
                'appt_customer_id',
                'appt_service_id',
                'appt_car_year',
                'appt_make_id',
                'appt_model_id',
                'appt_emp_id',
                'appointment_date',
                'appointment_pickup_time',
                'appointment_drop_time',
                'appt_status',
                'appt_shop_status',
                'comment',
                'show_note'
            ])
            ->with([
                'customer:customer_id,customer_name,customer_phone,customer_email,customer_notes,highlight_comment',
                'status:id,name,color_code',
                'make:make_id,make_name',
                'make_model:model_id,model_name',
                'appointmentPackages:appt_package_id,appointment_id,package_id,pck_name',
                'work_order:appointment_id,work_order_id,link,status'
            ])
            ->when($search, function ($q) use ($search) {

                $q->where(function ($query) use ($search) {

                    $query->where('appointment_code','LIKE',"%{$search}%")
                    ->orWhereHas('customer',function($customer) use($search){

                        $customer->where('customer_name','LIKE',"%{$search}%")
                        ->orWhere('customer_phone','LIKE',"%{$search}%")
                        ->orWhere('customer_email','LIKE',"%{$search}%");

                    });

                });

            })
            ->when($service_id,function($q) use($service_id){

                $q->where('appt_service_id',$service_id);

            })
            ->when($user_type === 'C',function($q) use($service_ids){

                $q->whereIn('appt_service_id',$service_ids);

            })
            ->where('approve_status',1)
            ->whereDate('appointment_date',$date)
            ->orderBy('appointment_pickup_time')
            ->get();


        $appointments->each(function($item) use($user_type){

            if($user_type === 'C' && $item->customer){

                $item->customer->customer_name =
                    explode(' ',$item->customer->customer_name,2)[0];

                $item->customer->customer_phone = '';

            }

        });


        return [
            'services'=>$serviceCounts->map(function($item){

                return [
                    'service_id'=>$item->service_id,
                    'service_name'=>$item->service_name,
                    'max_appointments'=>(int)$item->max_appointments,
                    'booked_appointments'=>(int)$item->booked_appointments,
                ];

            })->values(),

            'appointments'=>$appointments->groupBy('appointment_date')
                ->get($date,collect())
                ->values()
        ];
    }

    public function getAllByDate_old($date, $service_id, $search)
    {
        $user_type = auth()->user()->user_type;
        $emp_id = $user_type=='E'?auth()->user()->emp_id:'';
        $service_ids = auth()->user()->services->pluck('service_id')->toArray();
        $date = Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');
        $serviceCounts = DB::table('mast_service as s')
            // ->when($user_type === 'C', function ($q) use ($service_ids) {
            //     $q->whereIn('s.service_id', $service_ids);
            // })
            ->leftJoin('manage_events as em', function ($join) use ($date) {
                $join->on('s.service_id', '=', 'em.service_id')->whereDate('em.date', $date);
            })
            ->leftJoin('trans_appointment as a', function ($join) use ($date) {
                $join->on('a.appt_service_id', '=', 's.service_id')
                    ->whereDate('a.appointment_date', $date)
                    ->where('approve_status', 1)
                    ->whereNull('a.deleted_at');

                // if ($emp_id) {
                //     $join->where('a.appt_emp_id', $emp_id);
                // }
            })
            ->select(
                DB::raw("'" . $date . "' as date"),
                's.service_id',
                's.service_name',
                DB::raw('COALESCE(em.no_of_events, 0) as max_appointments'),
                DB::raw('COUNT(a.appt_id) as booked_appointments')
            )
            ->groupBy(
                's.service_id',
                's.service_name',
                'em.no_of_events'
            )
            ->orderBy('s.service_name')
            ->get()
            ->groupBy('date');
               
            $appointments = TransAppointment::select(
                'appt_id',
                'appointment_code',
                'appt_customer_id',
                'appt_service_id',
                'appt_car_year',
                'appt_make_id',
                'appt_model_id',
                'appt_emp_id',
                'appointment_date',
                'appointment_pickup_time',
                'appointment_drop_time',
                'appt_status',
                'appt_shop_status',
                'comment'
            )
            ->with([
                'customer:customer_id,customer_name,customer_phone',
                'status:id,name,color_code',
                'make:make_id,make_name',
                'make_model:model_id,model_name',
                'appointmentPackages:appt_package_id,appointment_id,package_id,pck_name',
                'work_order:appointment_id,work_order_id,link,status'
            ])
            ->when($search, function ($q, $search) {
                return $q->where(function ($q) use ($search) {
                    $q->whereHas('customer', function ($q) use ($search) {
                        $q->where('customer_name', 'LIKE', "%{$search}%")
                        ->orWhere('customer_phone', 'LIKE', "%{$search}%")
                        ->orWhere('customer_email', 'LIKE', "%{$search}%");
                    })
                    ->orWhere('appointment_code', 'LIKE', "%{$search}%");
                });
            })
            ->when($service_id, function ($q, $service_id) {
                return $q->where('appt_service_id', $service_id);
            })
            ->when($user_type === 'C', function ($q) use ($service_ids) {
                $q->whereIn('appt_service_id', $service_ids);
            })
            // ->when($emp_id, function ($q, $emp_id) {
            //     return $q->where('appt_emp_id', $emp_id);
            // })
            ->where('approve_status', 1)
            ->whereDate('appointment_date', $date)
            ->withExists('invoice')
            ->orderBy('appointment_date')
            ->orderBy('appointment_pickup_time')
            ->get()
            ->each(function ($item) use ($user_type) {
                if ($user_type === 'C' && $item->customer) {
                    $item->customer->customer_name = explode(' ', $item->customer->customer_name, 2)[0];
                    $item->customer->customer_phone = '';
                }
            })
            ->groupBy(function ($item) {
                return $item->appointment_date;
            });
        

        $result = [
            'services' => $serviceCounts->get($date, collect())->map(function ($item) {
                return [
                    'service_id' => $item->service_id,
                    'service_name' => $item->service_name,
                    'max_appointments' => (int) $item->max_appointments,
                    'booked_appointments' => (int) $item->booked_appointments,
                ];
            })->values(),
            'appointments' => $appointments->get($date, collect())->values(),
        ];

        return $result;
    }

    public function getAllRequest($perPage)
    {
        $results = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'mast_invoice_brand_id',
            'appt_emp_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time',
            'comment',
            'appt_status',
            'approve_status',
            'created_at'
        )
        ->with([
            'customer:customer_id,customer_name,customer_email,customer_phone',
            'status:id,name,color_code',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'appointmentPackages:appt_package_id,appointment_id,package_id,pck_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('source', '!=', 'Platform')
        ->orderBy('approve_status', 'asc')
        ->orderBy('appointment_date', 'desc')        
        ->paginate($perPage);

        $results->getCollection()->transform(function ($item) {
            $item->created_ago = Carbon::parse($item->created_at)->diffForHumans();
            return $item;
        });

        return $results;
    }

    public function getAllWebsiteAppointmentRequests($perPage)
    {
        $results = TransAppointmentRequest::with(['service'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        $packageIds = $results->getCollection()
            ->flatMap(function ($item) {
                return collect(['base_packages', 'coating_packages'])
                    ->flatMap(fn (string $key) => collect(data_get($item->request_data, $key, []))->pluck('mast_package_id'));
            })
            ->filter()
            ->unique()
            ->values();

        $packageNames = $packageIds->isEmpty()
            ? collect()
            : MastPackage::whereIn('id', $packageIds)->pluck('package_name', 'id');

        $results->getCollection()->transform(function ($item) use ($packageNames) {
            $item->created_ago = Carbon::parse($item->created_at)->diffForHumans();
            $requestData = $item->request_data ?? [];
            foreach (['base_packages', 'coating_packages'] as $key) {
                if (! isset($requestData[$key])) {
                    continue;
                }

                $requestData[$key] = collect($requestData[$key])
                    ->map(function ($package) use ($packageNames) {
                        $packageId = data_get($package, 'mast_package_id');
                        if ($packageId && $packageNames->has((int) $packageId)) {
                            $package['package_name'] = $packageNames->get((int) $packageId);
                        }

                        return $package;
                    })
                    ->all();
            }

            if (isset($requestData['base_packages']) || isset($requestData['coating_packages'])) {
                $item->request_data = $requestData;
            }

            return $item;
        });

        return $results;
    }

    public function getWebsiteAppointmentRequestById(int $id): TransAppointmentRequest
    {
        $request = TransAppointmentRequest::with(['service'])->findOrFail($id);
        $requestData = $request->request_data ?? [];
        $packageIds = collect(['base_packages', 'coating_packages'])
            ->flatMap(fn (string $key) => collect(data_get($requestData, $key, []))->pluck('mast_package_id'))
            ->filter()
            ->unique()
            ->values();
        $packageNames = $packageIds->isEmpty()
            ? collect()
            : MastPackage::whereIn('id', $packageIds)->pluck('package_name', 'id');

        foreach (['base_packages', 'coating_packages'] as $key) {
            if (! isset($requestData[$key])) {
                continue;
            }

            $requestData[$key] = collect($requestData[$key])
                ->map(function ($package) use ($packageNames) {
                    $packageId = data_get($package, 'mast_package_id');
                    if ($packageId && $packageNames->has((int) $packageId)) {
                        $package['package_name'] = $packageNames->get((int) $packageId);
                    }

                    return $package;
                })
                ->all();
        }

        $request->request_data = $requestData;

        return $request;
    }

    public function deleteWebsiteAppointmentRequest(int $id): void
    {
        TransAppointmentRequest::findOrFail($id)->delete();
    }

    public function getAllRequestCount()
    {
        // $data = TransAppointment::select('id')->where('source', '!=', 'Platform')->where('approve_status', 0)->count();
        $data = TransAppointmentRequest::select('id')->where('approve_status', 0)->count();

        return ['count' => $data];
    }

    public function findById($id)
    {
        $user_type = auth()->user()->user_type;
        $emp_id = $user_type=='E'?auth()->user()->emp_id:'';
        $service_ids = auth()->user()->services->pluck('service_id')->toArray();
        
        $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'appt_emp_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appt_tier_type',
            'mast_price_tier_id',
            'mast_invoice_brand_id',
            'comment',
            'appt_status',
            'appt_status',
            'appt_shop_status',
            'is_send_message',
            'show_note',
            'work_order_notes',
            'created_at',
            'updated_at'
        )
        ->with([
            'service:service_id,service_name',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'price_tier:id,tier_name',
            'customer:customer_id,customer_name,customer_email,customer_phone,customer_notes,highlight_comment',
            'base_packages:appointment_id,package_id,pck_type,pck_name,pck_cost,price_tier_status',
            'addon_packages:appointment_id,package_id,pck_type,pck_name,pck_cost,price_tier_status',
            'custom_packages:appointment_id,package_id,pck_type,pck_name,pck_cost,price_tier_status',
            'upgrade_packages:appointment_id,pricing_tier_id,pricing_tier_name,pricing_tier_price',
            'booked_by:emp_id,emp_fname,emp_lname',
            'work_order:appointment_id,work_order_id,link,status',
            'employee:emp_id,emp_fname,emp_lname'
        ])
        ->withAggregate(
            'appointmentPackages as appointment_packages_sum_pck_cost',
            DB::raw('pck_cost + COALESCE(pricing_tier_price, 0)'),
            'sum'
        )
        ->withExists('invoice')
        ->where('appt_id', $id)
        ->first();

        $lastInvoiceCode = TransInvoice::max('invoice_code');
        $appointment->last_invoice_code = $lastInvoiceCode;
        $appointment->next_invoice_code = $lastInvoiceCode + 1;
        $appointment->appointment_packages_sum_pck_cost = round(
            (float) ($appointment->appointment_packages_sum_pck_cost ?? 0),
            2
        );

        $appointment->customers_by_phone = collect();
        if (filled($appointment->customer?->customer_phone)) {
            $appointment->customers_by_phone = TransCustomer::query()
                ->select('customer_id', 'customer_name', 'customer_email', 'customer_phone', 'customer_notes', 'highlight_comment')
                ->with(['last_appointment'])
                ->where('customer_phone', $appointment->customer->customer_phone)
                ->orderByDesc('customer_id')
                ->get()
                ->map(function (TransCustomer $customer) use ($appointment, $user_type) {
                    $customer->is_selected = (int) $customer->customer_id === (int) $appointment->appt_customer_id;

                    if ($user_type === 'C') {
                        $customer->customer_name = explode(' ', $customer->customer_name, 2)[0];
                        $customer->customer_email = '';
                        $customer->customer_phone = '';
                    }

                    return $customer;
                });
        }

        if (auth()->user()->user_type === 'C' && $appointment?->customer) {
            $appointment->customer->customer_name = explode(' ', $appointment->customer->customer_name, 2)[0];
            $appointment->customer->customer_email = '';
            $appointment->customer->customer_phone = '';
            $appointment->base_packages->each(fn($pkg) => $pkg->pck_cost = 0);
            $appointment->addon_packages->each(fn($pkg) => $pkg->pck_cost = 0);
            $appointment->custom_packages->each(fn($pkg) => $pkg->pck_cost = 0);
            $appointment->appointment_packages_sum_pck_cost = 0.00;
        }

        if($appointment->appointment_pickup_time=='00:00:00'){
            $appointment->appointment_pickup_time = null;
        }
        $appointment->last_updated_by = '';
        if(!empty($appointment->employee) && !empty($appointment->customer)){
            if($appointment->customer->updated_at){
                $appointment->last_updated_by = 'Last updated by '.$appointment->employee?->emp_fname.' '.$appointment->employee?->emp_lname.'. '.Carbon::parse($appointment->customer->updated_at)->format('M d, Y, g:i a');
            }
        }

        return $appointment;
    }

    public function create(array $data)
    {
        return DB::transaction(function () use ($data) {
            $websiteRequest = null;
            if (! empty($data['appointment_request_id'])) {
                $websiteRequest = TransAppointmentRequest::query()
                    ->lockForUpdate()
                    ->find($data['appointment_request_id']);

                if (
                    ! $websiteRequest
                    || $websiteRequest->appointment_id !== null
                    || (int) $websiteRequest->approve_status !== 0
                ) {
                    throw ValidationException::withMessages([
                        'appointment_request_id' => ['This website appointment request has already been processed.'],
                    ]);
                }
            }

            $customer = TransCustomer::where('customer_phone', $data['customer_phone'])
                ->whereRaw('LOWER(customer_name) = LOWER(?)', [$data['customer_name']])
                ->first() ?? new TransCustomer();

            $customer->fill([
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'],
                'customer_name'  => $data['customer_name'],
                'customer_notes' => $data['customer_notes'] ?? null,
                'highlight_comment' => $data['highlight_comment'] ?? 0,
            ])->save();

            $appointment = TransAppointment::create([
                'appt_customer_id'        => $customer->customer_id,
                'appt_service_id'         => $data['appt_service_id'],
                'mast_invoice_brand_id'   => $data['mast_invoice_brand_id']??1,
                'appointment_date'        => Carbon::createFromFormat('d-m-Y', $data['appointment_date'])->format('Y-m-d'),
                'appointment_drop_time'   => Carbon::createFromFormat('H:i', $data['appointment_drop_time'])->format('H:i:s'),
                'appointment_pickup_time' => !empty($data['appointment_pickup_time'])?Carbon::createFromFormat('H:i', $data['appointment_pickup_time'])->format('H:i:s'):NULL,
                'appt_car_year'           => $data['appt_car_year'],
                'appt_make_id'            => $data['appt_make_id'],
                'appt_model_id'           => $data['appt_model_id'],
                'mast_price_tier_id'      => $data['mast_price_tier_id'],
                'appt_emp_id'             => Auth::id(),
                'appointment_code'        => date('dmY') . time(),
                'comment'                 => $data['comment'],
                'customer_notes'          => $data['customer_notes'] ?? null,
                'highlight_comment'       => $data['highlight_comment'] ?? 0,
                'show_note'              => $data['show_note'] ?? 0,
                'appt_status'             => $data['appt_status'],
                'approve_status'          => 1,
                'is_send_message'         => $data['is_send_message'] ?? 0,
            ]);

            $baseIds  = collect($data['base_packages'] ?? [])->pluck('mast_package_id')->all();
            $addonIds = collect($data['addon_packages'] ?? [])->pluck('mast_package_id')->all();

            $this->attachPackages($appointment->appt_id, $baseIds, 'Base', $data['mast_price_tier_id']);
            $this->attachPackages($appointment->appt_id, $addonIds, 'Addon', $data['mast_price_tier_id']);

            $customRows = collect($data['custom_packages'] ?? [])
                ->filter()
                ->map(fn($p) => [
                    'appointment_id'    => $appointment->appt_id,
                    'package_id'        => null,
                    'pck_type'          => 'Custom',
                    'pck_name'          => $p['package_name'],
                    'pck_cost'          => $p['package_price'],
                    'price_tier_status' => 0,
                ])->values()->all();

            if ($customRows) {
                TransAppointmentPackage::insert($customRows);
            }

            if ($websiteRequest) {
                $websiteRequest->update([
                    'appointment_id' => $appointment->appt_id,
                    'approve_status' => 1,
                ]);
            }

            return $appointment;
        });
    }

    private function attachPackages(int $appointmentId, array $packageIds, string $type, $price_tier_id=null): void
    {
        if (empty($packageIds)) return;

        $existing = TransAppointmentPackage::where('appointment_id', $appointmentId)
            ->whereIn('package_id', $packageIds)
            ->pluck('package_id')
            ->flip();

        $newIds = array_filter($packageIds, fn($id) => !isset($existing[$id]));

        if (empty($newIds)) return;

        // $pricing_tier = PackagePricingTier::where('mast_package_id', )

        // $rows = MastPackage::whereIn('id', $newIds)
        //     ->get(['id', 'package_name', 'package_price', 'price_tier_status'])
        //     ->map(fn($package) => [
        //         'appointment_id'    => $appointmentId,
        //         'package_id'        => $package->id,
        //         'pck_type'          => $type,
        //         'pck_name'          => $package->package_name,
        //         'pck_cost'          => $package->package_price,
        //         'price_tier_status' => $package->price_tier_status,
        //     ])->values()->all();
        $rows = MastPackage::whereIn('id', $newIds)
            ->get(['id', 'package_name', 'package_price', 'price_tier_status'])
            ->map(function ($package) use ($price_tier_id, $appointmentId, $type) {
                $price_tier_name=null;
                $price_tier_price=null;
                if($price_tier_id){
                    $pricingTier = PackagePricingTier::where('mast_package_id', $package->id)
                    ->where('mast_pricing_tier_id', $price_tier_id)
                    ->first();
                    $price_tier_name = !empty($pricingTier->price_tier)?$pricingTier->price_tier->tier_name:'';
                    $price_tier_price = !empty($pricingTier)?$pricingTier->pricing_tier_price:0;
                }

                return [
                    'appointment_id'    => $appointmentId,
                    'package_id'        => $package->id,
                    'pck_type'          => $type,
                    'pck_name'          => $package->package_name,
                    'pck_cost'          => $package->package_price,
                    'price_tier_status' => $package->price_tier_status,
                    'pricing_tier_id'   => $price_tier_id,
                    'pricing_tier_name' => $price_tier_name,
                    'pricing_tier_price' => $price_tier_price
                ];
            })
            ->values()
            ->all();

        if ($rows) {
            TransAppointmentPackage::insert($rows);
        }
    }

    private function attachInvPackages(int $invoice_id, array $packageIds, string $type, $price_tier_id=null): void
    {
        if (empty($packageIds)) return;
        TransInvoicePackage::where('invoice_id', $invoice_id)->where('invoice_package_type', $type)->whereNotIn('invoice_package_id', $packageIds)->delete();
        $existing = TransInvoicePackage::where('invoice_id', $invoice_id)
            ->whereIn('invoice_package_id', $packageIds)
            ->pluck('invoice_package_id')
            ->flip();

        $newIds = array_filter($packageIds, fn($id) => !isset($existing[$id]));

        if (empty($newIds)) return;

        $rows = MastPackage::whereIn('id', $newIds)
            ->get(['id', 'package_name', 'package_price', 'price_tier_status'])
            ->map(function ($package) use ($price_tier_id, $invoice_id, $type) {
                $price_tier_name=null;
                $price_tier_price=null;
                if($price_tier_id){
                    $pricingTier = PackagePricingTier::where('mast_package_id', $package->id)
                    ->where('mast_pricing_tier_id', $price_tier_id)
                    ->first();
                    $price_tier_name = !empty($pricingTier->price_tier)?$pricingTier->price_tier->tier_name:'';
                    $price_tier_price = !empty($pricingTier)?$pricingTier->pricing_tier_price:0;
                }

                return [
                    'invoice_id'    => $invoice_id,
                    'invoice_package_id'        => $package->id,
                    'invoice_package_type'          => $type,
                    'invoice_package_name'          => $package->package_name,
                    'invoice_package_cost'          => $package->package_price,
                    'invoice_package_qty' => 1,
                    'price_tier_status' => $package->price_tier_status,
                    'pricing_tier_id'   => $price_tier_id,
                    'pricing_tier_name' => $price_tier_name,
                    'pricing_tier_price' => $price_tier_price,
                    'total' => ($package->package_price+$price_tier_price)
                ];
            })
            ->values()
            ->all();

        if ($rows) {
            TransInvoicePackage::insert($rows);
        }
    }

    public function update($id, array $data)
    {
        return DB::transaction(function () use ($id, $data) {            
            $appointment = TransAppointment::findOrFail($id);
            $customer_id = $data['customer_id']??null;
            if($customer_id){
                $customer = TransCustomer::find($customer_id);
            }else{
                $customer = TransCustomer::where('customer_phone', $data['customer_phone'])
                    ->whereRaw('LOWER(customer_name) = LOWER(?)', [$data['customer_name']])
                    ->first() ?? new TransCustomer();
            }
            $is_updated_note = (!empty($customer)&& ($data['customer_notes']!=$customer->customer_notes));
            $customer->fill([
                'customer_phone' => $data['customer_phone'],
                'customer_email' => $data['customer_email'],
                'customer_name'  => $data['customer_name'],
                'customer_notes' => $data['customer_notes'] ?? null,
                'highlight_comment' => $data['highlight_comment'] ?? 0,
            ])->save();
            
            if($is_updated_note){
                $customer->customer_note_updated_by = Auth::id();
                $customer->customer_note_updated_at = date('Y-m-d H:i:s');
                $customer->save();
            }

            $appointment->update([
                'appt_customer_id'        => $customer->customer_id,
                'appt_service_id'         => $data['appt_service_id'],
                'mast_invoice_brand_id'   => $data['mast_invoice_brand_id'],
                'appointment_date'        => Carbon::createFromFormat('d-m-Y', $data['appointment_date'])->format('Y-m-d'),
                'appointment_drop_time'   => Carbon::createFromFormat('H:i', $data['appointment_drop_time'])->format('H:i:s'),
                'appointment_pickup_time' => !empty($data['appointment_pickup_time'])?Carbon::createFromFormat('H:i', $data['appointment_pickup_time'])->format('H:i:s'):NULL,
                'appt_car_year'           => $data['appt_car_year'],
                'appt_make_id'            => $data['appt_make_id'],
                'appt_model_id'           => $data['appt_model_id'],
                'mast_price_tier_id'      => $data['mast_price_tier_id'],
                'comment'                 => $data['comment'],
                'customer_notes'          => $data['customer_notes'] ?? null,
                'highlight_comment'       => $data['highlight_comment'] ?? 0,
                'work_order_notes'        => $data['work_order_notes'] ?? null,
                'show_note'              => $data['show_note'] ?? 0,
                'appt_status'             => $data['appt_status'],
                'approve_status'          => 1,
                'is_send_message'         => $data['is_send_message'] ?? 0,
            ]);

            TransAppointmentPackage::where('appointment_id', $id)->delete();

            $baseIds  = collect($data['base_packages'] ?? [])->pluck('mast_package_id')->all();
            $addonIds = collect($data['addon_packages'] ?? [])->pluck('mast_package_id')->all();

            $this->attachPackages($id, $baseIds, 'Base', $data['mast_price_tier_id']);
            $this->attachPackages($id, $addonIds, 'Addon', $data['mast_price_tier_id']);

            $customRows = collect($data['custom_packages'] ?? [])
                ->filter()
                ->map(fn($p) => [
                    'appointment_id'    => $id,
                    'package_id'        => null,
                    'pck_type'          => 'Custom',
                    'pck_name'          => $p['package_name'],
                    'pck_cost'          => $p['package_price'],
                    'price_tier_status' => 0,
                ])->values()->all();

            if ($customRows) {
                TransAppointmentPackage::insert($customRows);
            }

            return $appointment;
        });
    }

    public function changeStatus(array $data)
    {
        $appt = TransAppointment::find($data['appt_id']);
        $appt->appt_status = $data['appt_status'];
        $appt->updated_at = now();
        $appt->save();

        return $appt;
    }

    public function changeReqStatus(array $data)
    {
        $appt = TransAppointment::find($data['appt_id']);
        $appt->approve_status = $data['approve_status'];
        $appt->appt_emp_id = Auth::id();
        $appt->last_modified_by_user_id = Auth::id();
        $appt->last_modified_date_time = date('Y-m-d H:i:s');
        $appt->updated_at = now();
        $appt->save();

        return true;
    }

    public function changeShopStatus(array $data)
    {
        $appt = TransAppointment::find($data['appt_id']);
        $appt->appt_shop_status = $data['appt_shop_status'];
        $appt->last_modified_by_user_id = Auth::id();
        if($data['appt_shop_status']==4){
            $appt->appt_status = 3;
        }
        $appt->updated_at = now();
        $appt->save();

        return $appt;
    }

    public function storeInvoice(array $data)
    {
        if(!empty($data['appt_id'])){
            $appt = TransAppointment::with('appointmentPackages')->find($data['appt_id']);
            if($appt){
                // $sub_total = $appt->appointmentPackages->sum('pck_cost');
                $sub_total = $appt->appointmentPackages->sum(function ($package) {
                    return $package->pck_cost + $package->pricing_tier_price;
                });
                $discount_value = (float) ($data['discount_value'] ?? 0);
                $discount_amount = round(($data['discount_type']=='PERCENTAGE'?($sub_total*$discount_value/100):$discount_value),2);
                if ($discount_amount > round($sub_total, 2)) {
                    throw ValidationException::withMessages([
                        'discount_value' => 'The discount amount cannot be greater than the subtotal.',
                    ]);
                }
                $total = $sub_total-$discount_amount;
                $gst_percent = $data['gst_percent'];
                $gst_amount = round(($total*$gst_percent/100),2);
                $gross_total = $total+$gst_amount;
                $data['service_id'] = $appt->appt_service_id;
                $data['customer_id'] = $appt->appt_customer_id;
                $data['invoice_date'] = date('Y-m-d');
                $data['invoice_code'] = TransInvoice::max('invoice_code') + 1;
                $data['discount_pecentage'] = ($data['discount_type']=='FIXED'?0:$discount_value);
                $data['discount_amount'] = $discount_amount;
                $data['gst_amount'] = $gst_amount;
                $data['gross_total'] = $gross_total;

                return TransInvoice::create($data);
            }
        }

        return true;
    }

    public function storeInvoicePackages($incoice, $appt_id)
    {
        $appt = TransAppointment::with('appointmentPackages')->find($appt_id);
        $appt_packages = $appt->appointmentPackages;
        
        $appt_packages->map(function($pkg) use($incoice){
            $pkg_data = [];
            $pkg_data['invoice_id'] = $incoice->invoice_id;
            $pkg_data['invoice_package_id'] = $pkg->package_id;
            $pkg_data['invoice_package_type'] = $pkg->pck_type;
            $pkg_data['invoice_package_name'] = $pkg->pck_name;
            $pkg_data['invoice_package_cost'] = $pkg->pck_cost;
            $pkg_data['price_tier_status'] = $pkg->price_tier_status;
            $pkg_data['pricing_tier_id'] = $pkg->pricing_tier_id;
            $pkg_data['pricing_tier_name'] = $pkg->pricing_tier_name;
            $pkg_data['pricing_tier_price'] = $pkg->pricing_tier_price??0;
            $pkg_data['invoice_package_qty'] = 1;
            $pkg_data['total'] = round($pkg->pck_cost+($pkg->pricing_tier_price??0),2);
            TransInvoicePackage::create($pkg_data);
        });

        return true;
    }

    public function updateInvoice(array $data)
    {
        if(!empty($data['invoice_id'])){
            $trans_invoice = TransInvoice::find($data['invoice_id']);
            $appt = TransAppointment::with('appointmentPackages')->find($trans_invoice->appt_id);
            if($appt){
                // $sub_total = $appt->appointmentPackages->sum('pck_cost');
                $sub_total = $appt->appointmentPackages->sum(function ($package) {
                    return $package->pck_cost + $package->pricing_tier_price;
                });
                $discount_value = (float) ($data['discount_value'] ?? 0);
                $discount_amount = round(($data['discount_type']=='PERCENTAGE'?($sub_total*$discount_value/100):$discount_value), 2);
                if ($discount_amount > round($sub_total, 2)) {
                    throw ValidationException::withMessages([
                        'discount_value' => 'The discount amount cannot be greater than the subtotal.',
                    ]);
                }
                $total = $sub_total-$discount_amount;
                $gst_percent = $trans_invoice->gst_percent;
                $gst_amount = round(($total*$gst_percent/100),2);
                $gross_total = $total+$gst_amount;
                $data['discount_pecentage'] = ($data['discount_type']=='FIXED'?0:$discount_value);
                $data['discount_amount'] = $discount_amount;
                $data['gst_amount'] = $gst_amount;
                $data['gross_total'] = $gross_total;
                $data['last_modified_by_user_id'] = Auth::id();
                $data['last_modified_date_time'] = date('Y-m-d H:i:s');
                $data['updated_at'] = date('Y-m-d H:i:s');
                return $trans_invoice->update($data);
            }
        }

        return true;
    }

    public function updateInvoicePackages(array $data)
    {
        if(!empty($data['invoice_id'])){
            $invoice_id = $data['invoice_id'];
            $trans_invoice = TransInvoice::find($invoice_id);
            $appt = TransAppointment::find($trans_invoice->appt_id);
            //Update Packages
            $baseIds  = collect($data['base_packages'] ?? [])->pluck('mast_package_id')->all();
            $addonIds = collect($data['addon_packages'] ?? [])->pluck('mast_package_id')->all();

            $this->attachInvPackages($invoice_id, $baseIds, 'Base', $appt->mast_price_tier_id);
            $this->attachInvPackages($invoice_id, $addonIds, 'Addon', $appt->mast_price_tier_id);

            TransInvoicePackage::where('invoice_id', $invoice_id)
            ->whereNull('invoice_package_id')
            ->delete();
            $customRows = collect($data['custom_packages'] ?? [])
                ->filter()
                ->map(fn($p) => [
                    'invoice_id'    => $invoice_id,
                    'invoice_package_id'        => null,
                    'invoice_package_type'          => 'Custom',
                    'invoice_package_name'          => $p['package_name'],
                    'invoice_package_cost'          => $p['package_price'],
                    'invoice_package_qty' => 1,
                    'price_tier_status' => 0,
                    'total' => $p['package_price']
                ])->values()->all();

            if ($customRows) {
                TransInvoicePackage::insert($customRows);
            }
            $trans_invoice = TransInvoice::with('invoice_packages')->find($invoice_id);
            if($trans_invoice){
                // $sub_total = $appt->appointmentPackages->sum('pck_cost');
                $sub_total = $trans_invoice->invoice_packages->sum(function ($package) {
                    return $package->invoice_package_cost + $package->pricing_tier_price;
                });
                $discount_amount = round(($trans_invoice->discount_percentage>0?($sub_total*$trans_invoice->discount_percentage/100):$trans_invoice->discount_amount), 2);
                $total = $sub_total-$discount_amount;
                $gst_percent = $trans_invoice->gst_percent;
                $gst_amount = round(($total*$gst_percent/100),2);
                $gross_total = $total+$gst_amount;
                $data['discount_pecentage'] = $trans_invoice->discount_percentage;
                $data['discount_amount'] = $discount_amount;
                $data['gst_amount'] = $gst_amount;
                $data['gross_total'] = $gross_total;
                $data['last_modified_by_user_id'] = Auth::id();
                $data['last_modified_date_time'] = date('Y-m-d H:i:s');
                $data['updated_at'] = date('Y-m-d H:i:s');
                return $trans_invoice->update($data);
            }
        }

        return true;
    }

    public function updateInvoiceStatus(array $data)
    {
        TransInvoice::where('invoice_id', $data['invoice_id'])->update(['is_paid' => $data['is_paid']]);
        return true;
    }

    public function updateInvoiceComment(array $data)
    {
        TransInvoice::where('invoice_id', $data['invoice_id'])->update(['comment' => $data['comment']]);
        return true;
    }

    // public function updateCustomerNotes(array $data)
    // {
    //     TransAppointment::where('appt_id', $data['appointment_id'])->update(['customer_notes' => $data['customer_notes']]);
    //     return true;
    // }

    public function updateWorkorderNotes(array $data)
    {
        TransAppointment::where('appt_id', $data['appointment_id'])->update(['work_order_notes' => $data['work_order_notes']]);
        return true;
    }

    public function getInvoiceList($perPage, $searchData)
    {
        $invoice_code = $searchData['invoice_code'] ?? '';
        $invoice_date = !empty($searchData['invoice_date']) ? date('Y-m-d', strtotime($searchData['invoice_date'])) : '';
        $customer_name = $searchData['customer_name'] ?? '';
        $customer_phone = $searchData['customer_phone'] ?? '';
        $emp_id = auth()->user()->user_type != 'A' ? auth()->user()->emp_id : '';

        $query = TransInvoice::select([
            'trans_invoice.invoice_id',
            'trans_invoice.appt_id',
            'trans_invoice.service_id',
            'trans_invoice.customer_id',
            'trans_invoice.invoice_date',
            'trans_invoice.car_color',
            'trans_invoice.car_plate_no',
            'trans_invoice.invoice_tier_type',
            'trans_invoice.invoice_code',
            'trans_invoice.gross_total',
            'trans_invoice.created_at'
        ])
        ->with([
            'service:service_id,service_name',
            'customer:customer_id,customer_name,customer_email,customer_phone'
        ]);

        if ($invoice_code) {
            $query->where('trans_invoice.invoice_code', 'LIKE', "%{$invoice_code}%");
        }

        if ($invoice_date) {
            $query->whereDate('trans_invoice.invoice_date', $invoice_date);
        }

        if ($customer_name || $customer_phone) {
            $query->join('trans_invoice_customer_details', 'trans_invoice_customer_details.customer_id', '=', 'trans_invoice.customer_id');

            if ($customer_name) {
                $query->where('trans_invoice_customer_details.customer_name', 'LIKE', "%{$customer_name}%");
            }

            if ($customer_phone) {
                $query->where('trans_invoice_customer_details.customer_phone', 'LIKE', "%{$customer_phone}%");
            }
        }

        $query->orderBy('trans_invoice.invoice_code', 'desc');

        return $query->paginate($perPage);
    }

    public function getInvoiceList_old($perPage, $searchData)
    {
        $invoice_code = $searchData['invoice_code']??'';
        $invoice_date = $searchData['invoice_date']?date('Y-m-d', strtotime($searchData['invoice_date'])):'';
        $customer_name = $searchData['customer_name']??'';
        $customer_phone = $searchData['customer_phone']??'';
        $emp_id = auth()->user()->user_type!='A'?auth()->user()->emp_id:'';

        return TransInvoice::select('invoice_id','appt_id','service_id','customer_id','invoice_date','car_color','car_plate_no','invoice_tier_type','invoice_code','gross_total','created_at')->when($invoice_code, function ($q, $invoice_code) {
            $q->where('invoice_code', 'LIKE', "%{$invoice_code}%");
        })
        ->when($invoice_date, function ($q, $invoice_date) {
            $q->whereDate('invoice_date', 'LIKE', "%{$invoice_date}%");
        })
        ->when($customer_name, function ($q, $customer_name) {
            $q->whereHas('customer', function ($query) use ($customer_name) {
                $query->where('customer_name', 'LIKE', "%{$customer_name}%");
            });
        })->when($customer_phone, function ($q, $customer_phone) {
            $q->whereHas('customer', function ($query) use ($customer_phone) {
                $query->where('customer_phone', 'LIKE', "%{$customer_phone}%");
            });
        })
        ->with([
                'service:service_id,service_name',
                'customer:customer_id,customer_name,customer_email,customer_phone'
        ])
        ->whereHas('appointment', function($query) use ($emp_id) {
            if($emp_id){
                // $query->where('appt_emp_id', $emp_id);
            }})
        ->orderBy('created_at', 'desc')
        ->paginate($perPage);
    }

    public function getInvoiceDetails($appointment)
    {
        return TransInvoice::select(
                'invoice_id',
                'appt_id',
                'service_id',
                'customer_id',
                'invoice_date',
                'car_color',
                'car_plate_no',
                'invoice_tier_type',
                'invoice_code',
                'comment',
                'discount_id',
                'discount_pecentage',
                'discount_amount',
                'gst_percent',
                'gst_amount',
                'gross_total',
                'is_paid'
            )
            ->with([
                'service:service_id,service_name',

                'customer:customer_id,customer_name,customer_email,customer_phone',

                'appointment:appt_id,appt_make_id,appt_model_id,mast_invoice_brand_id,appt_car_year',

                'appointment.make:make_id,make_name',

                'appointment.make_model:model_id,model_name',

                'invoice_packages:invoice_id,invoice_package_id,invoice_package_type,invoice_package_name,invoice_package_cost,invoice_package_qty,invoice_package_cost as total,price_tier_status',

                'upgrade_packages:invoice_id,invoice_package_id,invoice_package_qty,pricing_tier_id,pricing_tier_name,pricing_tier_price,pricing_tier_price as total'
            ])
            ->withSum('invoice_packages', 'total')
            ->where('appt_id', $appointment)
            ->first();
    }

    public function getInvoiceDetailsEdit($invoice)
    {
        return TransInvoice::select(
                'invoice_id',
                'appt_id',
                'service_id',
                'customer_id',
                'invoice_date',
                'car_color',
                'car_plate_no',
                'invoice_tier_type',
                'invoice_code',
                'comment',
                'discount_id',
                'discount_pecentage',
                'discount_amount',
                'gst_percent',
                'gst_amount',
                'gross_total',
                'is_paid'
            )
            ->with([
                'service:service_id,service_name',
                'customer:customer_id,customer_name,customer_email,customer_phone',
                // 'invoice_packages:invoice_id,invoice_package_id,invoice_package_type,invoice_package_name,invoice_package_cost,invoice_package_qty,invoice_package_cost as total,price_tier_status',
                'base_packages:invoice_id,invoice_package_id,invoice_package_type,invoice_package_name,invoice_package_cost,invoice_package_qty,invoice_package_cost as total,price_tier_status',
                'addon_packages:invoice_id,invoice_package_id,invoice_package_type,invoice_package_name,invoice_package_cost,invoice_package_qty,invoice_package_cost as total,price_tier_status',
                'custom_packages:invoice_id,invoice_package_id,invoice_package_type,invoice_package_name,invoice_package_cost,invoice_package_qty,invoice_package_cost as total,price_tier_status',                
                'upgrade_packages:invoice_id,invoice_package_id,invoice_package_qty,pricing_tier_id,pricing_tier_name,pricing_tier_price,pricing_tier_price as total'
            ])
            ->withSum('invoice_packages', 'total')
            ->where('invoice_id', $invoice)
            ->first();
    }

    public function getShiftReport($search)
    {
        $date = !empty($search['date'])?date('Y-m-d', strtotime($search['date'])):'';
        $month = $search['month']??date('m');
        $year = $search['year']??date('Y');
        $service_id = $search['service_id']??'';
        $emp_id = auth()->user()->user_type!='A'?auth()->user()->emp_id:'';
        if($date){
            $year='';
            $month='';
        }
        $reports = TransAppointment::select(
            'appt_id',
            'appt_service_id',
            'appointment_date',
            'appointment_drop_time',
            'appointment_pickup_time',
            'appt_customer_id',
            'appt_emp_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'mast_price_tier_id',
            'appt_status',
            'appt_shop_status'
        )
        ->with([
            'invoice:appt_id,invoice_id,gross_total',
            'invoice.invoice_packages:invoice_id,invoice_package_id,invoice_package_type,invoice_package_name,invoice_package_cost,invoice_package_qty,total,price_tier_status',
            'booked_by:emp_id,emp_fname,emp_lname'
        ])
        ->withSum('invoice as total_gross_amount' , 'gross_total')
        ->withSum('invoice as total_gst_amount' , 'gst_amount')
        ->when($service_id, function ($q, $service_id) {
            $q->where('appt_service_id', $service_id);
        })
        ->when(($year), function($q, $year){
            $q->whereYear('appointment_date', $year);
        })
        ->when(($month), function($q, $month){
            $q->whereMonth('appointment_date', $month);
        })
        ->when(($date), function($q, $date){
            $q->whereDate('appointment_date', $date);
        })
        // ->when($emp_id, function ($q, $emp_id) {
        //     return $q->where('appt_emp_id', $emp_id);
        // })
        ->orderBy('appointment_date', 'asc')
        ->get();

        return response()->json([
            'gst_percent'       => '5%',
            'total_gross_amount'=> $reports->sum('total_gross_amount'),
            'total_gst_amount'  => $reports->sum('total_gst_amount'),
            'reports'              => $reports
        ]);

    }

    // public function checkTimeSlotAvailability($data, $slots)
    // {
    //     if(!empty($slots)){
    //         $bookedSlots = TransAppointment::whereDate('appointment_date', $date)
    //                         ->where('appt_service_id', $serviceId)
    //                         ->pluck('appointment_pickup_time')
    //                         ->map(function ($time) {
    //                             return date('H:i', strtotime($time));
    //                         })
    //                         ->toArray();
    //         foreach($slots as $slot)
    //         {
    //             if($slot['drop_time']==$data['appointment_drop_time'] && $slot['pickup_time']==$data['appointment_pickup_time']){
    //                 return false;
    //             }
    //         }
    //     }
    // }

    public function createWorkorder($appt_id)
    {
        $appt = TransAppointment::find($appt_id);
        if($appt->appt_status==1){
            $brand_dt = MastInvoiceBrandDetails::where('mast_invoice_brand_id', $appt->mast_invoice_brand_id)->first();
            $work_order = TransWorkOrder::where('appointment_id', $appt_id)->first();
            $work_order_id = 1000 + (TransWorkOrder::max('id') ?? 0);
            $form_id = $brand_dt->jotform_id??'';
            $customerPhone = substr(
                preg_replace('/\D+/', '', (string) ($appt->customer->customer_phone ?? '')),
                -10
            );
            if(empty($work_order)){
                $work_order = new TransWorkOrder;
                $work_order->work_order_id = $work_order_id;
                $work_order->appointment_id = $appt_id;
            }
            $work_order->customer_name = $appt->customer->customer_name??'';
            $work_order->customer_phone = $customerPhone;
            $work_order->customer_email = $appt->customer->customer_email??'';
            $work_order->formID = $form_id;
            $work_order->status = 0;
            
            $formdata=[
                'form_id'=>$form_id,
                'fullName'=>$appt->customer->customer_name??'',
                'phoneNumber'=>$customerPhone,
                'email'=>$appt->customer->customer_email??'',
                'year'=>$appt->appt_car_year??'',
                'make'=>(!empty($appt->make)?$appt->make->make_name:''),
                'model'=>(!empty($appt->make_model)?$appt->make_model->model_name:''),
                'licensePlate'=>$appt->invoice->car_plate_no??'',
                'color'=>$appt->invoice->car_color??'',
                'completeDetailing'=>'',
                'additionalNotes'=>$appt->comment,
                'workOrderNumber'=>$work_order_id
            ];
            //Jotform Send
            $token = Str::random(40);
            $link = rtrim(config('app.url'), '/') . '/work-order/' . $token;

            $work_order->form_data = json_encode($formdata);
            $work_order->link = $link;
            $work_order->qr_code = (new PngWriter())->write(
                new QrCode(data: $link, size: 200, margin: 10)
            )->getDataUri();
            $work_order->save();

            /*
            $appName = config('app.name');
            if($work_order){
                $customerName = $appt->customer->customer_name??'User';
                $customer_email = $appt->customer->customer_email??'';
                $customerPhone = $appt->customer->customer_phone??'';
                $workOrderNumber = 'WO-'.$work_order_id;
                $workOrderLink = $link;
                if(!empty($appt->customer->customer_email)){
                    Mail::to($customer_email)->send(
                        new WorkOrder($customerName, $appt->service->service_name??'', date('Y-m-d', strtotime($appt->appointment_date)), $workOrderNumber, $workOrderLink)
                    );
                }
                $message = "Hi $customerName, please review and sign Work Order $workOrderNumber here: $workOrderLink. Thank you,  $appName.";
                $this->sendSMS($customerPhone, $message, $appt->brand_id);
            }
            */

            return $work_order;
            
        }else{
            return false;
        }
    }

    public function getBookedMinutes($data)
    {
        $date = $data['date'];
        $hour = $data['hour'];
        $serviceId = $data['service_id'];
        $type = $data['type'];

        if ($type == 'drop') {

            $appointments = TransAppointment::select('appointment_drop_time')
                ->whereDate('appointment_date', $date)
                ->where('appt_service_id', $serviceId)
                ->whereRaw('HOUR(appointment_drop_time) = ?', [$hour])
                ->get();

            $minutes = $appointments->pluck('appointment_drop_time')
                ->map(function ($time) {
                    return sprintf('%02d', date('i', strtotime($time)));
                })
                ->unique()
                ->values()
                ->toArray();
        }

        if ($type == 'pick') {

            $appointments = TransAppointment::select('appointment_pickup_time')
                ->whereDate('appointment_date', $date)
                ->where('appt_service_id', $serviceId)
                ->whereRaw('HOUR(appointment_pickup_time) = ?', [$hour])
                ->get();

            $minutes = $appointments->pluck('appointment_pickup_time')
                ->map(function ($time) {
                    return sprintf('%02d', date('i', strtotime($time)));
                })
                ->unique()
                ->values()
                ->toArray();
        }

        return $minutes;
    }

    public function delete($id)
    {
        $inv = TransInvoice::where('appt_id', $id)->first();
        if($inv){
            TransInvoicePackage::where('invoice_id', $inv->invoice_id)->delete();
            TransInvoice::where('appt_id', $id)->delete();
        }
        
        TransAppointmentPackage::where('appointment_id', $id)->delete();
        TransWorkOrder::where('appointment_id', $id)->delete();
        TransAppointmentReview::where('appointment_id', $id)->delete();
        TransAppointment::findOrFail($id)->delete();

        return true;
    }

    public function deleteInvoice($id)
    {
        TransInvoicePackage::where('invoice_id', $id)->delete();
        TransInvoice::findOrFail($id)->delete();

        return true;
    }

    public function getAllReminders($date)
    {
        $date = Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');
        $appointments = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appt_emp_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time',
            'appt_status',
            'appt_shop_status'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'status:id,name,color_code',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'service:service_id,service_name',
            'invoice_brand:id,brand_name',
            'last_reminder:appointment_id,scheduled_at,sent_at,status,channel'
        ])
        ->whereDate('appointment_date', $date)
        ->orderBy('appointment_date')
        ->orderBy('appointment_pickup_time')
        ->get();

       return [
            'appointments' => $appointments,
        ];
    }

    public function getAllReviewsAppt($date, $is_completed=0)
    {
        $date = Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');
        $appointments = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appt_emp_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time',
            'appt_status',
            'appt_shop_status'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone',
            'status:id,name,color_code',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'service:service_id,service_name',
            'invoice_brand:id,brand_name',
            'last_review:appointment_id,scheduled_at,sent_at,status,channel'
        ])
        ->when($is_completed, function($q){
            return $q->where('appt_status', 3);
        })
        ->whereDate('appointment_date', $date)
        ->orderBy('appointment_date')
        ->orderBy('appointment_pickup_time')
        ->get();

       return [
            'appointments' => $appointments,
        ];
    }

    public function getAllFeedbackAppt($date, $is_completed=0)
    {
        $date = Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d');
        $appointments = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appt_emp_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time',
            'appt_status',
            'appt_shop_status'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone',
            'status:id,name,color_code',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'service:service_id,service_name',
            'invoice_brand:id,brand_name',
            'last_feedback_req:appointment_id,scheduled_at,sent_at,message,status',
            'last_feedback:appointment_id,sent_to,sent_by,message,status,created_at'
        ])
        ->when($is_completed, function($q){
            return $q->where('appt_status', 3);
        })
        ->withExists('last_feedback_req as is_feedback_sent')
        ->whereDate('appointment_date', $date)
        ->orderBy('appointment_date')
        ->orderBy('appointment_pickup_time')
        ->get();

       return [
            'appointments' => $appointments,
        ];
    }

    public function getReminderPopupDetails($appt_id, $brand_id)
    {
        $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('appt_id', $appt_id)
        ->first();

        if(empty($appointment)){
            return [
            'appointment' => [],
            'channels' => ['sms'=>'SMS', 'email'=>'Email','both'=>'Both'],
            'brands' => [],
            'message' => ''
        ];
        }

        $brands = MastInvoiceBrand::select('id','brand_name')->where('status', 1)->get();
        $brand = MastInvoiceBrand::select('id', 'brand_name')->where('status', 1)->where('id', $brand_id)->first();

        $template = MessageTemplate::first();
        //{vehicle}{service}{brand}{date}{time}
        $message = $template->reminder_text;
        $message = str_replace('{vehicle}', $appointment->appt_car_year??''.' '.(!empty($appointment->make->make_name)?$appointment->make->make_name:'').' '.(!empty($appointment->make_model)?$appointment->make_model->model_name:''), $message);
        $message = str_replace('{service}', $appointment->service->service_name??'', $message);
        $message = str_replace('{brand}', $brand->brand_name??'', $message);
        $message = str_replace('{date}', date('d M Y', strtotime($appointment->appointment_date)), $message);
        $message = str_replace('{time}', date('h:i A', strtotime($appointment->appointment_drop_time)), $message);

        return [
            'appointment' => $appointment,
            'channels' => ['sms'=>'SMS', 'email'=>'Email','both'=>'Both'],
            'brands' => $brands,
            'message' => $message
        ];
    }

    public function getReviewPopupDetails($appt_id, $brand_id)
    {
        $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('appt_id', $appt_id)
        ->first();

        $brands = MastInvoiceBrand::select('id','brand_name')->where('status', 1)->get();
        $brand = MastInvoiceBrand::select('id', 'brand_name')->where('status', 1)->where('id', $brand_id)->first();
        $brand_details = MastInvoiceBrandDetails::where('mast_invoice_brand_id', $brand_id)->first();

        $template = MessageTemplate::first();
        //{brand}[review link]Crypt::encryptString($appointment->appt_id);
        $message = $template->review_request_text;
        // $review_link = config('app.frontend_url').'/post-review/'.base64_encode($appointment->appt_id);
        $review_link = $brand_details->google_review_link;
        $message = str_replace('{brand}', $brand->brand_name??'', $message);
        $message = str_replace('[review link]', $review_link, $message);

        return [
            'appointment' => $appointment,
            'channels' => ['sms'=>'SMS', 'email'=>'Email','both'=>'Both'],
            'brands' => $brands,
            'message' => $message
        ];
    }

    public function getFeedbackPopupDetails($appt_id, $brand_id)
    {
        $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('appt_id', $appt_id)
        ->first();

        $brands = MastInvoiceBrand::select('id','brand_name')->where('status', 1)->get();
        $brand = MastInvoiceBrand::select('id', 'brand_name')->where('status', 1)->where('id', $brand_id)->first();
        $brand_details = MastInvoiceBrandDetails::where('mast_invoice_brand_id', $brand_id)->first();

        $template = MessageTemplate::first();
        //{brand}[review link]Crypt::encryptString($appointment->appt_id);
        $message = $template->feedback_request_text;
        // $review_link = config('app.frontend_url').'/post-review/'.base64_encode($appointment->appt_id);
        $review_link = $brand_details->google_review_link;
        $message = str_replace('{name}', $appointment->customer->customer_name??'User', $message);
        $message = str_replace('{service}', $brand->brand_name??'', $message);
        $message = str_replace('{brand}', $brand->brand_name??'', $message);
        $message = str_replace('[review link]', $review_link, $message);

        return [
            'appointment' => $appointment,
            'channels' => ['sms'=>'SMS', 'email'=>'Email','both'=>'Both'],
            'brands' => $brands,
            'message' => $message
        ];
    }

    public function sendReminder($appt_id, $brand_id, $channel)
    {
         $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('appt_id', $appt_id)
        ->first();

        $brand = MastInvoiceBrand::select('id', 'brand_name','brand_logo')->where('status', 1)->where('id', $brand_id)->first();
        
        if(!empty($appointment))
        {
            $template = MessageTemplate::first();
            //{vehicle}{service}{brand}{date}{time}
            $message = $template->reminder_text;
            $message = str_replace('{vehicle}', $appointment->appt_car_year??''.' '.(!empty($appointment->make->make_name)?$appointment->make->make_name:'').' '.(!empty($appointment->make_model->model_name)?$appointment->make_model->model_name:''), $message);
            $message = str_replace('{service}', $appointment->service->service_name??'', $message);
            $message = str_replace('{brand}', $brand->brand_name??'', $message);
            $message = str_replace('{date}', date('d M Y', strtotime($appointment->appointment_date)), $message);
            $message = str_replace('{time}', date('h:i A', strtotime($appointment->appointment_drop_time)), $message);

            $reminder = new TransAppointmentMessage();
            $reminder->appointment_id = $appt_id;
            $reminder->customer_id = $appointment->appt_customer_id;
            $reminder->customer_name = $appointment->customer->customer_name??'';
            $reminder->customer_phone = $appointment->customer->customer_phone??'';
            $reminder->customer_email = $appointment->customer->customer_email??'';
            $reminder->brand_id = $brand_id;
            $reminder->brand_name = $brand->brand_name;
            $reminder->message = $message;
            $reminder->scheduled_at = Carbon::now();
            $reminder->sent_at = Carbon::now();
            $reminder->status = 1;
            $reminder->message_type = 'reminder';
            $reminder->sent_by = Auth::id();
            $reminder->channel = $channel;
            $reminder->save();

            if($channel=='sms' || $channel=='both'){
                //send sms
                $mobile = $appointment->customer->customer_phone;

                $sms = $this->sendSMS($mobile, $message, $brand_id);
                if($sms){
                    $reminder->sent_at = Carbon::now();
                    $reminder->updated_at = Carbon::now();
                    $reminder->save();
                }
            }

            if($channel=='email' || $channel=='both'){
                if(!empty($appointment->customer->customer_email)){
                    //send email
                    $logo = $brand->brand_logo ? asset($brand->brand_logo) : '';
                    $subject = 'Appointment Reminder from '. $brand->brand_name;
                    $mail = $this->sendEmail($appointment->customer->customer_name, $appointment->customer->customer_email, $message, $logo, $subject);
                    if($mail){
                        $reminder->sent_at = Carbon::now();
                        $reminder->updated_at = Carbon::now();
                        $reminder->save();
                    }
                }
            }

            return $appointment;
        }
    }

    public function sendScheduledReminder($appt_id): array
    {
        $appointment = TransAppointment::with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'service:service_id,service_name',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
        ])->findOrFail($appt_id);

        $brand = MastInvoiceBrand::query()
            ->whereKey($appointment->mast_invoice_brand_id)
            ->where('status', 1)
            ->firstOrFail();

        $template = MessageTemplate::query()->firstOrFail();
        if (blank($template->reminder_text)) {
            throw new \UnexpectedValueException('The appointment reminder message template is empty.');
        }

        $message = $this->formatScheduledReminder($appointment, $brand, $template->reminder_text);
        $customer = $appointment->customer;
        $results = ['sms' => null, 'email' => null];
        $channels = [
            'sms' => filled($customer?->customer_phone),
            'email' => filled($customer?->customer_email),
        ];

        foreach ($channels as $channel => $hasRecipient) {
            if (! $hasRecipient) {
                continue;
            }

            $results[$channel] = $this->sendAndLogScheduledReminder(
                $appointment,
                $brand,
                $message,
                $channel
            );
        }

        return $results;
    }

    private function formatScheduledReminder(TransAppointment $appointment, MastInvoiceBrand $brand, string $template): string
    {
        $vehicle = implode(' ', array_filter([
            $appointment->appt_car_year,
            $appointment->make?->make_name,
            $appointment->make_model?->model_name,
        ], fn ($value) => filled($value)));

        return str_replace(
            ['{vehicle}', '{service}', '{brand}', '{date}', '{time}'],
            [
                $vehicle,
                $appointment->service?->service_name ?? '',
                $brand->brand_name,
                Carbon::parse($appointment->appointment_date)->format('d M Y'),
                Carbon::parse($appointment->appointment_drop_time)->format('h:i A'),
            ],
            $template
        );
    }

    private function sendAndLogScheduledReminder(TransAppointment $appointment, MastInvoiceBrand $brand, string $message, string $channel): bool
    {
        $customer = $appointment->customer;

        try {
            if ($channel === 'sms') {
                $delivered = (bool) $this->sendSMS($customer->customer_phone, $message, $brand->id);
            } else {
                $logo = $brand->brand_logo ? asset($brand->brand_logo) : '';
                $subject = 'Appointment Reminder from '.$brand->brand_name;
                $delivered = $this->sendEmail(
                    $customer->customer_name,
                    $customer->customer_email,
                    $message,
                    $logo,
                    $subject
                );
            }
        } catch (\Throwable $exception) {
            report($exception);
            $delivered = false;
        }

        $reminder = new TransAppointmentMessage();
        $reminder->appointment_id = $appointment->appt_id;
        $reminder->customer_name = $customer->customer_name ?? '';
        $reminder->customer_phone = $customer->customer_phone;
        $reminder->customer_email = $customer->customer_email;
        $reminder->brand_id = $brand->id;
        $reminder->brand_name = $brand->brand_name;
        $reminder->message = $message;
        $reminder->scheduled_at = Carbon::now();
        $reminder->sent_at = $delivered ? Carbon::now() : null;
        $reminder->status = $delivered ? 1 : 0;
        $reminder->message_type = 'reminder';
        $reminder->channel = $channel;
        $reminder->save();

        return $delivered;
    }

    public function sendReviewRequest($appt_id, $brand_id, $channel)
    {
         $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('appt_id', $appt_id)
        ->first();

        $brand = MastInvoiceBrand::select('id', 'brand_name','brand_logo')->where('status', 1)->where('id', $brand_id)->first();
        $brand_details = MastInvoiceBrandDetails::where('mast_invoice_brand_id', $brand_id)->first();
        
        if(!empty($appointment))
        {
            $template = MessageTemplate::first();
            //{brand}[review link]Crypt::encryptString($appointment->appt_id);
            $message = $template->review_request_text;
            //$review_link = config('app.frontend_url').'/post-review/'.Crypt::encryptString($appointment->appt_id);
            $review_link = $brand_details->google_review_link;
            $message = str_replace('{brand}', $brand->brand_name??'', $message);
            $message = str_replace('[review link]', $review_link, $message);

            $reminder = new TransAppointmentMessage();
            $reminder->appointment_id = $appt_id;
            $reminder->customer_id = $appointment->appt_customer_id;
            $reminder->customer_name = $appointment->customer->customer_name??'';
            $reminder->customer_phone = $appointment->customer->customer_phone??'';
            $reminder->customer_email = $appointment->customer->customer_email??'';
            $reminder->brand_id = $brand_id;
            $reminder->brand_name = $brand->brand_name;
            $reminder->message = $message;
            $reminder->scheduled_at = Carbon::now();
            $reminder->sent_at = Carbon::now();
            $reminder->status = 1;
            $reminder->message_type = 'review';
            $reminder->sent_by = Auth::id();
            $reminder->channel = $channel;
            $reminder->save();

            if($channel=='sms' || $channel=='both'){
                //send sms
                $mobile = $appointment->customer->customer_phone;

                $sms = $this->sendSMS($mobile, $message, $brand_id);
                if($sms){
                    $reminder->sent_at = Carbon::now();
                    $reminder->updated_at = Carbon::now();
                    $reminder->save();
                }
            }

            if($channel=='email' || $channel=='both'){
                $message = $template->review_request_text;
                //$review_link = config('app.frontend_url').'/post-review/'.Crypt::encryptString($appointment->appt_id);
                $review_link = $brand_details->google_review_link;
                $message = str_replace('{brand}', $brand->brand_name??'', $message);
                $button = '<table width="100%" cellpadding="0" cellspacing="0" border="0"> <tr> <td align="center" style="padding: 20px 0;"> <a href="'.$review_link.'" style=" display: inline-block; background-color: #cf123f; color: #ffffff; text-decoration: none; padding: 10px 20px; border-radius: 6px; font-size: 15px; font-weight: bold; "> Post Review </a> </td> </tr> </table>';
                $message = str_replace('[review link]', $button, $message);
                //send email
                if(!empty($appointment->customer->customer_email)){
                    $logo = $brand->brand_logo ? asset($brand->brand_logo) : '';
                    $subject = 'How was your service with '. $brand->brand_name;
                    $mail = $this->sendEmail($appointment->customer->customer_name, $appointment->customer->customer_email, $message, $logo, $subject);
                    if($mail){
                        $reminder->sent_at = Carbon::now();
                        $reminder->updated_at = Carbon::now();
                        $reminder->save();
                    }
                }
            }

            return $appointment;
        }
    }

    public function saveReview(array $data)
    {
        $appt = TransAppointment::find($data['appointment_id']);
        $data['status']=1;
        $data['customer_id'] = $appt->appt_customer_id;
        return TransAppointmentReview::create($data);
    }

    public function sendFeedbackRequest($appt_id, $brand_id, $message, $channel)
    {
         $appointment = TransAppointment::select(
            'appt_id',
            'appointment_code',
            'appt_customer_id',
            'appt_service_id',
            'mast_invoice_brand_id',
            'appt_car_year',
            'appt_make_id',
            'appt_model_id',
            'appointment_date',
            'appointment_pickup_time',
            'appointment_drop_time'
        )
        ->with([
            'customer:customer_id,customer_name,customer_phone,customer_email',
            'make:make_id,make_name',
            'make_model:model_id,model_name',
            'invoice_brand:id,brand_name'
        ])
        ->where('appt_id', $appt_id)
        ->first();

        $brand = MastInvoiceBrand::select('id', 'brand_name','brand_logo')->where('status', 1)->where('id', $brand_id)->first();
        // $brand_details = MastInvoiceBrandDetails::where('mast_invoice_brand_id', $brand_id)->first();
        
        if(!empty($appointment))
        {
            if(empty($message)){
                $template = MessageTemplate::first();
                //{brand}[review link]Crypt::encryptString($appointment->appt_id);
                $message = $template->feedback_request_text;
                $message = str_replace('{name}', $appointment->customer->customer_name??'User', $message);
                $message = str_replace('{service}', $brand->brand_name??'', $message);
                $message = str_replace('{brand}', $brand->brand_name??'', $message);
            }
            
            $reminder = TransAppointmentMessage::where('appointment_id', $appt_id)->where('message_type', 'feedback')->first();
            if(empty($reminder)){
                $reminder = new TransAppointmentMessage();
            }
            
            $reminder->appointment_id = $appt_id;
            $reminder->customer_id = $appointment->appt_customer_id;
            $reminder->customer_name = $appointment->customer->customer_name??'';
            $reminder->customer_phone = $appointment->customer->customer_phone??'';
            $reminder->customer_email = $appointment->customer->customer_email??'';
            $reminder->brand_id = $brand_id;
            $reminder->brand_name = $brand->brand_name;
            $reminder->message = $message;
            $reminder->scheduled_at = Carbon::now();
            $reminder->sent_at = Carbon::now();
            $reminder->status = 1;
            $reminder->message_type = 'feedback';
            $reminder->sent_by = Auth::id();
            $reminder->channel = $channel;
            $reminder->save();

            if($channel=='sms'){
                //send sms
                $mobile = $appointment->customer->customer_phone;

                $sms = $this->sendSMS($mobile, $message, $brand_id);
                if($sms){
                    $reminder->sent_at = Carbon::now();
                    $reminder->updated_at = Carbon::now();
                    $reminder->save();
                }
            }

            return $appointment;
        }
    }

    public function getFeedbackMsg($appt_id)
    {
        return TransAppointmentMessage::select('id','brand_id','message','sent_at')->where('appointment_id', $appt_id)->where('message_type', 'feedback')->first();
    }

    public function getChatMessages($appt_id)
    {
        return TransAppointmentFeedback::with('sender:emp_id,emp_fname,emp_lname')->select('appointment_id', 'message', 'created_at', 'sent_by', 'sent_to','is_sent','status')->where('appointment_id', $appt_id)->get();
    }

    public function sendChatMessage($appt_id, $message)
    {
        $user_id = auth()->user()->emp_id;
        $feedbak_req = TransAppointmentMessage::select('id','customer_id','brand_id','customer_phone')->where('appointment_id', $appt_id)->where('message_type', 'feedback')->first();
        $message_sid=null;
        if(!empty($feedbak_req->customer_phone)){
            $msg = $this->sendSMS($feedbak_req->customer_phone, $message, $feedbak_req->brand_id);
            if(!empty($msg->sid))
            {
                $message_sid=$msg->sid;
            }
        }
        
        TransAppointmentFeedback::create([
            'appointment_id'=>$appt_id,
            'brand_id'=>$feedbak_req->brand_id??0,
            'sent_by'=>$user_id,
            'sent_to'=>$feedbak_req->customer_id??0,
            'message'=>$message,
            'twilio_message_sid'=>$message_sid,
            'direction'=>'outbound',
            'is_sent'=>1
        ]);
        

        return true;
    }

    public function updateChatStatus($appt_id, $status)
    {
        TransAppointmentMessage::where('appointment_id', $appt_id)->update(['status'=>$status, 'updated_at'=>date('Y-m-d H:i:s')]);
        TransAppointmentFeedback::where('appointment_id', $appt_id)->update(['status'=>$status, 'updated_at'=>date('Y-m-d H:i:s')]);
        return true;
    }

    public function sendEmail($customer_name, $customer_email, $message, $logo=null, $subject)
    {
       try{
        Mail::to($customer_email)->send(
           new BookingConfirmation($customer_name, $customer_email, $message, $logo, $subject)
        );
       }catch(\Exception $e){

       }

        return true;
    }

    public function sendSMS($mobile, $message, $brand_id=null)
    {
        $from = config('services.twilio.from');
        if($brand_id){
            $brand = MastInvoiceBrand::select('id', 'sms_sender')->where('status', 1)->where('id', $brand_id)->first();
            if(!empty($brand)){
                $from = $brand->sms_sender;
            }
        }
        $twilio = new TwilioService;
        try{
            return $twilio->sendSms($mobile, $message, $from);
        }catch(\Exception $e)
        {
            return false;
        }
        return true;
    }

    public function serviceAvailability($date, $serviceId)
    {
        $exists = MastEventManager::whereDate('date', Carbon::createFromFormat('d-m-Y', $date)->format('Y-m-d'))
            ->where('service_id', $serviceId)
            ->where('no_of_events', '>', 0)
            ->exists();
        if(!$exists){
            return false;
        }

        return true;
    }

    public function getAllApptDates($month, $year, $is_completed=0)
    {
        $appointments = TransAppointment::select(
            'appointment_date'
        )
        ->whereMonth('appointment_date', $month)
        ->whereYear('appointment_date', $year)
        ->when($is_completed, function($q){
            return $q->where('appt_status', 3);
        })
        ->orderBy('appointment_date')
        ->groupBy('appointment_date')
        ->get();

       return [
            'appointment_dates' => $appointments,
        ];
    }

    public function store_appointment_request(array $data)
    {
        $appointmentDate = $data['appointment_date'] ?? null;

        return TransAppointmentRequest::create([
            'customer_name' => $data['customer_name'],
            'customer_phone' => $data['customer_phone'],
            'customer_email' => $data['customer_email'] ?? null,
            'service_id' => $data['service_id'],
            'appointment_date' => filled($appointmentDate)
                ? Carbon::parse($appointmentDate)->toDateString()
                : null,
            'vehicle_year' => $data['vehicle_year'] ?? null,
            'vehicle_make' => $data['vehicle_make'] ?? null,
            'vehicle_model' => $data['vehicle_model'] ?? null,
            'comment' => $data['comment'] ?? null,
            'request_from' => $data['request_from'] ?? 1,
            'request_data' => $data,
            'approve_status' => 0
        ]);
    }

    public function websiteAppointmentRequestsDeclined(array $data)
    {
        $appt = TransAppointmentRequest::find($data['appt_id']);
        if($appt->approve_status==1){
            return false;
        }
        $appt->approve_status = 2;
        // $appt->appt_emp_id = Auth::id();
        // $appt->last_modified_by_user_id = Auth::id();
        // $appt->last_modified_date_time = date('Y-m-d H:i:s');
        $appt->updated_at = now();
        $appt->save();

        return true;
    }
}

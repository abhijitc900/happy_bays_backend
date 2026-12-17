<?php

namespace App\Repositories;

use App\Models\MastEventManager;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class ManageEventRepository
{
    public function all($month=null, $year=null, $service_id=null)
    {
        return MastEventManager::select('id','date','no_of_events','service_id')
            ->when($month, fn($q) => $q->where('month', $month))
            ->when($year, fn($q) => $q->where('year', $year))
            // ->when($service_id, fn($q) => $q->whereRaw('FIND_IN_SET(?, service_id)', [$service_id]))
            ->when($service_id, fn($q) => $q->where('service_id', $service_id))
            ->orderBy('date')
            ->get();
    }

    public function findById($id)
    {
        return MastEventManager::findOrFail($id);
    }

    public function update(array $data)
    {
        //$month = str_pad($data['month'], 2, "0", STR_PAD_LEFT);
        $month = date('m', strtotime($data['selected_date']));

        $event = MastEventManager::whereDate('date', $data['selected_date'])
                ->whereRaw('FIND_IN_SET(?, service_id)', [$data['service_id']])
                ->first();
                
        if ($event) {

            $event->update([
                'month_letters' => date('M', strtotime($data['selected_date'])),
                'month' => $month,
                'year' => $data['year'],
                'no_of_events' => $data['no_of_events'],
                'day' => date('l', strtotime($data['selected_date'])),
                'service_id' => $data['service_id'],
            ]);

        } else {

            MastEventManager::create([
                'date' => $data['selected_date'],
                'service_id' => $data['service_id'],
                'month_letters' => date('M', strtotime($data['selected_date'])),
                'month' => $month,
                'year' => $data['year'],
                'no_of_events' => $data['no_of_events'],
                'day' => date('l', strtotime($data['selected_date'])),
                'status' => 1,
            ]);

        }

        return $event;

    }

    public function updateMultiple(array $data)
    {
        $today = Carbon::today();
        if (
            $data['year'] == $today->year &&
            $data['month'] == $today->month
        ) {
            $startDate = $today->copy();
        } else {
            $startDate = Carbon::create($data['year'], $data['month'], 1);
        }
        $startDate = Carbon::create($data['year'], $data['month'], 1);
        $endDate = $startDate->copy()->endOfMonth();
        $period = CarbonPeriod::create($startDate, $endDate);
        
        foreach ($period as $date) {
            // Skip past dates
            // if ($date->isBefore(Carbon::today())) {
            //     continue;
            // }

            //Skip unwanted weekdays
            if (!in_array($date->format('l'), $data['days'])) {
                continue;
            }

            $event = MastEventManager::whereDate('date', $date->toDateString())
                    ->where(function ($q) use ($data) {
                        $q->where('service_id', $data['service_id'])
                        ->orWhereRaw('FIND_IN_SET(?, service_id)', [$data['service_id']]);
                    })
                    ->first();
            
            if ($event) {
                $event->update([
                    'service_id'     => $data['service_id'],
                    'month_letters'  => $date->format('M'),
                    'month'          => $date->format('m'),
                    'year'           => $date->year,
                    'day'            => $date->format('l'),
                    'no_of_events'   => $data['no_of_events'],
                    'status'         => 1,
                ]);
            } else {
                MastEventManager::create([
                    'service_id'     => $data['service_id'],
                    'date'           => $date->toDateString(),
                    'month_letters'  => $date->format('M'),
                    'month'          => $date->format('m'),
                    'year'           => $date->year,
                    'day'            => $date->format('l'),
                    'no_of_events'   => $data['no_of_events'],
                    'status'         => 1,
                ]);
            }
        }

        return true;
    }
}

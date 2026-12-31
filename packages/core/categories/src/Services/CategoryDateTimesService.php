<?php

namespace Core\Categories\Services;

use Carbon\Carbon;
use Core\Categories\DataResources\Api\CategoryTimeResource;
use Core\Comments\Services\CommentingService;
use Core\Categories\Models\CategoryDateTime;
use Core\Categories\Models\DistrictSlotExclusion;
use Core\Categories\DataResources\CategoryDateTimesResource;
use Core\Orders\Helpers\OrderHelper;
class CategoryDateTimesService
{
    public function __construct(protected CommentingService $commentingService) {}

    public function selectable(string $key, string $value)
    {
        $selected = ['id'];
        if (!in_array($key, [])) {
            $selected[] = $key;
        }
        if (!in_array($value, [])) {
            $selected[] = $value;
        }
        return CategoryDateTime::select($selected)->get();
    }

    public function update($type, $date,$categoryId,$cityId,$times,$newType,$newCategoryId,$newCityId,$newDate = null)
    {
        $record = $this->getForEditQuery($type, $date,$categoryId,$cityId)->get();
        foreach($record as $item){
            $item->delete();
        }
        foreach ($times as $time) {
            CategoryDateTime::create([
                'type'            => $newType,
                'category_id'     => $newCategoryId,
                'city_id'         => $newCityId,
                'date'            => $newDate ?? $date,
                'from'            => $time['from'],
                'to'              => $time['to'],
                'order_count'     => $time['receiver_count'] + $time['delivery_count'],
                'receiver_count'  => $time['receiver_count'],
                'delivery_count'  => $time['delivery_count'],
            ]);
        }
       
    }
    public function delete($type, $date,$categoryId,$cityId)
    {
        $record = $this->getForEditQuery($type, $date,$categoryId,$cityId)->get();
        foreach($record as $item){
            $item->delete();
        }
       
    }

    public function duplicate($type, $date, $categoryId, $cityId, $fromDate, $toDate)
    {
        // Get the original date times for the specified date
        $originalDateTimes = $this->getForEdit($type, $date, $categoryId, $cityId);
        
        if ($originalDateTimes->isEmpty()) {
            throw new \Exception(trans('No date times found for the specified date'));
        }

        // Convert dates to Carbon instances
        $startDate = Carbon::parse($fromDate);
        $endDate = Carbon::parse($toDate);
        $duplicatedCount = 0;

        // Iterate through each date in the range
        while ($startDate->lte($endDate)) {
            $currentDate = $startDate->format('Y-m-d');
            
            // Skip if it's the same as the original date
            if (!Carbon::parse($currentDate)->isSameDay(Carbon::parse($date))) {
                // Delete existing date times for this date if any
                CategoryDateTime::where('type', $type)
                    ->where('date', $currentDate)
                    ->where('category_id', $categoryId)
                    ->where('city_id', $cityId)
                    ->delete();
                
                // Duplicate each time slot to the new date
                foreach ($originalDateTimes as $original) {
                    CategoryDateTime::updateOrCreate([
                        'type'          => $type,
                        'category_id'   => $categoryId,
                        'city_id'       => $cityId,
                        'date'          => $currentDate,
                        'from'          => $original->from,
                        'to'            => $original->to,
                    ], [
                        'order_count'       => $original->order_count,
                        'receiver_count'    => $original->receiver_count,
                        'delivery_count'    => $original->delivery_count,
                    ]);
                }
                
                $duplicatedCount++;
            }
            
            // Move to next day
            $startDate->addDay();
        }

        return $duplicatedCount;
    }

    public function get(int $id)
    {
        return  CategoryDateTime::findOrFail($id);
    }

  
    public function dataTable($draw)
    {
        $totalQuery = CategoryDateTime::selectRaw('1')
            ->groupBy('type', 'date', 'category_id', 'city_id');
        $recordsTotal = \Illuminate\Support\Facades\DB::table(\Illuminate\Support\Facades\DB::raw("({$totalQuery->toSql()}) as sub"))
            ->mergeBindings($totalQuery->getQuery())
            ->count();

        $filteredQuery = CategoryDateTime::selectRaw('1')
            ->groupBy('type', 'date', 'category_id', 'city_id')
            ->search();
        $recordsFiltered = \Illuminate\Support\Facades\DB::table(\Illuminate\Support\Facades\DB::raw("({$filteredQuery->toSql()}) as sub"))
            ->mergeBindings($filteredQuery->getQuery())
            ->count();

        $records = CategoryDateTime::select(['type', 'category_id', 'city_id', 'date'])
            ->groupBy('type','date','category_id','city_id')
            ->with(['category', 'city'])
            ->selectRaw('COUNT(*) as count')
            ->search()->dataTable()->get();

        return [
            'draw'              => $draw,
            'recordsTotal'      => $recordsTotal,
            'recordsFiltered'   => $recordsFiltered,
            'data'              => CategoryDateTimesResource::collection($records)
        ];
    }

    public function order(array $list, $orderBy = 'order')
    {
        foreach ($list as  $value) {
            CategoryDateTime::find($value['id'])->update([$orderBy => $value['order']]);
        }
    }
    public function comment(int $id, string $content, int | null $parent_id)
    {
        return $this->commentingService->comment(
            CategoryDateTime::class,
            $id,
            $content,
            request()->user()->id,
            $parent_id
        );
    }
    public function totalCount()
    {
        return CategoryDateTime::count();
    }
    public function trashCount()
    {
        return CategoryDateTime::onlyTrashed()->count();
    }
    public function getForEditQuery($type, $date,$categoryId,$cityId)
    {
        return CategoryDateTime::where('type', $type)->where('date', $date)->where('category_id', $categoryId)->where('city_id', $cityId);
    }
    public function getForEdit($type, $date,$categoryId,$cityId)
    {
        return $this->getForEditQuery($type, $date,$categoryId,$cityId)->get();
    }
    function createDateTimes($type, $categoryId, $cityId, $dateFrom, $dateTo, $weekends, $offDates, $times)
    {
        $yesterday = Carbon::yesterday()->endOfDay(); // Get yesterday at 23:59:59
        CategoryDateTime::where('type', $type)->whereDate('date', '<=', $yesterday)->forceDelete();
        // Convert input dates to Carbon instances
        $startDate = Carbon::parse($dateFrom);
        $endDate = Carbon::parse($dateTo);

        // Convert weekends to lowercase for case-insensitive comparison
        $weekends = collect($weekends)->map(function ($day) {
            return strtolower($day);
        });

        // Convert off_dates to a collection of Carbon instances
        $offDates = collect($offDates)->map(function ($date) {
            return Carbon::parse($date);
        });

        // Initialize a collection to store the final date-time slots

        // Iterate through each date in the range
        while ($startDate->lte($endDate)) {
            // Check if the current date is a weekend
            $isWeekend = $weekends->contains(strtolower($startDate->englishDayOfWeek));

            // Check if the current date is in the off_dates collection
            $isOffDate = $offDates->contains(function ($offDate) use ($startDate) {
                return $offDate->isSameDay($startDate);
            });

            // If the date is not a weekend and not an off day, process it
            if (!$isWeekend && !$isOffDate) {
                // Loop through each time slot and assign it to the current date
                foreach ($times as $time) {
                    CategoryDateTime::updateOrCreate([
                        'type'          =>  $type,
                        'category_id'   =>  $categoryId,
                        'city_id'       =>  $cityId,
                        'date'          =>  $startDate->toDateString(),
                        'from'          =>  $time['from_time'],
                        'to'            =>  $time['to_time'],
                    ], [
                        'order_count'       =>  $time['receiver_count'] + $time['delivery_count'],
                        'receiver_count'    =>  $time['receiver_count'],
                        'delivery_count'    =>  $time['delivery_count'],
                    ]);
                }
            }

            // Move to the next day
            $startDate->addDay();
        }
    }
    public static function getDateTimes($type, $categoryIds, $address = null)
    {
        if (!isset($address)) {
            $address = auth('api')->user()?->profile;
        }
        // Show every future admin-configured slot for the city/type (no rolling day cap).
        $categoryDates = CategoryDateTime::query()
            ->where('type',OrderHelper::getOrderType($type) )
            ->where(function ($cityQuery) use ($address) {
                $cityQuery->where('city_id', $address->city_id)
                    ->orWhereNull('city_id');
            })
            ->when($categoryIds, function ($query) use ($categoryIds) {
                $query->when(is_array($categoryIds), function ($query) use ($categoryIds) {
                    $query->whereIn('category_id', $categoryIds);
                }, function ($query) use ($categoryIds) {
                    $query->where('category_id', $categoryIds);
                });
            })
            ->when(!isset($categoryIds), function ($query)  {
                $query->whereNull('category_id');
            })
            ->when($address?->district_id, function ($query) use ($address, $type) {
                $query->whereNotExists(function ($exclusionQuery) use ($address, $type) {
                    $exclusionQuery->selectRaw('1')
                        ->from('district_slot_exclusions')
                        ->where('district_slot_exclusions.district_id', $address->district_id)
                        ->where('district_slot_exclusions.type', OrderHelper::getOrderType($type))
                        ->whereColumn('district_slot_exclusions.from', 'category_date_times.from')
                        ->whereColumn('district_slot_exclusions.to', 'category_date_times.to');
                });
            })
            ->where('date', '>=', now()->format('Y-m-d'))
            ->orderBy('date', 'asc')
            ->get();
        $hasCategorySchedules = !empty($categoryIds) && CategoryDateTime::query()
            ->where('type', OrderHelper::getOrderType($type))
            ->where(function ($cityQuery) use ($address) {
                $cityQuery->where('city_id', $address->city_id)
                    ->orWhereNull('city_id');
            })
            ->when(is_array($categoryIds), fn ($query) => $query->whereIn('category_id', $categoryIds), fn ($query) => $query->where('category_id', $categoryIds))
            ->where('date', '>=', now()->format('Y-m-d'))
            ->exists();

        if ($categoryDates->isEmpty() && !$hasCategorySchedules) {
            $categoryDates = CategoryDateTime::query()
                ->where('type', OrderHelper::getOrderType($type))
                ->where(function ($cityQuery) use ($address) {
                    $cityQuery->where('city_id', $address->city_id)
                        ->orWhereNull('city_id');
                })
                ->when($address?->district_id, function ($query) use ($address, $type) {
                    $query->whereNotExists(function ($exclusionQuery) use ($address, $type) {
                        $exclusionQuery->selectRaw('1')
                            ->from('district_slot_exclusions')
                            ->where('district_slot_exclusions.district_id', $address->district_id)
                            ->where('district_slot_exclusions.type', OrderHelper::getOrderType($type))
                            ->whereColumn('district_slot_exclusions.from', 'category_date_times.from')
                            ->whereColumn('district_slot_exclusions.to', 'category_date_times.to');
                    });
                })
                ->whereNull('category_id')
                ->where('date', '>=', now()->format('Y-m-d'))
                ->orderBy('date', 'asc')
                ->get();
        }
        return $categoryDates;
    }

    public static function isDistrictSlotExcluded(int $districtId, string $type, string $from, string $to): bool
    {
        return DistrictSlotExclusion::query()
            ->where('district_id', $districtId)
            ->where('type', OrderHelper::getOrderType($type))
            ->whereTime('from', Carbon::parse($from)->format('H:i:s'))
            ->whereTime('to', Carbon::parse($to)->format('H:i:s'))
            ->exists();
    }
    public static function getDateTimesFormatted($for = 'all', $categoryDates = null){
        if (!$categoryDates) {
            return [];
        }
        $dates = $categoryDates->pluck('date')->unique()->filter()->values()->toArray();
        $dateTimes  =   [];
        CategoryTimeResource::$for = $for;

        // Batch pre-fetch all order representative counts for the date range
        if (!empty($dates)) {
            $minDate = min($dates);
            $maxDate = max($dates);
            $testAccounts = \Core\Settings\Services\SettingsService::getDataBaseSetting('testing_accounts') ?? [];

            CategoryTimeResource::$preloadedCounts = \Core\Orders\Models\OrderRepresentative::whereBetween('date', [$minDate, $maxDate])
                ->whereHas('order', function($orderQuery) use ($testAccounts) {
                    if (!empty($testAccounts)) {
                        $orderQuery->whereNotIn('client_id', $testAccounts);
                    }
                })
                ->selectRaw('date, time, to_time, type, COUNT(DISTINCT order_id) as count')
                ->groupBy('date', 'time', 'to_time', 'type')
                ->get();
        } else {
            CategoryTimeResource::$preloadedCounts = collect();
        }

        foreach ($dates as $date) {
            $times          = $categoryDates->sortBy('from')->filter(function ($item) use ($date) {
                return $item->date == $date;
            });
            $datetime    = [
                'day'   =>  strtolower(Carbon::parse($date)->format('l')),
                'date'  =>  Carbon::parse($date)->format('Y-m-d'),
                'times' =>  array_values(CategoryTimeResource::collection($times)->toArray(request())),
            ];
            $times = $datetime['times'] ?? [];
            $hasAvaliavle = false;
            foreach ($times as $time) {
                if($time['isAvailable']){
                    $hasAvaliavle = true;
                    break;
                }
            }
            if($hasAvaliavle){
                $dateTimes[] = $datetime;
            }
        }

        // Reset static property
        CategoryTimeResource::$preloadedCounts = null;

        return $dateTimes;
    }

    public function restore(int $id){
        $record = CategoryDateTime::onlyTrashed()->findOrFail($id);
        $record->restore();
        return $record;
    }
}

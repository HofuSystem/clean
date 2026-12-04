<?php

namespace Core\Categories\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Categories\Models\CategoryDateTime;
use Core\Categories\Models\DistrictSlotExclusion;
use Core\Info\Models\City;
use Core\Info\Models\District;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DistrictSlotExclusionsController extends Controller
{
    private const ORDER_TYPES = ['clothes', 'services', 'sales', 'maid', 'host'];

    public function index(Request $request): View
    {
        $records = DistrictSlotExclusion::with(['district.translations', 'district.city.translations'])
            ->orderBy('district_id')->orderBy('type')->orderBy('from')->get();

        $groups = $records->groupBy(fn ($record) => $record->district_id . ':' . $record->type)
            ->map(function (Collection $items) {
                $first = $items->first();

                return [
                    'district_id' => $first->district_id,
                    'district' => $first->district,
                    'city_id' => $first->district?->city_id,
                    'type' => $first->type,
                    'slots' => $items->map(fn ($item) => [
                        'from' => substr($item->from, 0, 5),
                        'to' => substr($item->to, 0, 5),
                    ])->values(),
                ];
            })->values();

        $totalGroups = $groups->count();
        $groups = $groups->filter(function (array $group) use ($request) {
            if ($request->filled('city_id') && (string) $group['city_id'] !== (string) $request->input('city_id')) {
                return false;
            }
            if ($request->filled('district_id') && (string) $group['district_id'] !== (string) $request->input('district_id')) {
                return false;
            }
            if ($request->filled('type') && $group['type'] !== $request->input('type')) {
                return false;
            }
            if ($request->filled('slot')) {
                $needle = trim((string) $request->input('slot'));
                $matches = $group['slots']->contains(fn ($slot) => str_contains($slot['from'] . ' ' . $slot['to'], $needle));
                if (!$matches) {
                    return false;
                }
            }

            return true;
        })->sortBy(fn (array $group) => mb_strtolower((string) $group['district']?->translate(app()->getLocale())?->name))
            ->values();

        $filteredCount = $groups->count();

        $title = trans('Excluded delivery periods by neighborhood');
        $screen = 'district-slot-exclusions-index';
        $cities = City::with('translations')->orderBy('id')->get();
        $districts = District::with(['translations', 'city.translations'])->orderBy('city_id')->get();

        return view('categories::pages.district-slot-exclusions.index', compact(
            'title', 'screen', 'groups', 'totalGroups', 'filteredCount', 'records', 'cities', 'districts'
        ));
    }

    public function create(): View
    {
        return $this->formView(false);
    }

    public function edit(District $district, string $type): View
    {
        abort_unless(in_array($type, self::ORDER_TYPES, true), 404);

        $rules = DistrictSlotExclusion::where('district_id', $district->id)->where('type', $type)->get();
        abort_if($rules->isEmpty(), 404);

        $selectedSlots = $rules->map(fn ($rule) => substr($rule->from, 0, 5) . '|' . substr($rule->to, 0, 5))->all();

        return $this->formView(true, [$district->id], $type, $selectedSlots, $district, $type);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedGroup($request);
        $this->assertSlotsConfigured($data['district_ids'], $data['type'], $data['slots']);

        DB::transaction(function () use ($data) {
            $this->storeSlots($data['district_ids'], $data['type'], $data['slots']);
        });

        return redirect()->route('dashboard.district-slot-exclusions.index')->with('success', trans('Slot exclusion saved'));
    }

    public function update(Request $request, District $district, string $type): RedirectResponse
    {
        abort_unless(in_array($type, self::ORDER_TYPES, true), 404);
        $data = $this->validatedGroup($request);
        $this->assertSlotsConfigured($data['district_ids'], $data['type'], $data['slots']);

        DB::transaction(function () use ($district, $type, $data) {
            $districtIds = array_unique(array_merge([(int) $district->id], array_map('intval', $data['district_ids'])));
            DistrictSlotExclusion::whereIn('district_id', $districtIds)->where('type', $type)->delete();
            $this->storeSlots($data['district_ids'], $data['type'], $data['slots']);
        });

        return redirect()->route('dashboard.district-slot-exclusions.index')->with('success', trans('Slot exclusion saved'));
    }

    public function destroy(District $district, string $type): RedirectResponse
    {
        abort_unless(in_array($type, self::ORDER_TYPES, true), 404);
        DistrictSlotExclusion::where('district_id', $district->id)->where('type', $type)->delete();

        return redirect()->route('dashboard.district-slot-exclusions.index')->with('success', trans('Slot exclusion deleted'));
    }

    private function formView(bool $editing, array $districtIds = [], ?string $type = null, array $selectedSlots = [], ?District $district = null, ?string $originalType = null): View
    {
        $title = trans($editing ? 'Edit excluded delivery periods' : 'Add excluded delivery periods');
        $screen = 'district-slot-exclusions-form';
        $districts = District::with(['translations', 'city.translations'])->orderBy('city_id')->get();
        $configuredSlots = CategoryDateTime::query()
            ->whereDate('date', '>=', now()->toDateString())
            ->whereIn('type', self::ORDER_TYPES)
            ->select(['city_id', 'type', 'from', 'to'])
            ->distinct()
            ->get()
            ->map(fn ($slot) => [
                'city_id' => $slot->city_id,
                'type' => $slot->type,
                'from' => substr($slot->from, 0, 5),
                'to' => substr($slot->to, 0, 5),
            ])->values();

        return view('categories::pages.district-slot-exclusions.form', compact(
            'title', 'screen', 'editing', 'district', 'districtIds', 'type', 'originalType', 'districts', 'configuredSlots', 'selectedSlots'
        ));
    }

    private function validatedGroup(Request $request): array
    {
        return $request->validate([
            'district_ids' => ['required', 'array', 'min:1'],
            'district_ids.*' => ['required', 'distinct', 'exists:districts,id'],
            'type' => ['required', Rule::in(self::ORDER_TYPES)],
            'slots' => ['required', 'array', 'min:1'],
            'slots.*' => ['required', 'distinct', 'regex:/^\d{2}:\d{2}\|\d{2}:\d{2}$/'],
        ]);
    }

    private function assertSlotsConfigured(array $districtIds, string $type, array $slots): void
    {
        $districts = District::whereIn('id', $districtIds)->get();
        foreach ($districts as $district) {
            foreach ($slots as $slot) {
                [$from, $to] = explode('|', $slot, 2);
                $exists = CategoryDateTime::query()
                    ->where('type', $type)
                    ->whereTime('from', $from)
                    ->whereTime('to', $to)
                    ->whereDate('date', '>=', now()->toDateString())
                    ->where(fn ($query) => $query->where('city_id', $district->city_id)->orWhereNull('city_id'))
                    ->exists();

                if (!$exists) {
                    throw ValidationException::withMessages([
                        'slots' => trans('Selected periods must be configured for every chosen neighborhood.'),
                    ]);
                }
            }
        }
    }

    private function storeSlots(array $districtIds, string $type, array $slots): void
    {
        foreach ($districtIds as $districtId) {
            foreach ($slots as $slot) {
                [$from, $to] = explode('|', $slot, 2);
                DistrictSlotExclusion::firstOrCreate([
                    'district_id' => $districtId,
                    'type' => $type,
                    'from' => $from,
                    'to' => $to,
                ]);
            }
        }
    }
}

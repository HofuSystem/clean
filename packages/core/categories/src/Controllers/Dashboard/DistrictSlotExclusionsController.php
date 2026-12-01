<?php

namespace Core\Categories\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use Core\Categories\Models\DistrictSlotExclusion;
use Core\Categories\Models\CategoryDateTime;
use Core\Info\Models\District;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DistrictSlotExclusionsController extends Controller
{
    public function index()
    {
        $districts = District::with(['translations', 'city.translations'])->orderBy('city_id')->get();
        $slots = CategoryDateTime::query()
            ->whereDate('date', '>=', now()->toDateString())
            ->select(['city_id', 'type', 'from', 'to'])
            ->distinct()
            ->get()
            ->map(fn ($slot) => [
                'city_id' => $slot->city_id,
                'type' => $slot->type,
                'from' => substr($slot->from, 0, 5),
                'to' => substr($slot->to, 0, 5),
            ])->values();
        $exclusions = DistrictSlotExclusion::with('district.translations', 'district.city.translations')
            ->orderBy('district_id')->orderBy('from')->get();

        return view('categories::pages.district-slot-exclusions.index', compact('districts', 'exclusions', 'slots'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'district_id' => ['required', 'exists:districts,id'],
            'type' => ['required', Rule::in(['clothes', 'services', 'sales', 'maid', 'host'])],
            'slot' => ['required', 'regex:/^\d{2}:\d{2}\|\d{2}:\d{2}$/'],
        ]);

        [$from, $to] = explode('|', $data['slot'], 2);
        $district = District::findOrFail($data['district_id']);
        $slotExists = CategoryDateTime::query()
            ->where('type', $data['type'])
            ->where('from', $from)
            ->where('to', $to)
            ->whereDate('date', '>=', now()->toDateString())
            ->where(function ($query) use ($district) {
                $query->where('city_id', $district->city_id)->orWhereNull('city_id');
            })
            ->exists();

        if (!$slotExists) {
            return back()->withErrors(['slot' => trans('Choose a time slot that is currently configured for this city and order type.')])->withInput();
        }

        DistrictSlotExclusion::firstOrCreate([
            'district_id' => $district->id,
            'type' => $data['type'],
            'from' => $from,
            'to' => $to,
        ]);

        return redirect()->route('dashboard.district-slot-exclusions.index')->with('success', trans('Slot exclusion saved'));
    }

    public function destroy(DistrictSlotExclusion $exclusion)
    {
        $exclusion->delete();

        return redirect()->route('dashboard.district-slot-exclusions.index')->with('success', trans('Slot exclusion deleted'));
    }
}

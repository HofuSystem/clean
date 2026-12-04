@extends('admin::layouts.dashboard')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack mb-4">
        <div class="page-title d-flex align-items-center flex-wrap me-3">
            <h1 class="d-flex align-items-center text-dark fw-bolder fs-3 my-1">{{ $title }}</h1>
            <span class="h-20px border-gray-200 border-start mx-4"></span>
            <ul class="breadcrumb breadcrumb-separatorless fw-bold fs-7 my-1">
                <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}" class="text-muted text-hover-primary">@lang('Home')</a></li>
                <li class="breadcrumb-item"><a href="{{ route('dashboard.district-slot-exclusions.index') }}" class="text-muted text-hover-primary">@lang('Excluded delivery periods by neighborhood')</a></li>
                <li class="breadcrumb-item text-dark">{{ $title }}</li>
            </ul>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">{{ $title }}</h3></div>
        <div class="card-body">
            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <div class="alert d-flex align-items-start gap-2 border mb-4" style="background-color:#f4f6f8;border-color:#e1e5ea!important;color:#4b5563">
                <i class="fa fa-info-circle mt-1" style="color:#6b7280"></i>
                <span>@lang('Choose multiple neighborhoods and periods. The selected periods apply to every chosen neighborhood and repeat daily. Excluded periods are unavailable for both pickup and delivery.')</span>
            </div>

            <form method="POST" action="{{ $editing ? route('dashboard.district-slot-exclusions.update', ['district' => $district->id, 'type' => $originalType]) : route('dashboard.district-slot-exclusions.store') }}">
                @csrf
                @if ($editing) @method('PUT') @endif
                @php($selectedDistrictIds = array_map('strval', old('district_ids', $districtIds)))
                <div class="row g-4">
                    <div class="col-lg-6">
                        <label class="form-label required" for="district_ids">@lang('Neighborhoods')</label>
                        <select class="form-select" name="district_ids[]" id="district_ids" multiple required data-placeholder="@lang('Choose neighborhoods')">
                            @foreach ($districts as $item)
                                <option value="{{ $item->id }}" data-city="{{ $item->city_id }}" @selected(in_array((string) $item->id, $selectedDistrictIds, true))>
                                    {{ $item->city?->translate(app()->getLocale())?->name }} — {{ $item->translate(app()->getLocale())?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-lg-6">
                        <label class="form-label required" for="type">@lang('Order type')</label>
                        <select class="form-select advance-select" name="type" id="type" required>
                            <option value="">@lang('Choose order type')</option>
                            @foreach (['clothes', 'services', 'sales', 'maid', 'host'] as $orderType)
                                <option value="{{ $orderType }}" @selected(old('type', $type) === $orderType)>@lang($orderType)</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <label class="form-label required mb-0">@lang('Delivery periods to exclude')</label>
                            <div class="d-flex gap-2">
                                <button class="btn btn-sm btn-light-primary" type="button" id="selectAllSlots">@lang('Select all')</button>
                                <button class="btn btn-sm btn-light" type="button" id="clearSlots">@lang('Clear selection')</button>
                            </div>
                        </div>
                        <div id="slotsContainer" class="border rounded p-3 bg-white" style="min-height: 130px; max-height: 360px; overflow-y: auto">
                            <p class="text-muted mb-0" id="slotsHint">@lang('Choose neighborhoods and order type to show common delivery periods.')</p>
                            <div class="row g-2" id="slotsList"></div>
                        </div>
                        <div class="small mt-2 fw-semibold" style="color:#5b6472">
                            @lang('Selected periods will be unavailable for both pickup and delivery in every chosen neighborhood.')
                            <span id="selectedSlotCount"></span>
                        </div>
                    </div>

                    <div class="col-12 d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('dashboard.district-slot-exclusions.index') }}" class="btn btn-light">@lang('Cancel')</a>
                        <button class="btn btn-primary" type="submit"><i class="fa fa-save"></i> @lang('Save')</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (() => {
        const districts = document.getElementById('district_ids');
        const type = document.getElementById('type');
        const list = document.getElementById('slotsList');
        const hint = document.getElementById('slotsHint');
        const selectedCount = document.getElementById('selectedSlotCount');
        const configuredSlots = @json($configuredSlots);
        const selectedSlots = new Set(@json(old('slots', $selectedSlots)));
        const labels = {
            choose: @json(trans('Choose neighborhoods and order type to show common delivery periods.')),
            empty: @json(trans('No common delivery periods are configured for all chosen neighborhoods.')),
            selected: @json(trans('selected'))
        };

        const getDistrictOptions = () => [...districts.selectedOptions].filter(option => option.value);
        const updateCount = () => {
            const count = list.querySelectorAll('input[name="slots[]"]:checked').length;
            selectedCount.textContent = count ? `(${count} ${labels.selected})` : '';
        };

        const renderSlots = () => {
            const cityIds = [...new Set(getDistrictOptions().map(option => option.dataset.city).filter(Boolean))];
            list.replaceChildren();
            if (!cityIds.length || !type.value) {
                hint.textContent = labels.choose;
                hint.hidden = false;
                updateCount();
                return;
            }

            const cityPeriodSets = cityIds.map(cityId => new Set(configuredSlots
                .filter(item => item.type === type.value && (!item.city_id || String(item.city_id) === cityId))
                .map(item => `${item.from}|${item.to}`)));
            const commonPeriodKeys = cityPeriodSets.length
                ? [...cityPeriodSets[0]].filter(key => cityPeriodSets.every(periodSet => periodSet.has(key)))
                : [];
            const periods = [...new Map(configuredSlots
                .filter(item => item.type === type.value && commonPeriodKeys.includes(`${item.from}|${item.to}`))
                .map(item => [`${item.from}|${item.to}`, item])).values()]
                .sort((a, b) => a.from.localeCompare(b.from));

            hint.hidden = periods.length > 0;
            if (!periods.length) hint.textContent = labels.empty;
            periods.forEach(period => {
                const value = `${period.from}|${period.to}`;
                const wrapper = document.createElement('div');
                wrapper.className = 'col-sm-6 col-lg-4 col-xl-3';
                const label = document.createElement('label');
                label.className = 'form-check form-check-custom form-check-solid border rounded bg-white p-3 h-100';
                label.style.cursor = 'pointer';
                const input = document.createElement('input');
                input.className = 'form-check-input me-2';
                input.type = 'checkbox';
                input.name = 'slots[]';
                input.value = value;
                input.checked = selectedSlots.has(value);
                input.addEventListener('change', () => {
                    if (input.checked) selectedSlots.add(value);
                    else selectedSlots.delete(value);
                    updateCount();
                });
                const text = document.createElement('span');
                text.className = 'form-check-label fw-bold';
                text.textContent = `${period.from} – ${period.to}`;
                label.append(input, text);
                wrapper.append(label);
                list.append(wrapper);
            });
            updateCount();
        };

        document.getElementById('selectAllSlots').addEventListener('click', () => {
            list.querySelectorAll('input[name="slots[]"]').forEach(input => {
                input.checked = true;
                selectedSlots.add(input.value);
            });
            updateCount();
        });
        document.getElementById('clearSlots').addEventListener('click', () => {
            list.querySelectorAll('input[name="slots[]"]').forEach(input => input.checked = false);
            selectedSlots.clear();
            updateCount();
        });
        document.addEventListener('DOMContentLoaded', () => {
            let previousType = type.value;
            const typeChanged = () => {
                if (type.value !== previousType) selectedSlots.clear();
                previousType = type.value;
                renderSlots();
            };
            if (window.jQuery && jQuery.fn.select2) {
                if (!jQuery(districts).hasClass('select2-hidden-accessible')) {
                    jQuery(districts).select2({ width: '100%', placeholder: districts.dataset.placeholder });
                }
                jQuery(districts).on('change', renderSlots);
                jQuery(type).on('change', typeChanged);
            } else {
                districts.addEventListener('change', renderSlots);
                type.addEventListener('change', typeChanged);
            }
            renderSlots();
        });
    })();
</script>
@endsection

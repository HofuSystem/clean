@extends('admin::layouts.dashboard')

@section('content')
<div class="container-fluid flex-grow-1 container-p-y">
    <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
        <div data-kt-swapper="true" data-kt-swapper-mode="prepend" data-kt-swapper-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}" class="page-title d-flex align-items-center flex-wrap me-3 mb-5 mb-lg-0">
            <h1 class="d-flex align-items-center text-dark fw-bolder fs-3 my-1">{{ $title }}</h1>
            <span class="h-20px border-gray-200 border-start mx-4"></span>
            <ul class="breadcrumb breadcrumb-separatorless fw-bold fs-7 my-1">
                <li class="breadcrumb-item text-muted"><a href="{{ route('dashboard.index') }}" class="text-muted text-hover-primary">@lang('Home')</a></li>
                <li class="breadcrumb-item text-muted">@lang('App Settings')</li>
                <li class="breadcrumb-item text-dark">{{ $title }}</li>
            </ul>
        </div>
    </div>

    <div class="container-fluid">
        <div class="card">
            <div class="card-header row">
                <div class="card-title col-md-6">
                    <div class="form-group d-flex justify-content-center align-items-center">
                        <label class="text-dark fw-bold" for="visible_cols">@lang('visible cols')</label>
                        <select class="form-control mx-3" data-control="select2" name="visible_cols" id="visible_cols" multiple></select>
                    </div>
                </div>
                <div class="card-toolbar col-md-6">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex flex-wrap gap-2">
                            <div class="border border-dashed border-success text-success rounded p-2 fw-bolder">{{ $totalGroups }} @lang('groups')</div>
                            <div class="border border-dashed border-primary text-primary rounded p-2 fw-bolder">{{ $records->count() }} @lang('Excluded periods')</div>
                        </div>
                        <a href="{{ route('dashboard.district-slot-exclusions.create') }}" class="btn-operation">
                            <i class="fas fa-plus-circle"></i><span>@lang('create new')</span>
                        </a>
                    </div>
                </div>
            </div>

            <div class="container-fluid mt-1">
                <button class="btn btn-primary mb-1" type="button" data-bs-toggle="collapse" data-bs-target="#slotExclusionFilters" aria-expanded="{{ request()->hasAny(['city_id', 'district_id', 'type', 'slot']) ? 'true' : 'false' }}" aria-controls="slotExclusionFilters">
                    <i class="fas fa-filter"></i> {{ trans('open filters of data') }}
                </button>
                <div class="collapse {{ request()->hasAny(['city_id', 'district_id', 'type', 'slot']) ? 'show' : '' }}" id="slotExclusionFilters">
                    <form method="GET" action="{{ route('dashboard.district-slot-exclusions.index') }}" class="p-2 row" data-kt-user-table-filter="form">
                        <div class="col-md-6 mb-2">
                            <label for="filter_city_id">@lang('city')</label>
                            <select class="form-select filter-input advance-select" name="city_id" id="filter_city_id">
                                <option value="">@lang('all cities')</option>
                                @foreach ($cities as $city)
                                    <option value="{{ $city->id }}" @selected((string) request('city_id') === (string) $city->id)>{{ $city->translate(app()->getLocale())?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="filter_district_id">@lang('Neighborhood')</label>
                            <select class="form-select filter-input advance-select" name="district_id" id="filter_district_id">
                                <option value="">@lang('all neighborhoods')</option>
                                @foreach ($districts as $district)
                                    <option value="{{ $district->id }}" data-city="{{ $district->city_id }}" @selected((string) request('district_id') === (string) $district->id)>{{ $district->city?->translate(app()->getLocale())?->name }} — {{ $district->translate(app()->getLocale())?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="filter_type">@lang('Order type')</label>
                            <select class="form-select filter-input advance-select" name="type" id="filter_type">
                                <option value="">@lang('all types')</option>
                                @foreach (['clothes', 'services', 'sales', 'maid', 'host'] as $orderType)
                                    <option value="{{ $orderType }}" @selected(request('type') === $orderType)>@lang($orderType)</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 mb-2">
                            <label for="filter_slot">@lang('time period')</label>
                            <input class="form-control filter-input" type="time" name="slot" id="filter_slot" value="{{ request('slot') }}">
                        </div>
                        <div class="col-12 d-flex justify-content-end">
                            <a href="{{ route('dashboard.district-slot-exclusions.index') }}" class="btn btn-light fw-bold me-2 px-6">@lang('Reset')</a>
                            <button type="submit" class="btn btn-primary fw-bold px-6">@lang('Apply')</button>
                        </div>
                    </form>
                </div>
            </div>

            @if (session('success'))
                <div class="alert alert-success mx-4">{{ session('success') }}</div>
            @endif

            <div class="card-body pt-0 table-responsive">
                <table class="table align-middle text-center table-row-dashed fs-6 gy-5" id="slot-exclusion-table">
                    <thead class="table-primary">
                        <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0">
                            <th class="text-center" style="padding: 14px 10px">@lang('city')</th>
                            <th class="text-center" style="padding: 14px 10px">@lang('Neighborhood')</th>
                            <th class="text-center" style="padding: 14px 10px">@lang('Order type')</th>
                            <th class="text-center" style="padding: 14px 10px">@lang('Excluded periods')</th>
                            <th class="text-center" style="padding: 14px 10px">@lang('Actions')</th>
                        </tr>
                    </thead>
                    <tbody class="text-gray-600 fw-bold">
                        @forelse ($groups as $group)
                            <tr>
                                <td>{{ $group['district']?->city?->translate(app()->getLocale())?->name ?? '—' }}</td>
                                <td>{{ $group['district']?->translate(app()->getLocale())?->name ?? '—' }}</td>
                                <td>@lang($group['type'])</td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-center gap-2">
                                        @foreach ($group['slots'] as $slot)
                                            <span class="badge bg-light-primary text-primary">{{ $slot['from'] }} – {{ $slot['to'] }}</span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <div class="d-flex justify-content-center align-items-center">
                                        <a class="btn-operation d-flex justify-content-center align-items-center mx-1" href="{{ route('dashboard.district-slot-exclusions.edit', ['district' => $group['district_id'], 'type' => $group['type']]) }}" title="@lang('edit')" aria-label="@lang('edit')"><i class="fa fa-edit"></i><span>@lang('edit')</span></a>
                                        <form method="POST" action="{{ route('dashboard.district-slot-exclusions.destroy', ['district' => $group['district_id'], 'type' => $group['type']]) }}" onsubmit="return confirm('{{ trans('Are you sure?') }}')">
                                            @csrf @method('DELETE')
                                            <button class="btn-operation d-flex justify-content-center align-items-center mx-1" type="submit" title="@lang('delete')" aria-label="@lang('delete')"><i class="fa fa-trash"></i><span>@lang('delete')</span></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<script>
    (() => {
        const city = document.getElementById('filter_city_id');
        const district = document.getElementById('filter_district_id');
        const syncDistricts = () => {
            const cityId = city.value;
            [...district.options].forEach((option, index) => {
                if (index > 0) option.hidden = Boolean(cityId && option.dataset.city !== cityId);
            });
            if (district.selectedOptions[0]?.hidden) district.value = '';
        };
        city.addEventListener('change', syncDistricts);
        syncDistricts();
    })();
</script>
@endsection

@push('js')
<script>
    $(function () {
        if (!$.fn.DataTable) return;
        const table = $('#slot-exclusion-table').DataTable({
            dom: "<'d-flex justify-content-between align-items-center mb-2'<'dt-buttons'B><'dt-length'l>>rtip",
            lengthMenu: [[25, 50, 100, 300, 500, -1], [25, 50, 100, 300, 500, @json(trans('all'))]],
            pageLength: 25,
            buttons: [
                { extend: 'copy', text: @json(trans('copy')) },
                { extend: 'csv', text: 'CSV' },
                { extend: 'excel', text: 'Excel' },
                { extend: 'pdf', text: 'PDF' },
                { extend: 'print', text: @json(trans('print')) }
            ],
            language: $('html').attr('lang') === 'ar' ? {
                processing: 'جاري التحميل...', lengthMenu: 'أظهر _MENU_ مدخلات', zeroRecords: 'لم يتم العثور على أية سجلات',
                info: 'إظهار _START_ إلى _END_ من أصل _TOTAL_ مدخل', infoEmpty: 'يعرض 0 إلى 0 من أصل 0 سجل',
                infoFiltered: '(منتقاة من مجموع _MAX_ مُدخل)', search: 'ابحث:', emptyTable: @json(trans('No excluded delivery periods')),
                paginate: { first: 'الأول', previous: 'السابق', next: 'التالي', last: 'الأخير' }
            } : {}
        });

        const visibleColumns = $('#visible_cols');
        table.columns().every(function (index) {
            visibleColumns.append(new Option($(this.header()).text().trim(), index, true, true));
        });
        if ($.fn.select2) visibleColumns.select2({ width: '100%' });
        visibleColumns.on('change', function () {
            const selected = new Set($(this).val() || []);
            table.columns().every(function (index) { this.visible(selected.has(String(index))); });
        });
    });
</script>
@endpush

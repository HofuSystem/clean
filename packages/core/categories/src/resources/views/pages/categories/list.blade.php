@extends('admin::layouts.dashboard')
@section('content')
    <!--end::Header-->

    <!--begin::Content-->
    <div class="container-fluid flex-grow-1 container-p-y " >
     
        <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
            <!--begin::Page title-->
            <div data-kt-swapper="true" data-kt-swapper-mode="prepend"
                data-kt-swapper-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                class="page-title d-flex align-items-center flex-wrap me-3 mb-5 mb-lg-0">
                <!--begin::Title-->
                <h1 class="d-flex align-items-center text-dark fw-bolder fs-3 my-1">{{ $title }}</h1>
                <!--end::Title-->
                <!--begin::Separator-->
                <span class="h-20px border-gray-200 border-start mx-4"></span>
                <!--end::Separator-->
                <!--begin::Breadcrumb-->
                <ul class="breadcrumb breadcrumb-separatorless fw-bold fs-7 my-1">
                    <!--begin::Item-->
                    <li class="breadcrumb-item text-muted">
                        <a href="{{ route('dashboard.index') }}" class="text-muted text-hover-primary">@lang('Home')</a>
                    </li>
                    <!--end::Item-->

                    <!--begin::Item-->
                    <li class="breadcrumb-item text-muted">@lang($type)</li>
                    <!--end::Item-->

                    <!--begin::Item-->
                    <li class="breadcrumb-item text-dark">{{ $title }}</li>
                    <!--end::Item-->
                </ul>
                <!--end::Breadcrumb-->
            </div>
            <!--end::Page title-->

        </div>
        <!--begin::Container-->
        <div  class="container-fluid">
            <!--begin::Card-->
            <div class="card">
                <!--begin::Card header-->
                <div class="card-header row">
                    <!--begin::Card title-->
                    <div class="card-title col-md-6 ">
                        <!--begin::cols-->
                        <div class="form-group d-flex justify-content-center">
                            <label class="text-dark fw-bold" for="visible_cols"> @lang('visible cols')</label>
                            <select class="form-control mx-3" data-control="select2" name="visible_cols"
                                id="visible_cols" multiple></select>
                        </div>
                        <!--end::cols-->
                    </div>
                    <!--begin::Card title-->
                    <!--begin::Card toolbar-->
                    <div class="card-toolbar col-md-6">
                        <!--begin::Toolbar-->

                        <div  data-kt-user-table-toolbar="base">
                            <div class="d-flex justify-content-between">
                                <div class="">
                                    <div class="d-flex">
                                     
                                        <!--begin::Stat-->
                                        <div class="border border-dashed border-success text-success rounded mx-1 p-2">
                                            <a href="{{ route(request()->routeIs('dashboard.categories.nano*') ? 'dashboard.categories.nano' : 'dashboard.'.$type.'.index') }}">
                                            <div class="fw-bolder fs-5 text-success" > 
                                                {{ $total }} 
                                                <i class="fas fa-list-alt"></i>
                                                @lang("Total")
                                            </div>
                                            </a>
                                        </div>
                                        <!--end::Stat-->
                                        <!--begin::Stat-->
                                        <div class="border border-dashed border-danger  text-danger rounded mx-1 p-2">
                                            <a href="{{ route(request()->routeIs('dashboard.categories.nano*') ? 'dashboard.categories.nano' : 'dashboard.'.$type.'.index',['trash' => 1]) }}">
                                            <div class="fw-bolder fs-5 text-danger" >
                                                {{ $trash }}
                                                <i class="fas fa-trash-alt"></i>
                                               @lang('Trash')
                                            </div>
                                            </a>
                                        </div>
                                        <!--end::Stat-->
                                    </div>
                                </div>
                                <div class="d-flex flex-wrap">
                                    @can('dashboard.'.$type.'.export')
                                    <a href="{{ route('dashboard.'.$type.'.export') }}" id="export" type="button"
                                        class="btn-operation ">
                                        <i class="fas fa-upload"></i>
                                        <span>
                                            @lang('Export Report')
                                        </span>
                                    </a>
                                @endcan
                                @can('dashboard.'.$type.'.import')
                                    <a href="{{ route('dashboard.'.$type.'.import') }}"
                                        class="btn-operation">
                                        <i class="fas fa-file-import"></i>
                                        <span>
                                            @lang('import list')
                                        </span>
                                    </a>
                                @endcan
                                <!--begin::Add -->
                                @unless(request()->routeIs('dashboard.categories.nano*'))
@can('dashboard.'.$type.'.create')
                                    <a href="{{ !empty($isSales) ? route('dashboard.categories.sales.create') : route('dashboard.'.$type.'.create') }}"
                                        class="btn-operation ">
                                        <i class="fas fa-plus-circle"></i>
                                        <span>
                                            @lang('create new')
                                        </span>
                                    </a>
                                @endcan
@endunless
                                </div>

                            </div>
                        </div>
                        <!--end::Toolbar-->
                        <!--begin::Group actions-->
                        <div class="d-flex justify-content-end align-items-center d-none"
                            data-kt-user-table-toolbar="selected">
                            <div class="border border-warning border-dashed rounded text-warning  p-2 mx-1">
                                <span class="me-2" data-kt-user-table-select="selected_count"></span>@lang('Selected')
                            </div>
                            <button type="button" class="btn btn-primary"
                                data-kt-user-table-select="delete_selected">@lang('Delete Selected')</button>
                        </div>
                        <!--end::Group actions-->
                    </div>

                    <!--end::Card toolbar-->
                </div>

                <!--begin::Content-->
                <div class="container-fluid mt-1">
                    <button class="btn btn-primary mb-1" type="button" data-bs-toggle="collapse"
                        data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                        <i class="fas fa-filter"></i>
                        {{ trans('open filters of data') }}
                    </button>
                    <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link  type-switch active" id="pills-type-tab" data-bs-toggle="pill"
                                data-bs-target="#pills-type" type="button" role="tab"
                                aria-controls="pills-type" aria-selected="true">{{ trans('All') }}</button>
                        </li>
                        @foreach ($types as $sType)
                                <li class="nav-item" role="presentation">
                                    <button data-type="{{ $sType }}" class="nav-link  type-switch" id="pills-{{ $sType }}-tab"
                                        data-bs-toggle="pill" data-bs-target="#pills-{{ $sType }}" type="button" role="tab"
                                        aria-controls="pills-{{ $sType }}" aria-selected="true">{{ trans($sType) }}</button>
                                </li>
                        @endforeach
                     


                    </ul>
                    <div class="accordion" id="accordionExample">
                        <div class="accordion-item">
                            <div id="collapseOne" class="accordion-collapse collapse" aria-labelledby="headingOne"
                                data-bs-parent="#accordionExample">

                                <div class="p-1 row" data-kt-user-table-filter="form">

                                    
                                        <div class="col-md-6 mb-1">
                                            <label for="name"> @lang("name") </label>
                                            <input type="text" name="name" class="form-control filter-input"
                                                placeholder="@lang("search for name") " value="{{ request("name") }}">
                                        </div>
                                        <div class="col-md-6 mb-1">
                                        <label for="intro"> @lang("intro") </label>
                                        <input type="number" name="intro" class="form-control filter-input"
                                            placeholder="@lang("search for intro") " value="{{ request("intro") }}">
                                        </div>
                                        <div class="col-md-6 mb-1">
                                            <label for="type">@lang("type")</label>
                                            <select class="custom-select filter-input form-select advance-select" name="type" id="type">
                                                @if(request()->routeIs('dashboard.categories.nano*'))
<option value="nano" selected>النانو</option>
@elseif(isset($isSales) && $isSales)
                                                    <option value="sales" selected>{{trans("sales")}}</option>
                                                @else
                                                    <option value=""> @lang("select type")</option><option value="clothes" @selected("clothes" == request("type")) >{{trans("clothes")}}</option><option value="services" @selected("services" == request("type")) >{{trans("services")}}</option><option value="maid" @selected("maid" == request("type")) >{{trans("maid")}}</option><option value="host" @selected("host" == request("type")) >{{trans("host")}}</option>
                                                @endif
                                            </select>
                                        </div>
                                    
                                     
                                        <div class="col-md-6 mb-1">
                                            <label for="status">@lang("status")</label>
                                            <select class="custom-select filter-input form-select advance-select" name="status" id="status">
                                                <option value=""> @lang("select status")</option><option value="active" @selected("active" == request("status")) >{{trans("active")}}</option><option value="not-active" @selected("not-active" == request("status")) >{{trans("not active")}}</option>
                                            </select>
                                        </div>
                                    
                                        <div class="col-md-6 mb-1">
                                            <label for="parent_id">@lang("Parent Category")</label>
                                            <select class="custom-select filter-input form-select advance-select" name="parent_id" id="parent_id">
                                                
                                                <option  value="" > @lang("select parents")</option>
                                                @foreach($parents as $item)
                                                    <option value="{{$item->id }}" @selected($item->id  == request("parent_id")) >@lang($item->name)</option>
                                                @endforeach
            
                                            </select>
                                        </div>
                                    
                                        <div class="col-md-6 mb-1">
                                            <label for="cities">@lang("city")</label>
                                            <select class="custom-select filter-input form-select advance-select" name="cities" id="cities">
                                                
                                                <option  value="" > @lang("select cities")</option>
                                                @foreach($cities as $item)
                                                    <option value="{{$item->id }}" @selected($item->id  == request("city_id")) >@lang($item->name)</option>
                                                @endforeach
            
                                            </select>
                                        </div>
                                    
                                        <div class="col-md-6 mb-1">
                                        <label for="created_at"> @lang("Create Date from") </label>
                                        <input type="datetime-local" name="from_created_at" class="form-control filter-input"
                                            placeholder="@lang("search for Create Date") " value="{{ request("created_at") }}">
                                            </div>
                                            <div class="col-md-6 mb-1">
                                            <label for="created_at"> @lang("Create Date to") </label>
                                            <input type="datetime-local" name="to_created_at" class="form-control filter-input"
                                                placeholder="@lang("search for Create Date") " value="{{ request("created_at") }}">
                                        </div>
                                        
                                    <!--begin::Actions-->
                                    <div class=" d-flex justify-content-end">
                                        <button type="reset"
                                            class="btn btn-light btn-active-light-primary fw-bold me-2 px-6"
                                            data-kt-menu-dismiss="true"
                                            data-kt-user-table-filter="reset">@lang('Reset')</button>
                                        <button type="submit" class="btn btn-primary fw-bold px-6"
                                            data-kt-menu-dismiss="true"
                                            data-kt-user-table-filter="filter">@lang('Apply')</button>
                                    </div>
                                    <!--end::Actions-->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!--end::Content-->

                <!--end::Card header-->
                <!--begin::Card body-->
                <div class="card-body pt-0 table-responsive table-responsive">
                    <!--begin::Table-->
                    <table class="table align-middle text-center table-row-dashed fs-6 gy-5" id="view-datatable"
                        data-load="{{ route(Route::currentRouteName(),['trash' => request()->trash]) }}">
                        <!--begin::Table head-->
                        <thead class="table-primary">
                            <!--begin::Table row-->
                            <tr class="text-start text-muted fw-bolder fs-7 text-uppercase gs-0">
                                
                                <th class="w-10px pe-2" data-name="select_switch">
                                    <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                    <input class="form-check-input" type="checkbox" data-kt-check="true" data-kt-check-target="#view-datatable .form-check-input" value="1">
                                    </div>
                                </th>
                                <th class="text-center p-0" data-name="id">@lang("id")</th>

                                
                                <th class="text-center p-0" data-name="name">@lang("name")</th>
                                <th class="text-center p-0" data-name="image">@lang("image")</th>
                                <th class="text-center p-0" data-name="desc">@lang("desc")</th>
                                <th class="text-center p-0" data-name="type">@lang("type")</th>
                                <th class="text-center p-0" data-name="delivery_price">@lang("delivery price")</th>
                                <th class="text-center p-0" data-name="sort">@lang("sort")</th>
                                <th class="text-center p-0" data-name="is_package">@lang("is package")</th>
                                <th class="text-center p-0" data-name="status">@lang("status")</th>
                                @if (in_array($type ,["sub-categories","sub-services"]))
                                    <th class="text-center p-0" data-name="parent_id">@lang("Parent Category")</th>
                                @endif
                                <th class="text-center p-0" data-name="for_all_cities">@lang("for_all_cities")</th>
                                <th class="text-center p-0" data-name="cities">@lang("cities")</th>
                                <th class="text-center p-0" data-name="actions">@lang("Actions")</th>

                            </tr>
                            <!--end::Table row-->
                        </thead>
                        <!--end::Table head-->
                        <!--begin::Table body-->
                        <tbody class="text-gray-600 fw-bold">

                        </tbody>
                        <!--end::Table body-->
                    </table>
                    <!--end::Table-->
                </div>
                <!--end::Card body-->
            </div>
            <!--end::Card-->
        </div>
        <!--end::Container-->
        <!--end::Post-->
    </div>
    <!--end::Content-->
@endsection
@push('css')

@endpush
@push('js')
<script>
    var deleteUrl = "{{ route('dashboard.'.$type.'.delete', ['id'=>'%s','trash'=>request()->trash]) }}"
    $(document).ready(function() {
        $(".type-switch").click(function() {

            var type = $(this).data("type");
            if (type == "all") {
                $(".filter-input").val("");
            } else {
                $(".filter-input").val("").trigger("change");
                $(".filter-input[name='type']").val(type).trigger("change");
            }
            $('[data-kt-user-table-filter="filter"]').trigger('click');

        });
    });
</script>
@endpush

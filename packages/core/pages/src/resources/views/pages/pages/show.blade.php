
@extends('admin::layouts.dashboard')
@section('content')
    @php
        $isBlogIndex = $item->isBlogIndex();
    @endphp
    <!--end::Header-->
    <!--begin::Content-->
    <div class="content d-flex flex-column flex-column-fluid" id="kt_content">
        <!--begin::Toolbar-->
        <div class="toolbar my-3" id="kt_toolbar">
            <!--begin::Container-->
            <div id="kt_toolbar_container" class="container-fluid d-flex flex-stack">
                <!--begin::Page title-->
                <div data-kt-swapper="true" data-kt-swapper-mode="prepend"
                    data-kt-swapper-parent="{default: '#kt_content_container', 'lg': '#kt_toolbar_container'}"
                    class="page-title d-flex align-items-center flex-wrap me-3 mb-5 mb-lg-0">
                    <!--begin::Title-->
                    <h1 class="d-flex align-items-center text-dark fw-bolder fs-3 my-1"></h1>
                    <!--end::Title-->
                    <!--begin::Separator-->
                    <span class="h-20px border-gray-200 border-start mx-4"></span>
                    <!--end::Separator-->
                    <!--begin::Breadcrumb-->
                    <ul class="breadcrumb breadcrumb-separatorless fw-bold fs-7 my-1">
                        <!--begin::Item-->
                        <li class="breadcrumb-item text-muted">
                            <a href=""
                                class="text-muted text-hover-primary">@lang('Home')</a>
                        </li>
                        <!--end::Item-->

                        <!--begin::Item-->
                        <li class="breadcrumb-item text-muted">
                            <a href="{{ route('dashboard.pages.index') }}" class="text-muted text-hover-primary">@lang('pages')</a>
                        </li>
                        <!--end::Item-->

                        @isset($parentPage)
                            <li class="breadcrumb-item text-muted">
                                <a href="{{ route('dashboard.pages.show', $parentPage->id) }}#child-pages">{{ $parentPage->title ?: $parentPage->slug }}</a>
                            </li>
                        @endisset
                        <!--begin::Item-->
                        <li class="breadcrumb-item text-dark">{{ $title }}</li>
                        <!--end::Item-->
                    </ul>
                    <!--end::Breadcrumb-->
                </div>
                <!--end::Page title-->

            </div>
            <!--end::Container-->
        </div>
        <!--end::Toolbar-->
        <!--begin::Post-->
        <div class="post d-flex flex-column-fluid" id="kt_post">
            <!--begin::Container-->
            <div id="kt_content_container" class="container-fluid">
                <!--begin::Card-->
                <div class="card show-page">

            <div class="card">
                <div class="card-body row">

            <div class="form-group mb-3 col-md-12">
                <label>{{ trans("slug") }}</label><p>{{ $item->slug ?? 'N/A' }}</p>
            </div>

            <div class="col-12 row mt-5">
                <ul class="nav nav-tabs" id="languageTabs" role="tablist">

                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="title-en-tab" data-bs-toggle="tab" data-bs-target="#title-en" type="button" role="tab" aria-controls="title-en" aria-selected="true">
                        {{ trans("English") }}
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button class="nav-link " id="title-fr-tab" data-bs-toggle="tab" data-bs-target="#title-fr" type="button" role="tab" aria-controls="title-fr" aria-selected="false">
                        {{ trans("arabic") }}
                    </button>
                </li>

                </ul>
                <div class="tab-content mt-3" id="languageTabsContent">

                <div class="tab-pane fade show active" id="title-en" role="tabpanel" aria-labelledby="en-tab">

            <div class="form-group mb-3 col-md-12">
                <label>{{ trans("title") }}</label><p>{{ $isBlogIndex ? $item->blogIntroduction('en')['title'] : ($item?->translate('en')?->title ?? 'N/A') }}</p>
            </div>

                </div>

                <div class="tab-pane fade " id="title-fr" role="tabpanel" aria-labelledby="fr-tab">

            <div class="form-group mb-3 col-md-12">
                <label>{{ trans("title") }}</label><p>{{ $isBlogIndex ? $item->blogIntroduction('ar')['title'] : ($item?->translate('ar')?->title ?? 'N/A') }}</p>
            </div>

                </div>

                </div>
            </div>

            <div class="col-12 row mt-5">
                <ul class="nav nav-tabs" id="languageTabs" role="tablist">

                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="description-en-tab" data-bs-toggle="tab" data-bs-target="#description-en" type="button" role="tab" aria-controls="description-en" aria-selected="true">
                        {{ trans("English") }}
                    </button>
                </li>

                <li class="nav-item" role="presentation">
                    <button class="nav-link " id="description-fr-tab" data-bs-toggle="tab" data-bs-target="#description-fr" type="button" role="tab" aria-controls="description-fr" aria-selected="false">
                        {{ trans("arabic") }}
                    </button>
                </li>

                </ul>
                <div class="tab-content mt-3" id="languageTabsContent">

                <div class="tab-pane fade show active" id="description-en" role="tabpanel" aria-labelledby="en-tab">

            <div class="form-group mb-3 col-md-12">
                <label>{{ $isBlogIndex ? (app()->isLocale('ar') ? 'العنوان الفرعي' : 'Subtitle') : trans("description") }}</label>
                <p>{{ $isBlogIndex ? $item->blogIntroduction('en')['subtitle'] : ($item?->translate('en')?->description ?? 'N/A') }}</p>
            </div>

                </div>

                <div class="tab-pane fade " id="description-fr" role="tabpanel" aria-labelledby="fr-tab">

            <div class="form-group mb-3 col-md-12">
                <label>{{ $isBlogIndex ? (app()->isLocale('ar') ? 'العنوان الفرعي' : 'Subtitle') : trans("description") }}</label>
                <p>{{ $isBlogIndex ? $item->blogIntroduction('ar')['subtitle'] : ($item?->translate('ar')?->description ?? 'N/A') }}</p>
            </div>

                </div>

                </div>
            </div>

            <div class="form-group mb-3 col-md-12">
                <label>{{ trans("image") }}</label><div class="input-gallery "><div class="img-row " >{!!  Core\MediaCenter\Helpers\MediaCenterHelper::getImagesHtml($item->image) !!}</div></div>
            </div>

            <div class="form-group mb-3 col-md-12">
                <label>{{ trans("is active") }}</label><p>{{ $item->is_active ?? 'N/A' }}</p>
            </div>

        @unless ($isBlogIndex)
        <div class="mt-3">
            <h3>{{ trans('sections') }}</h3>
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>{{ trans('title (en)') }}</th><th>{{ trans('title (ar)') }}</th><th>{{ trans('small title (en)') }}</th><th>{{ trans('small title (ar)') }}</th><th>{{ trans('description (en)') }}</th><th>{{ trans('description (ar)') }}</th><th>{{ trans('images') }}</th><th>{{ trans('template') }}</th><th>{{ trans('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>

        @foreach ($item->sections ?? [] as $sItem)
            <tr>
    <td>{{ $sItem?->translate('en')?->title ?? 'N/A' }}</td><td>{{ $sItem?->translate('ar')?->title ?? 'N/A' }}</td><td>{{ $sItem?->translate('en')?->small_title ?? 'N/A' }}</td><td>{{ $sItem?->translate('ar')?->small_title ?? 'N/A' }}</td><td>{{ $sItem?->translate('en')?->description ?? 'N/A' }}</td><td>{{ $sItem?->translate('ar')?->description ?? 'N/A' }}</td><td>{!!  Core\MediaCenter\Helpers\MediaCenterHelper::getImagesHtml($item->images) !!} </td><td>{{ $sItem->template ?? 'N/A' }}</td>
            <td>{!! $sItem->showActions  !!}</td>
            </tr>
        @endforeach

                    </tbody>
                </table>
            </div>
        </div>
        @endunless

                </div>
                @include('pages::pages.pages.partials.child-pages')
                <div class="card-footer">
                    <a href="{{ isset($parentPage) ? route('dashboard.pages.show', $parentPage->id).'#child-pages' : route('dashboard.pages.index') }}"
                        class="btn btn-secondary"><i class="fas fa-arrow-left"></i> {{ trans('Back') }}</a>
                </div>
            </div>



                    @include('comment::inc.comment-section', [
                        'commentUrl' => route('dashboard.pages.comment', $item->id),
                    ])
                </div>
                <!--end::Card-->
            </div>
            <!--end::Container-->
        </div>
        <!--end::Post-->
    </div>
    <!--end::Content-->
@endsection
@push('css')
    <link href="{{ asset('control') }}/js/custom/crud/show.css" rel="stylesheet" type="text/css" />
@endpush
@push('js')
@endpush

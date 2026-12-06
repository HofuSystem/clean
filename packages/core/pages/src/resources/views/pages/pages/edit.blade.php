@extends('admin::layouts.dashboard')
@section('content')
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
                            <a href="" class="text-muted text-hover-primary">@lang('Home')</a>
                        </li>
                        <!--end::Item-->

                        <!--begin::Item-->
                        <li class="breadcrumb-item text-muted">@lang('pages')</li>
                        <!--end::Item-->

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
                <div class="card page-editor-card">


                    <form class="form page-editor-form" method="POST" id="operation-form" data-id="{{ $item->id ?? null }}"
                        @if (isset($item)) action="{{ route('dashboard.pages.edit', $item->id) }}"
                            data-mode="edit"
                        @else
                            action="{{ route('dashboard.pages.create') }}"
                            data-mode="new" @endif>

                        @csrf
                        <div class="card-body row">

                            <div class="form-group mb-3 col-12 col-xl-6">
                                <label class="required" for="slug">{{ trans('slug') }}</label>
                                <input type="text" name="slug" class="form-control "
                                    placeholder="{{ trans('Enter slug') }} "
                                    value="@if (isset($item)) {{ $item->slug }} @endif">

                            </div>

                            <div class="col-12 mt-3">
                                <ul class="nav nav-tabs page-main-language-tabs" role="tablist">
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link active" id="page-main-ar-tab" data-bs-toggle="tab" data-bs-target="#page-main-ar" type="button" role="tab" aria-controls="page-main-ar" aria-selected="true">العربية</button>
                                    </li>
                                    <li class="nav-item" role="presentation">
                                        <button class="nav-link" id="page-main-en-tab" data-bs-toggle="tab" data-bs-target="#page-main-en" type="button" role="tab" aria-controls="page-main-en" aria-selected="false">English</button>
                                    </li>
                                </ul>
                                <div class="tab-content mt-3">
                                    @foreach (['ar', 'en'] as $locale)
                                        <div class="tab-pane fade {{ $locale === 'ar' ? 'show active' : '' }}" id="page-main-{{ $locale }}" role="tabpanel" aria-labelledby="page-main-{{ $locale }}-tab">
                                            <div class="row g-3">
                                                <div class="form-group mb-3 col-12">
                                                    <label class="required" for="title-{{ $locale }}">{{ trans('title') }}</label>
                                                    <input id="title-{{ $locale }}" type="text" name="translations[{{ $locale }}][title]" class="form-control" placeholder="{{ trans('Enter title') }}" value="{{ old("translations.$locale.title", $item?->translate($locale)?->title) }}">
                                                </div>
                                                <div class="form-group mb-3 col-12">
                                                    <label for="description-{{ $locale }}">{{ trans('description') }}</label>
                                                    <textarea id="description-{{ $locale }}" rows="4" name="translations[{{ $locale }}][description]" class="form-control" placeholder="{{ trans('Enter description') }}">{{ old("translations.$locale.description", $item?->translate($locale)?->description) }}</textarea>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>                            <div class="form-group mb-3 col-12 col-xl-6">
                                <label class="required" for="image">{{ trans('image') }}</label>
                                <div class="media-center-group form-control" data-max="1" data-type="image">
                                    <input type="text" hidden="hidden" class="form-control" name="image"
                                        value="{{ old('image', $item->image ?? null) }}">
                                    <button type="button" class="btn btn-secondary media-center-load"
                                        style="margin-top: 10px;"><i class="fa fa-file-upload"></i></button>
                                    <div class="input-gallery"></div>
                                </div>
                            </div>

                            <div class="form-group mb-3 col-12 col-xl-6">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active"
                                        @checked(isset($item) and $item->is_active)>
                                    <label class="form-check-label" for="is_active">{{ trans('is active') }}</label>
                                </div>

                            </div>

                            <div class="col-12 mt-3">
                                @if (($item?->slug ?? '') === 'gifts')
                                    <details class="gift-advanced-settings">
                                        <summary>{{ app()->getLocale() === 'ar' ? 'إعدادات البحث والمشاركة' : 'Search and sharing settings' }}</summary>
                                @endif
                                <div class="card page-seo-card border border-dashed border-primary-subtle">
                                    <div class="card-header py-2">
                                        <div>
                                            <h3 class="card-title mb-1">إعدادات الظهور في البحث والمشاركة</h3>
                                            <div class="text-muted">تحكم مستقل بعنوان ووصف وصورة نتائج البحث، وببيانات معاينة الرابط عند مشاركته.</div>
                                        </div>
                                    </div>
                                    <div class="card-body p-3">
                                        <ul class="nav nav-tabs nav-line-tabs mb-3 fs-6" role="tablist">
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link active" id="page-seo-ar-tab" data-bs-toggle="tab" data-bs-target="#page-seo-ar" type="button" role="tab" aria-selected="true">العربية</button>
                                            </li>
                                            <li class="nav-item" role="presentation">
                                                <button class="nav-link" id="page-seo-en-tab" data-bs-toggle="tab" data-bs-target="#page-seo-en" type="button" role="tab" aria-selected="false">English</button>
                                            </li>
                                        </ul>
                                        <div class="tab-content">
                                            @foreach (['ar', 'en'] as $locale)
                                                @php $pageTranslation = $item?->translate($locale); @endphp
                                                <div class="tab-pane fade {{ $locale === 'ar' ? 'show active' : '' }}" id="page-seo-{{ $locale }}" role="tabpanel">
                                                    <div class="row g-3">
                                                        <div class="col-12 col-xl-6">
                                                            <h4 class="mb-3">نتائج البحث في Google</h4>
                                                            <div class="mb-3">
                                                                <label class="form-label">عنوان SEO</label>
                                                                <input type="text" name="translations[{{ $locale }}][meta_title]" class="form-control" maxlength="500" value="{{ old("translations.$locale.meta_title", $pageTranslation?->meta_title) }}">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">وصف SEO</label>
                                                                <textarea name="translations[{{ $locale }}][meta_description]" class="form-control" rows="3" maxlength="1000">{{ old("translations.$locale.meta_description", $pageTranslation?->meta_description) }}</textarea>
                                                            </div>
                                                            <div>
                                                                <label class="form-label">صورة نتائج البحث</label>
                                                                <div class="media-center-group form-control" data-max="1" data-type="image">
                                                                    <input type="text" hidden name="translations[{{ $locale }}][seo_image]" value="{{ old("translations.$locale.seo_image", $pageTranslation?->seo_image) }}">
                                                                    <button type="button" class="btn btn-secondary media-center-load mt-2"><i class="fa fa-file-upload"></i></button>
                                                                    <div class="input-gallery"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                        <div class="col-12 col-xl-6">
                                                            <h4 class="mb-3">معاينة الرابط عند المشاركة</h4>
                                                            <div class="mb-3">
                                                                <label class="form-label">عنوان المشاركة</label>
                                                                <input type="text" name="translations[{{ $locale }}][social_share_title]" class="form-control" maxlength="500" value="{{ old("translations.$locale.social_share_title", $pageTranslation?->social_share_title ?: ($pageTranslation?->meta_title ?: $pageTranslation?->title)) }}">
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label">وصف المشاركة</label>
                                                                <textarea name="translations[{{ $locale }}][social_share_description]" class="form-control" rows="3" maxlength="1000">{{ old("translations.$locale.social_share_description", $pageTranslation?->social_share_description ?: ($pageTranslation?->meta_description ?: $pageTranslation?->description)) }}</textarea>
                                                            </div>
                                                            <div>
                                                                <label class="form-label">صورة المشاركة</label>
                                                                <div class="media-center-group form-control" data-max="1" data-type="image">
                                                                    <input type="text" hidden name="translations[{{ $locale }}][social_share_image]" value="{{ old("translations.$locale.social_share_image", $pageTranslation?->social_share_image ?: ($pageTranslation?->seo_image ?: ($item?->image))) }}">
                                                                    <button type="button" class="btn btn-secondary media-center-load mt-2"><i class="fa fa-file-upload"></i></button>
                                                                    <div class="input-gallery"></div>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                                @if (($item?->slug ?? '') === 'gifts')</details>@endif
                            </div>
                            @if (($item?->slug ?? '') === 'app')
                                @can('dashboard.features.index')
                                    <div class="col-12 mb-4">@include('pages::pages.pages.partials.sector-editor', ['pageSectors' => $pageAppFeatures, 'featureMode' => 'b2c'])</div>
                                @endcan
                            @endif
                            @if (($item?->slug ?? '') === 'contact')
                                @can('dashboard.contact-requests.index')
                                    <div class="col-12 mb-4">@include('pages::pages.pages.partials.contact-inbox', ['pageContactRequests' => $pageContactRequests])</div>
                                @endcan
                            @endif
                            <div class="form-group mb-3 col-md-12">
                                <div class="mt-3 items-container" data-items-on       =   "page_id"
                                    data-items-name     =   "sections" data-items-from     =   "sections">

                                    <h3>{{ trans('sections') }}</h3>
                                    @php
                                        $editorGroups = match ($item?->slug ?? '') {
                                            'gifts' => [
                                                'intro' => ['المقدمة', 'Introduction', ['gifts-hero']],
                                                'collections' => ['تشكيلتنا', 'Collections', ['gifts-collections', 'gifts-collection-bouquet', 'gifts-collection-vase', 'gift-collection-item'], 'gifts-collections'],
                                                'occasions' => ['المناسبات', 'Occasions', ['gifts-occasions', 'gift-occasion-item'], 'gifts-occasions'],
                                                'benefits' => ['مميزات الإهداء والمواعيد', 'Gift features and times', ['gifts-benefits', 'gift-benefit-item', 'gift-delivery-item', 'gift-slot-item'], 'gifts-benefits'],
                                                'steps' => ['خطوات الطلب', 'Ordering steps', ['gifts-steps', 'gift-step-item'], 'gifts-steps'],
                                                'faq' => ['الأسئلة الشائعة', 'FAQs', ['gifts-faq', 'gift-faq-item'], 'gifts-faq'],
                                                'cta' => ['الرسالة الختامية', 'Closing message', ['gifts-cta']],
                                            ],
                                            'home' => [
                                                'intro' => ['المقدمة', 'Introduction', ['hero', 'home-hero-stat', 'home-hero-fact']],
                                                'orders' => ['طرق الطلب', 'Ordering methods', ['order-modes', 'home-order-item'], 'order-modes'],
                                                'pricing' => ['الحقائب الاقتصادية', 'Laundry bags', ['pricing']],
                                                'why' => ['لماذا كلين ستيشن', 'Why Clean Station', ['why-us', 'home-why-item'], 'why-us'],
                                                'journey' => ['رحلة العناية', 'Care journey', ['services', 'home-journey-item'], 'services'],
                                                'stats' => ['الإحصائيات', 'Statistics', ['home-stat-item', 'home-duration-stat']],
                                                'app' => ['التطبيق', 'App', ['app-features', 'home-app-item'], 'app-features'],
                                                'reviews' => ['آراء العملاء', 'Testimonials', ['testimonials']],
                                                'faq' => ['الأسئلة الشائعة', 'FAQs', ['faq', 'home-faq-item'], 'faq'],
                                                'cta' => ['رسالة الجوال', 'Mobile message', ['home-mobile-cta']],
                                            ],
                                            'b2b' => [
                                                'intro' => ['المقدمة وقطاعات الأعمال', 'Introduction and sectors', ['b2b']],
                                                'lms' => ['نظام إدارة الغسيل', 'Laundry management', ['b2b-lms-copy', 'b2b-lms-feature-item'], 'b2b-lms-copy'],
                                                'demo' => ['نموذج لوحة الأعمال', 'Dashboard example', ['b2b-demo-copy', 'b2b-demo-metric', 'b2b-demo-batch'], 'b2b-demo-copy'],
                                                'hosts' => ['مضيفو الشقق', 'Apartment hosts', ['b2b-host-copy', 'b2b-host-demo-copy', 'b2b-host-feature-item'], 'b2b-host-copy'],
                                                'contract' => ['طلب عقد الأعمال', 'Business contract', ['b2b-contract-item']],
                                            ],
                                            'pricing' => [
                                                'intro' => ['المقدمة والمميزات', 'Introduction and highlights', ['pricing', 'pricing-highlight-item'], 'pricing'],
                                                'delivery' => ['الاستلام والتوصيل', 'Pickup and delivery', ['pricing-policy-copy', 'pricing-slots-copy', 'pricing-slot-item']],
                                                'carpets' => ['حاسبة السجاد', 'Carpet calculator', ['pricing-carpet-copy']],
                                                'bags' => ['الحقائب والقطع الإضافية', 'Bags and extra items', ['pricing-extra-bag-copy']],
                                            ],
                                            'coverage', 'riyadh' => [
                                                'intro' => ['المقدمة والمميزات', 'Introduction and highlights', ['coverage', 'coverage-highlight-item'], 'coverage'],
                                                'areas' => ['المدن والأحياء', 'Cities and districts', ['coverage-soon', 'coverage-soon-tab', 'coverage-not-found']],
                                                'cta' => ['الرسالة الختامية', 'Closing message', ['coverage-bottom-copy']],
                                            ],
                                            'services' => [
                                                'intro' => ['المقدمة والخدمات', 'Introduction and services', ['services', 'service-card'], 'services'],
                                            ],
                                            'faq' => [
                                                'intro' => ['الأسئلة الشائعة', 'FAQs', ['faq'], 'faq'],
                                            ],
                                            'why-us' => [
                                                'intro' => ['لماذا تختارنا والمقارنة', 'Why choose us and comparison', ['why-us'], 'why-us'],
                                            ],
                                            default => [],
                                        };
                                        if ($editorGroups) $editorGroups['other'] = ['أقسام أخرى', 'Other sections', []];
                                    @endphp
                                    @if ($editorGroups)
                                        <p class="gift-section-intro">{{ app()->getLocale() === 'ar' ? 'اختر جزء الصفحة الذي تريد تعديله، وستظهر عناصره فقط.' : 'Choose a page section to see and edit its content.' }}</p>
                                        <div class="gift-section-nav" aria-label="{{ app()->getLocale() === 'ar' ? 'أقسام صفحة الهدايا' : 'Gift page sections' }}">
                                            @foreach ($editorGroups as $group => $groupLabel)
                                                <button type="button" class="gift-section-tab" data-gift-group="{{ $group }}" aria-pressed="false">{{ $groupLabel[app()->getLocale() === 'ar' ? 0 : 1] }} <span class="gift-section-count"></span></button>
                                            @endforeach
                                        </div>
                                        <div class="gift-group-heading d-none">
                                            <div><span class="gift-group-heading-label">{{ app()->getLocale() === 'ar' ? 'عنوان القسم' : 'Section heading' }}</span><strong></strong></div>
                                            <button type="button" class="btn btn-outline-primary gift-group-heading-edit">{{ app()->getLocale() === 'ar' ? 'تعديل العنوان والوصف' : 'Edit heading and description' }}</button>
                                        </div>
                                        @if (($item?->slug ?? '') === 'home')
                                            @can('dashboard.testimonials.index')
                                                <div class="page-group-resource" data-group="reviews" hidden>
                                                    <p>{{ app()->getLocale() === 'ar' ? 'هذه الآراء محفوظة في قاعدة البيانات وتظهر هنا من سجل آراء العملاء.' : 'These reviews come from the customer reviews database.' }}</p>
                                                    @include('pages::pages.pages.partials.testimonial-editor', ['testimonials' => $testimonials])
                                                </div>
                                            @endcan
                                        @elseif (($item?->slug ?? '') === 'b2b')
                                            @can('dashboard.features.index')
                                                <div class="page-group-resource" data-group="intro" hidden>
                                                    <p>{{ app()->getLocale() === 'ar' ? 'بطاقات القطاعات محفوظة في قاعدة البيانات.' : 'Sector cards come from the database.' }}</p>
                                                    @include('pages::pages.pages.partials.sector-editor', ['pageSectors' => $pageSectors])
                                                </div>
                                            @endcan
                                        @elseif (($item?->slug ?? '') === 'pricing')
                                            <div class="page-group-resource" data-group="intro" hidden>{{ app()->getLocale() === 'ar' ? 'قائمة القطع والخدمات وأسعارها تأتي من بيانات المنتجات والأسعار في النظام.' : 'The item and service prices come from the system’s product and pricing data.' }}</div>
                                            <div class="page-group-resource" data-group="bags" hidden>{{ app()->getLocale() === 'ar' ? 'الحقائب وأسعارها تُعرض من بيانات المنتجات والأسعار في النظام.' : 'Bags and prices come from the system’s product and pricing data.' }}</div>
                                            <div class="page-group-resource" data-group="carpets" hidden>{{ app()->getLocale() === 'ar' ? 'سعر المتر المستخدم في الحاسبة يأتي من بيانات الأسعار في النظام.' : 'The calculator price per meter comes from the system’s pricing data.' }}</div>
                                        @elseif (in_array($item?->slug ?? '', ['coverage', 'riyadh'], true))
                                            <div class="page-group-resource" data-group="areas" hidden>{{ app()->getLocale() === 'ar' ? 'المدن والأحياء المعروضة تأتي من بيانات التغطية في النظام.' : 'Cities and districts come from the system’s coverage data.' }}</div>
                                        @elseif (($item?->slug ?? '') === 'faq')
                                            @can('dashboard.faqs.index')
                                                <div class="page-group-resource" data-group="intro" hidden>
                                                    <p>{{ app()->getLocale() === 'ar' ? 'الأسئلة والإجابات محفوظة في قاعدة البيانات.' : 'Questions and answers come from the database.' }}</p>
                                                    @include('pages::pages.pages.partials.faq-editor', ['pageFaqs' => $pageFaqs])
                                                </div>
                                            @endcan
                                        @elseif (($item?->slug ?? '') === 'why-us')
                                            @can('dashboard.comparisons.index')
                                                <div class="page-group-resource" data-group="intro" hidden>
                                                    <p>{{ app()->getLocale() === 'ar' ? 'عناصر المقارنة محفوظة في قاعدة البيانات.' : 'Comparison items come from the database.' }}</p>
                                                    @include('pages::pages.pages.partials.comparison-editor', ['pageComparisons' => $pageComparisons])
                                                </div>
                                            @endcan
                                        @endif
                                        <p class="gift-section-empty d-none">{{ app()->getLocale() === 'ar' ? 'لا توجد عناصر في هذا القسم.' : 'There are no items in this section.' }}</p>
                                    @endif
                                    <p class="section-order-hint">{{ app()->getLocale() === 'ar' ? 'اسحب علامة الترتيب لنقل القسم، ثم اضغط إرسال لحفظ الترتيب.' : 'Drag the reorder handle to move a section, then submit to save the order.' }}</p>
                                    <button type="button" class="btn btn-operation create-new-items"><i
                                            class="fas fa-plus"></i></button>
                                    <hr>
                                    <div class="table-responsive ">
                                        <table class="table table-striped table-hover text-center {{ $editorGroups ? 'gift-section-table gift-section-table-'.app()->getLocale() : '' }}" id="page-sections-table">
                                            <thead class="table-primary">
                                                <tr>

                                                    <th scope="col" data-name="translations.ar.title"
                                                        data-type="text">{{ app()->getLocale() === 'ar' ? 'العنوان (العربية)' : trans('title') . ' (Arabic)' }}</th>
                                                    <th scope="col" data-name="translations.ar.small_title"
                                                        data-type="text">{{ app()->getLocale() === 'ar' ? 'العنوان الفرعي (العربية)' : trans('small title') . ' (Arabic)' }}</th>
                                                    <th scope="col" data-name="translations.ar.description"
                                                        data-type="content">{{ app()->getLocale() === 'ar' ? 'الوصف (العربية)' : trans('description') . ' (Arabic)' }}</th>
                                                    <th scope="col" data-name="translations.en.title"
                                                        data-type="text">{{ app()->getLocale() === 'ar' ? 'العنوان (الإنجليزية)' : trans('title') . ' (English)' }}</th>
                                                    <th scope="col" data-name="translations.en.small_title"
                                                        data-type="text">{{ app()->getLocale() === 'ar' ? 'العنوان الفرعي (الإنجليزية)' : trans('small title') . ' (English)' }}</th>
                                                    <th scope="col" data-name="translations.en.description"
                                                        data-type="content">{{ app()->getLocale() === 'ar' ? 'الوصف (الإنجليزية)' : trans('description') . ' (English)' }}</th>
                                                    <th scope="col" data-name="images" data-type="mediacenter">
                                                        {{ trans('images') }}</th>
                                                    <th scope="col" data-name="template" data-type="select">
                                                        {{ app()->getLocale() === 'ar' ? 'القالب' : trans('template') }}</th>
                                                    <th scope="col" data-name="actions" data-type="actions">
                                                        {{ trans('actions') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>

                                                @foreach ($item->sections ?? [] as $sItem)
                                                    <tr data-id="{{ $sItem->id }}" data-section-template="{{ $sItem->template }}"
                                                        data-data="{{ json_encode($sItem->getItemData('sections', true)) }}">

                                                        <td>{{ $sItem?->translate('ar')?->title }}</td>
                                                        <td>{{ $sItem?->translate('ar')?->small_title }}</td>
                                                        <td>{{ ($item?->slug ?? '') === 'gifts' ? strip_tags($sItem?->translate('ar')?->description ?? '') : $sItem?->translate('ar')?->description }}</td>
                                                        <td>{{ $sItem?->translate('en')?->title }}</td>
                                                        <td>{{ $sItem?->translate('en')?->small_title }}</td>
                                                        <td>{{ ($item?->slug ?? '') === 'gifts' ? strip_tags($sItem?->translate('en')?->description ?? '') : $sItem?->translate('en')?->description }}</td>
                                                        <td>{!! \Core\MediaCenter\Helpers\MediaCenterHelper::getImagesHtml($sItem->images) !!}</td>
                                                        <td>
                                                            @php
                                                                $contentTemplateLabels = [
                                                                    'gifts-hero' => ['مقدمة صفحة الهدايا', 'Gift page introduction'],
                                                                    'gifts-collections' => ['عنوان ووصف التشكيلة', 'Collection heading and description'],
                                                                    'gifts-occasions' => ['عنوان المناسبات', 'Occasions heading'],
                                                                    'gifts-benefits' => ['عنوان مميزات الإهداء', 'Gift features heading'],
                                                                    'gifts-steps' => ['عنوان خطوات الطلب', 'Ordering steps heading'],
                                                                    'gifts-faq' => ['عنوان الأسئلة الشائعة', 'FAQs heading'],
                                                                    'gifts-cta' => ['الرسالة الختامية', 'Closing message'],
                                                                    'service-card' => ['بطاقة خدمة', 'Service card'],
                                                                    'service-item' => ['قطعة مناسبة للخدمة', 'Suitable item'],
                                                                    'service-section' => ['فقرة عن الخدمة', 'Service paragraph'],
                                                                    'service-faq' => ['سؤال وجواب عن الخدمة', 'Service question and answer'],
                                                                    'gift-occasion-item' => ['مناسبة إهداء', 'Gift occasion'],
                                                                    'gift-step-item' => ['خطوة طلب هدية', 'Gift ordering step'],
                                                                    'gift-faq-item' => ['سؤال وجواب عن الهدايا', 'Gift question and answer'],
                                                                    'gift-benefit-item' => ['ميزة إهداء', 'Gift feature'],
                                                                    'gift-delivery-item' => ['ميزة موعد التوصيل', 'Gift delivery feature'],
                                                                    'gift-slot-item' => ['فترة توصيل الهدايا', 'Gift delivery period'],
                                                                    'gift-collection-item' => ['بطاقة تشكيلة هدايا', 'Gift collection card'],
                                                                    'gifts-collection-bouquet' => ['بطاقة باقات الورود', 'Flower bouquet card'],
                                                                    'gifts-collection-vase' => ['بطاقة فازات الورود', 'Flower vase card'],
                                                                    'home-journey-item' => ['خطوة في رحلة العناية', 'Care journey step'],
                                                                    'home-why-item' => ['بطاقة لماذا كلين ستيشن', 'Why Clean Station card'],
                                                                    'home-app-item' => ['بطاقة ميزة التطبيق', 'App feature card'],
                                                                    'home-order-item' => ['بطاقة طريقة طلب', 'Order method card'],
                                                                    'home-stat-item' => ['رقم أو إحصائية', 'Statistic'],
                                                                    'home-duration-stat' => ['إحصائية مدة التسليم', 'Delivery duration statistic'],
                                                                    'home-hero-stat' => ['رقم في مقدمة الرئيسية', 'Home hero statistic'],
                                                                    'home-hero-fact' => ['ميزة في مقدمة الرئيسية', 'Home hero fact'],
                                                                    'home-faq-item' => ['سؤال في الرئيسية', 'Home FAQ item'],
                                                                    'home-mobile-cta' => ['رسالة وزر الجوال في الرئيسية', 'Home mobile message and button'],
                                                                    'coverage-soon' => ['رسالة التوسع قريباً', 'Coming soon message'],
                                                                    'coverage-soon-tab' => ['اسم فلتر المدن القادمة', 'Coming soon filter label'],
                                                                    'coverage-not-found' => ['رسالة الحي غير الموجود', 'District not found message'],
                                                                    'coverage-bottom-copy' => ['رسالة وزر أسفل التغطية', 'Coverage footer message and button'],
                                                                    'coverage-highlight-item' => ['بطاقة مميزة في التغطية', 'Coverage highlight card'],
                                                                    'b2b-lms-copy' => ['نص نظام إدارة الغسيل', 'LMS content'],
                                                                    'b2b-host-copy' => ['نص خدمات مضيفي الشقق', 'Hosts content'],
                                                                    'b2b-host-demo-copy' => ['بطاقة كود المضيف التوضيحي', 'Example host code card'],
                                                                    'b2b-demo-copy' => ['عنوان نموذج لوحة الأعمال', 'Demo dashboard heading'],
                                                                    'b2b-contract-item' => ['ميزة في طلب عقد الأعمال', 'Business contract benefit'],
                                                                    'b2b-lms-feature-item' => ['ميزة نظام إدارة الغسيل', 'LMS feature'],
                                                                    'b2b-demo-metric' => ['رقم توضيحي في نموذج لوحة الأعمال', 'Demo dashboard metric'],
                                                                    'b2b-demo-batch' => ['دفعة توضيحية في نموذج لوحة الأعمال', 'Demo dashboard batch'],
                                                                    'b2b-host-feature-item' => ['ميزة لمضيفي الشقق', 'Host benefit'],
                                                                    'pricing-policy-copy' => ['عنوان وملاحظة سياسة التوصيل', 'Delivery policy title and note'],
                                                                    'pricing-slots-copy' => ['عنوان فترات الاستلام والتوصيل', 'Pickup and delivery periods heading'],
                                                                    'pricing-slot-item' => ['فترة استلام وتوصيل معروضة', 'Displayed pickup and delivery period'],
                                                                    'pricing-highlight-item' => ['بطاقة مميزة في الأسعار', 'Pricing highlight card'],
                                                                    'pricing-carpet-copy' => ['عنوان ووصف حاسبة السجاد', 'Carpet calculator copy'],
                                                                    'pricing-extra-bag-copy' => ['وصف القطع الإضافية للحقائب', 'Extra bag items copy'],
                                                                ];
                                                                $label = $contentTemplateLabels[$sItem->template] ?? null;
                                                            @endphp
                                                            {{ $label ? $label[app()->getLocale() === 'ar' ? 0 : 1] : (blank($sItem->template) ? (app()->getLocale() === 'ar' ? 'بدون قالب' : 'No template') : trans($sItem->template)) }}
                                                        </td>
                                                        <td class="options">
                                                            {!! $sItem->itemsActions !!}
                                                            <button type="button" class="section-drag-handle" title="{{ app()->getLocale() === 'ar' ? 'اسحب لتغيير الترتيب' : 'Drag to reorder' }}" aria-label="{{ app()->getLocale() === 'ar' ? 'ترتيب القسم: اسحب أو استخدم سهمي الأعلى والأسفل' : 'Reorder section: drag or use up and down arrow keys' }}"><i class="fas fa-grip-vertical" aria-hidden="true"></i></button>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                            </tbody>
                                        </table>
                                    </div>
                                    <div id="section-order-inputs"></div>
                                </div>

                            </div>

                        </div>
                        <div class="card-footer">
                            <div class="row">
                                <div class="col-lg-9 ml-lg-auto">
                                    <button type="button" class="btn btn-light-primary mr-2" data-bs-toggle="modal" data-bs-target="#pageContentPreview">{{ app()->getLocale() === 'ar' ? 'معاينة المحتوى' : 'Preview content' }}</button>
                                    <button type="submit"
                                        class="btn btn-primary font-weight-bold mr-2">{{ trans('Submit') }}</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="modal fade" id="pageContentPreview" tabindex="-1" aria-hidden="true" aria-labelledby="pageContentPreviewLabel">
                        <div class="modal-dialog modal-dialog-scrollable modal-lg">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h2 class="modal-title fs-5" id="pageContentPreviewLabel">{{ app()->getLocale() === 'ar' ? 'معاينة المحتوى قبل الحفظ' : 'Preview content before saving' }}</h2>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ app()->getLocale() === 'ar' ? 'إغلاق' : 'Close' }}"></button>
                                </div>
                                <div class="modal-body">
                                    <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'مراجعة نصوص الصفحة والأقسام باللغتين؛ قد يختلف تنسيقها في الموقع.' : 'Review page and section text in both languages; the website layout may differ.' }}</p>
                                    <div id="pageContentPreviewBody"></div>
                                </div>
                                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ app()->getLocale() === 'ar' ? 'إغلاق' : 'Close' }}</button></div>
                            </div>
                        </div>
                    </div>

                    <div class="modal fade" id="sectionsModal" aria-hidden="true" aria-labelledby="sectionsModalLabel"
                        data-store="{{ route('dashboard.sections.create') }}">
                        <div class="modal-dialog modal-fullscreen">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h1 class="modal-title fs-5" id="sectionsModalLabel">{{ trans('sections') }}</h1>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    <form class="modal-form items-modal-form">
                                        <div class="row">

                                            <div class="col-12 row mt-3" id="title-div">
                                                <ul class="nav nav-tabs" id="languageTabs" role="tablist">

                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link active " id="items-title-en-tab"
                                                            data-bs-toggle="tab" data-bs-target="#items-title-en"
                                                            type="button" role="tab" aria-controls="items-title-en"
                                                            aria-selected=" true">{{ trans('English') }}</button>
                                                    </li>

                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link  " id="items-title-ar-tab"
                                                            data-bs-toggle="tab" data-bs-target="#items-title-ar"
                                                            type="button" role="tab" aria-controls="items-title-ar"
                                                            aria-selected=" false">العربية</button>
                                                    </li>

                                                </ul>
                                                <div class="tab-content mt-3" id="languageTabsContent">
                                                    <div class="tab-pane fade show active" id="items-title-en"
                                                        role="tabpanel" aria-labelledby="en-tab">

                                                        <div class="form-group mb-3 col-md-12">
                                                            <label class="required"
                                                                for="title">{{ trans('title') }}</label>
                                                            <input type="text" name="translations[en][title]"
                                                                class="form-control "
                                                                placeholder="{{ trans('Enter title') }} " value="">

                                                        </div>

                                                    </div>
                                                    <div class="tab-pane fade " id="items-title-ar" role="tabpanel"
                                                        aria-labelledby="ar-tab">

                                                        <div class="form-group mb-3 col-md-12">
                                                            <label class="required"
                                                                for="title">{{ trans('title') }}</label>
                                                            <input type="text" name="translations[ar][title]"
                                                                class="form-control "
                                                                placeholder="{{ trans('Enter title') }} " value="">

                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12 row mt-3" id="small_title-div">
                                                <ul class="nav nav-tabs" id="languageTabs" role="tablist">

                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link active " id="items-small_title-en-tab"
                                                            data-bs-toggle="tab" data-bs-target="#items-small_title-en"
                                                            type="button" role="tab"
                                                            aria-controls="items-small_title-en"
                                                            aria-selected=" true">{{ trans('English') }}</button>
                                                    </li>

                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link  " id="items-small_title-ar-tab"
                                                            data-bs-toggle="tab" data-bs-target="#items-small_title-ar"
                                                            type="button" role="tab"
                                                            aria-controls="items-small_title-ar"
                                                            aria-selected=" false">العربية</button>
                                                    </li>

                                                </ul>
                                                <div class="tab-content mt-3" id="languageTabsContent">
                                                    <div class="tab-pane fade show active" id="items-small_title-en"
                                                        role="tabpanel" aria-labelledby="en-tab">

                                                        <div class="form-group mb-3 col-md-12">
                                                                <label class=""
                                                                for="small_title">{{ app()->getLocale() === 'ar' ? 'العنوان الفرعي' : trans('small title') }}</label>
                                                            <input type="text" name="translations[en][small_title]"
                                                                class="form-control "
                                                                placeholder="{{ app()->getLocale() === 'ar' ? 'أدخل العنوان الفرعي' : trans('Enter small title') }} "
                                                                value="">

                                                        </div>

                                                    </div>
                                                    <div class="tab-pane fade " id="items-small_title-ar" role="tabpanel"
                                                        aria-labelledby="ar-tab">

                                                        <div class="form-group mb-3 col-md-12">
                                                                <label class=""
                                                                for="small_title">{{ app()->getLocale() === 'ar' ? 'العنوان الفرعي' : trans('small title') }}</label>
                                                            <input type="text" name="translations[ar][small_title]"
                                                                class="form-control "
                                                                placeholder="{{ app()->getLocale() === 'ar' ? 'أدخل العنوان الفرعي' : trans('Enter small title') }} "
                                                                value="">

                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-12 row mt-3" id="description-div">
                                                <ul class="nav nav-tabs" id="languageTabs" role="tablist">

                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link active " id="items-description-en-tab"
                                                            data-bs-toggle="tab" data-bs-target="#items-description-en"
                                                            type="button" role="tab"
                                                            aria-controls="items-description-en"
                                                            aria-selected=" true">{{ trans('English') }}</button>
                                                    </li>

                                                    <li class="nav-item" role="presentation">
                                                        <button class="nav-link  " id="items-description-ar-tab"
                                                            data-bs-toggle="tab" data-bs-target="#items-description-ar"
                                                            type="button" role="tab"
                                                            aria-controls="items-description-ar"
                                                            aria-selected=" false">العربية</button>
                                                    </li>

                                                </ul>
                                                <div class="tab-content mt-3" id="languageTabsContent">
                                                    <div class="tab-pane fade show active" id="items-description-en"
                                                        role="tabpanel" aria-labelledby="en-tab">

                                                        <div class="form-group mb-3 col-md-12">
                                                            <label class=""
                                                                for="description">{{ trans('description') }}</label>
                                                            <div class="editor-container">
                                                                <div id="sections-description"
                                                                    name="translations[en][description]"></div>
                                                            </div>
                                                        </div>

                                                    </div>
                                                    <div class="tab-pane fade " id="items-description-ar" role="tabpanel"
                                                        aria-labelledby="ar-tab">

                                                        <div class="form-group mb-3 col-md-12">
                                                            <label class=""
                                                                for="description">{{ trans('description') }}</label>
                                                            <div class="editor-container">
                                                                <div id="sections-description"
                                                                    name="translations[ar][description]"></div>
                                                            </div>
                                                        </div>

                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group mb-3 col-md-12" id="image-div">
                                                <label class="" for="images">{{ trans('images') }}</label>
                                                <div class="media-center-group form-control" data-max="3"
                                                    data-type="gallery">
                                                    <input type="text" hidden="hidden" class="form-control"
                                                        name="images" value="">
                                                    <button type="button" class="btn btn-secondary media-center-load"
                                                        style="margin-top: 10px;"><i
                                                            class="fa fa-file-upload"></i></button>
                                                    <div class="input-gallery"></div>
                                                </div>
                                            </div>

                                            <div class="form-group mb-3 col-md-12" id="video-div">
                                                <label class="" for="video">{{ trans('video') }}</label>
                                                <input type="text" name="video" class="form-control "
                                                    placeholder="{{ trans('Enter video') }} " value="">

                                            </div>

                                            <div class="form-group mb-3 col-md-12">
                                                <label class="" for="template">{{ app()->getLocale() === 'ar' ? 'القالب' : trans('template') }}</label>
                                                <select class="custom-select  form-select advance-select" name="template"
                                                    id="page_id-template">
                                                    <option value="">{{ trans('Select template') }}</option>
                                                    <option value="hero">{{ trans('hero') }}</option>
                                                    <option value="order-modes">{{ app()->getLocale() === 'ar' ? 'طرق الطلب' : 'Order methods' }}</option>
                                                    <option value="pricing">{{ app()->getLocale() === 'ar' ? 'الأسعار' : 'Pricing' }}</option>
                                                    <option value="services">{{ trans('services') }}</option>
                                                    @if (($item?->slug ?? '') === 'services')
                                                        <option value="service-card">{{ app()->getLocale() === 'ar' ? 'بطاقة خدمة' : 'Service card' }}</option>
                                                    @endif
                                                    @if (($item?->slug ?? '') === 'gifts')
                                                        <option value="gift-occasion-item">{{ app()->getLocale() === 'ar' ? 'مناسبة إهداء' : 'Gift occasion' }}</option>
                                                        <option value="gift-step-item">{{ app()->getLocale() === 'ar' ? 'خطوة طلب هدية' : 'Gift ordering step' }}</option>
                                                        <option value="gift-faq-item">{{ app()->getLocale() === 'ar' ? 'سؤال وجواب عن الهدايا' : 'Gift question and answer' }}</option>
                                                        <option value="gift-benefit-item">{{ app()->getLocale() === 'ar' ? 'ميزة إهداء' : 'Gift feature' }}</option>
                                                        <option value="gift-delivery-item">{{ app()->getLocale() === 'ar' ? 'ميزة موعد التوصيل' : 'Gift delivery feature' }}</option>
                                                        <option value="gift-slot-item">{{ app()->getLocale() === 'ar' ? 'فترة توصيل الهدايا' : 'Gift delivery period' }}</option>
                                                        <option value="gift-collection-item">{{ app()->getLocale() === 'ar' ? 'بطاقة تشكيلة هدايا' : 'Gift collection card' }}</option>
                                                        <option value="gifts-collection-bouquet">{{ app()->getLocale() === 'ar' ? 'بطاقة باقات الورود' : 'Flower bouquet card' }}</option>
                                                        <option value="gifts-collection-vase">{{ app()->getLocale() === 'ar' ? 'بطاقة فازات الورود' : 'Flower vase card' }}</option>
                                                    @endif
                                                    @if (($item?->slug ?? '') === 'home')
                                                        <option value="home-journey-item">{{ app()->getLocale() === 'ar' ? 'خطوة في رحلة العناية' : 'Care journey step' }}</option>
                                                        <option value="home-why-item">{{ app()->getLocale() === 'ar' ? 'بطاقة لماذا كلين ستيشن' : 'Why Clean Station card' }}</option>
                                                        <option value="home-app-item">{{ app()->getLocale() === 'ar' ? 'بطاقة ميزة التطبيق' : 'App feature card' }}</option>
                                                        <option value="home-order-item">{{ app()->getLocale() === 'ar' ? 'بطاقة طريقة طلب' : 'Order method card' }}</option>
                                                        <option value="home-stat-item">{{ app()->getLocale() === 'ar' ? 'رقم أو إحصائية' : 'Statistic' }}</option>
                                                        <option value="home-duration-stat">{{ app()->getLocale() === 'ar' ? 'إحصائية مدة التسليم' : 'Delivery duration statistic' }}</option>
                                                        <option value="home-hero-stat">{{ app()->getLocale() === 'ar' ? 'رقم في مقدمة الرئيسية' : 'Home hero statistic' }}</option>
                                                        <option value="home-hero-fact">{{ app()->getLocale() === 'ar' ? 'ميزة في مقدمة الرئيسية' : 'Home hero fact' }}</option>
                                                        <option value="home-faq-item">{{ app()->getLocale() === 'ar' ? 'سؤال في الرئيسية' : 'Home FAQ item' }}</option>
                                                        <option value="home-mobile-cta">{{ app()->getLocale() === 'ar' ? 'رسالة وزر الجوال في الرئيسية' : 'Home mobile message and button' }}</option>
                                                    @endif
                                                    @if (in_array($item?->slug ?? '', ['coverage', 'riyadh'], true))
                                                        <option value="coverage-soon">{{ app()->getLocale() === 'ar' ? 'رسالة التوسع قريباً' : 'Coming soon message' }}</option>
                                                        <option value="coverage-soon-tab">{{ app()->getLocale() === 'ar' ? 'اسم فلتر المدن القادمة' : 'Coming soon filter label' }}</option>
                                                        <option value="coverage-not-found">{{ app()->getLocale() === 'ar' ? 'رسالة الحي غير الموجود' : 'District not found message' }}</option>
                                                        <option value="coverage-bottom-copy">{{ app()->getLocale() === 'ar' ? 'رسالة وزر أسفل التغطية' : 'Coverage footer message and button' }}</option>
                                                        <option value="coverage-highlight-item">{{ app()->getLocale() === 'ar' ? 'بطاقة مميزة في التغطية' : 'Coverage highlight card' }}</option>
                                                    @endif
                                                    @if (($item?->slug ?? '') === 'b2b')
                                                        <option value="b2b-lms-copy">{{ app()->getLocale() === 'ar' ? 'نص نظام إدارة الغسيل' : 'LMS content' }}</option>
                                                        <option value="b2b-host-copy">{{ app()->getLocale() === 'ar' ? 'نص خدمات مضيفي الشقق' : 'Hosts content' }}</option>
                                                        <option value="b2b-host-demo-copy">{{ app()->getLocale() === 'ar' ? 'بطاقة كود المضيف التوضيحي' : 'Example host code card' }}</option>
                                                        <option value="b2b-demo-copy">{{ app()->getLocale() === 'ar' ? 'عنوان نموذج لوحة الأعمال' : 'Demo dashboard heading' }}</option>
                                                        <option value="b2b-contract-item">{{ app()->getLocale() === 'ar' ? 'ميزة في طلب عقد الأعمال' : 'Business contract benefit' }}</option>
                                                        <option value="b2b-lms-feature-item">{{ app()->getLocale() === 'ar' ? 'ميزة نظام إدارة الغسيل' : 'LMS feature' }}</option>
                                                        <option value="b2b-demo-metric">{{ app()->getLocale() === 'ar' ? 'رقم توضيحي في نموذج لوحة الأعمال' : 'Demo dashboard metric' }}</option>
                                                        <option value="b2b-demo-batch">{{ app()->getLocale() === 'ar' ? 'دفعة توضيحية في نموذج لوحة الأعمال' : 'Demo dashboard batch' }}</option>
                                                        <option value="b2b-host-feature-item">{{ app()->getLocale() === 'ar' ? 'ميزة لمضيفي الشقق' : 'Host benefit' }}</option>
                                                    @endif
                                                    @if (($item?->slug ?? '') === 'pricing')
                                                        <option value="pricing-policy-copy">{{ app()->getLocale() === 'ar' ? 'عنوان وملاحظة سياسة التوصيل' : 'Delivery policy title and note' }}</option>
                                                        <option value="pricing-slots-copy">{{ app()->getLocale() === 'ar' ? 'عنوان فترات الاستلام والتوصيل' : 'Pickup and delivery periods heading' }}</option>
                                                        <option value="pricing-slot-item">{{ app()->getLocale() === 'ar' ? 'فترة استلام وتوصيل معروضة' : 'Displayed pickup and delivery period' }}</option>
                                                        <option value="pricing-highlight-item">{{ app()->getLocale() === 'ar' ? 'بطاقة مميزة في الأسعار' : 'Pricing highlight card' }}</option>
                                                        <option value="pricing-carpet-copy">{{ app()->getLocale() === 'ar' ? 'عنوان ووصف حاسبة السجاد' : 'Carpet calculator copy' }}</option>
                                                        <option value="pricing-extra-bag-copy">{{ app()->getLocale() === 'ar' ? 'وصف القطع الإضافية للحقائب' : 'Extra bag items copy' }}</option>
                                                    @endif
                                                    <option value="faq">{{ trans('faq') }}</option>
                                                    @if (in_array($item?->slug ?? '', ['wash-and-iron', 'dry-cleaning', 'carpet-upholstery-cleaning', 'shoe-care'], true))
                                                        <option value="service-item">{{ app()->getLocale() === 'ar' ? 'قطعة مناسبة للخدمة' : 'Suitable item' }}</option>
                                                        <option value="service-section">{{ app()->getLocale() === 'ar' ? 'فقرة عن الخدمة' : 'Service paragraph' }}</option>
                                                        <option value="service-faq">{{ app()->getLocale() === 'ar' ? 'سؤال وجواب عن الخدمة' : 'Service question and answer' }}</option>
                                                    @endif
                                                    <option value="coverage">{{ app()->getLocale() === 'ar' ? 'التغطية' : 'Coverage' }}</option>
                                                    <option value="testimonials">{{ trans('testimonials') }}</option>
                                                    <option value="why-us">{{ trans('why-us') }}</option>
                                                    <option value="app-features">{{ trans('app-features') }}</option>
                                                    <option value="gifts-hero">{{ app()->getLocale() === 'ar' ? 'واجهة الورود والهدايا' : 'Gifts hero' }}</option>
                                                    <option value="gifts-collections">{{ app()->getLocale() === 'ar' ? 'تشكيلة الورود والهدايا' : 'Gifts collections' }}</option>
                                                    <option value="gifts-benefits">{{ app()->getLocale() === 'ar' ? 'مزايا الإهداء' : 'Gifts benefits' }}</option>
                                                    <option value="gifts-occasions">{{ app()->getLocale() === 'ar' ? 'المناسبات' : 'Gifts occasions' }}</option>
                                                    <option value="gifts-steps">{{ app()->getLocale() === 'ar' ? 'خطوات الطلب' : 'Gifts ordering steps' }}</option>
                                                    <option value="gifts-faq">{{ app()->getLocale() === 'ar' ? 'الأسئلة الشائعة للهدايا' : 'Gifts FAQ' }}</option>
                                                    <option value="gifts-cta">{{ app()->getLocale() === 'ar' ? 'دعوة طلب الهدايا' : 'Gifts call to action' }}</option>
                                                    <option value="b2b">{{ trans('b2b') }}</option>
                                                    <option value="blogs">{{ trans('blogs') }}</option>
                                                    <option value="contact">{{ trans('contact') }}</option>
                                                </select>

                                            </div>

                                            @if (($item?->slug ?? '') === 'services')
                                                <div class="col-12 row g-3 service-card-fields d-none">
                                                    <div class="col-md-6">
                                                        <label class="form-label">{{ app()->getLocale() === 'ar' ? 'رابط زر البطاقة' : 'Card button link' }}</label>
                                                        <input type="text" class="form-control" name="link_url" placeholder="/services/wash-and-iron">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">{{ app()->getLocale() === 'ar' ? 'أيقونة البطاقة' : 'Card icon' }}</label>
                                                        <select class="form-select" name="icon_class">
                                                            <option value="fa-solid fa-shirt">{{ app()->getLocale() === 'ar' ? 'ملابس' : 'Clothes' }}</option>
                                                            <option value="fa-solid fa-wand-magic-sparkles">{{ app()->getLocale() === 'ar' ? 'تنظيف' : 'Cleaning' }}</option>
                                                            <option value="fa-solid fa-rug">{{ app()->getLocale() === 'ar' ? 'سجاد' : 'Carpets' }}</option>
                                                            <option value="fa-solid fa-couch">{{ app()->getLocale() === 'ar' ? 'مفروشات' : 'Upholstery' }}</option>
                                                            <option value="fa-solid fa-shoe-prints">{{ app()->getLocale() === 'ar' ? 'أحذية' : 'Shoes' }}</option>
                                                            <option value="fa-solid fa-building">{{ app()->getLocale() === 'ar' ? 'شركات' : 'Business' }}</option>
                                                        </select>
                                                    </div>
                                                    @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                                                        <div class="col-md-6">
                                                            <label class="form-label">{{ app()->getLocale() === 'ar' ? 'نص الزر' : 'Button text' }} ({{ $language }})</label>
                                                            <input type="text" class="form-control" name="translations[{{ $locale }}][link_text]" maxlength="255">
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif

                                            @if (($item?->slug ?? '') === 'gifts')
                                                <div class="col-12 gift-slot-note d-none text-muted">
                                                    {{ app()->getLocale() === 'ar' ? 'هذه الفترات للعرض على الموقع فقط؛ لا تغيّر المواعيد المتاحة للحجز في التطبيق.' : 'These periods are displayed on the website only and do not change booking availability in the app.' }}
                                                </div>
                                                <div class="col-12 gift-delivery-slots d-none mt-3">
                                                    <h5>{{ app()->getLocale() === 'ar' ? 'فترات التوصيل المعروضة' : 'Displayed delivery periods' }}</h5>
                                                    <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'اسحب لترتيب الفترات، ثم اضغط إرسال لحفظ البطاقة والفترات معًا. هذه الفترات للعرض على الموقع فقط.' : 'Drag to reorder, then submit to save the card and periods together. These periods are for website display only.' }}</p>
                                                    <div class="gift-delivery-slots-list"></div>
                                                    <div id="gift-slots-payload-wrapper" data-cms-omit="true"><input type="hidden" name="gift_slots_payload"></div>
                                                    @can('dashboard.sections.create')
                                                    <button type="button" class="btn btn-outline-primary gift-slot-add mt-2">{{ app()->getLocale() === 'ar' ? 'إضافة فترة' : 'Add period' }}</button>
                                                    @endcan
                                                </div>
                                                <div class="col-12 gift-collection-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'عدّل صورة هذه البطاقة وعنوانها وعنوانها الفرعي ووصفها هنا. تظهر الصورة الأولى على الموقع.' : 'Edit this card’s image, title, subtitle and description here. The first image appears on the website.' }}</div>
                                                <div class="col-12 gift-collections-group-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'هذا القسم لعنوان ووصف تشكيلتنا. عدّل صورة كل بطاقة ونصوصها من البطاقة نفسها.' : 'This section controls the collection heading and description. Edit each card’s image and text on the card itself.' }}</div>
                                                <div class="col-md-6 gift-feature-icon d-none">
                                                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'أيقونة ميزة الإهداء' : 'Gift feature icon' }}</label>
                                                    <select class="form-select" name="icon_class" disabled>
                                                        <option value="fa-solid fa-gift">{{ app()->getLocale() === 'ar' ? 'هدية' : 'Gift' }}</option>
                                                        <option value="fa-solid fa-eye-slash">{{ app()->getLocale() === 'ar' ? 'إخفاء' : 'Hidden' }}</option>
                                                        <option value="fa-solid fa-location-dot">{{ app()->getLocale() === 'ar' ? 'موقع' : 'Location' }}</option>
                                                        <option value="fa-solid fa-pen">{{ app()->getLocale() === 'ar' ? 'بطاقة' : 'Card' }}</option>
                                                        <option value="fa-solid fa-calendar-days">{{ app()->getLocale() === 'ar' ? 'موعد' : 'Date' }}</option>
                                                        <option value="fa-solid fa-mobile-screen">{{ app()->getLocale() === 'ar' ? 'تطبيق' : 'App' }}</option>
                                                    </select>
                                                </div>
                                            @endif
                                            @if (($item?->slug ?? '') === 'home')
                                                <div class="col-12 home-hero-items d-none">
                                                    <p class="text-muted">{{ app()->getLocale() === 'ar' ? 'عدّل النقاط والأرقام هنا. يُحفظ كل عنصر بزر الحفظ الخاص به، وتُحفظ المقدمة بزر إرسال.' : 'Edit points and statistics here. Save each item with its own button and submit to save the introduction.' }}</p>
                                                    @include('pages::pages.pages.partials.home-hero-list', ['kind' => 'home-hero-fact'])
                                                    @include('pages::pages.pages.partials.home-hero-list', ['kind' => 'home-hero-stat'])
                                                </div>
                                                <div class="col-12 home-stat-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'اكتب قيمة الرقم في العنوان الفرعي؛ مدة التسليم تُقرأ من إعدادات نصوص الموقع.' : 'Enter a statistic’s value in the subtitle; delivery duration comes from website settings.' }}</div>
                                                <div class="col-12 home-hero-fact-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'استخدم :free_delivery في العنوان لإظهار حد التوصيل المجاني من الإعدادات.' : 'Use :free_delivery in the title to display the configured free-delivery threshold.' }}</div>
                                                <div class="col-12 home-faq-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'استخدم :free_delivery لحد التوصيل المجاني و:clothes_duration لمدة الملابس في الإجابة.' : 'Use :free_delivery and :clothes_duration in the answer for the configured values.' }}</div>
                                                <div class="col-12 row home-order-fields d-none">
                                                    @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                                                        <div class="col-md-6">
                                                            <label class="form-label">{{ app()->getLocale() === 'ar' ? 'متى تناسب هذه الطريقة؟' : 'When is this method useful?' }} ({{ $language }})</label>
                                                            <input class="form-control" name="translations[{{ $locale }}][link_text]" maxlength="255">
                                                        </div>
                                                        <div class="col-md-6">
                                                            <label class="form-label">{{ app()->getLocale() === 'ar' ? 'الخطوات، مفصولة بالرمز |' : 'Steps separated by |' }} ({{ $language }})</label>
                                                            <input class="form-control" name="translations[{{ $locale }}][steps_text]" maxlength="1000">
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <div class="col-md-6 home-card-icon d-none">
                                                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'أيقونة البطاقة' : 'Card icon' }}</label>
                                                    <select class="form-select" name="icon_class" disabled>
                                                        @foreach (['fa-shirt' => 'Clothes / ملابس', 'fa-wand-magic-sparkles' => 'Cleaning / تنظيف', 'fa-check' => 'Check / فحص', 'fa-house' => 'Home / منزل', 'fa-wallet' => 'Wallet / محفظة', 'fa-user-plus' => 'Invite / دعوة', 'fa-star' => 'Points / نقاط', 'fa-box' => 'Order / طلب', 'fa-tag' => 'Price / سعر'] as $icon => $label)
                                                            <option value="fa-solid {{ $icon }}">{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                    <small class="text-muted">{{ app()->getLocale() === 'ar' ? 'في بطاقات لماذا كلين ستيشن، افصل الكلمات في العنوان الفرعي بالرمز | لعرضها كوسوم.' : 'For Why Clean Station cards, separate tags in the subtitle with |.' }}</small>
                                                </div>
                                            @endif
                                            @if (($item?->slug ?? '') === 'pricing')
                                                <div class="col-12 pricing-policy-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'الوصف ملاحظة إضافية؛ الحد الأدنى ورسوم التوصيل وحد التوصيل المجاني تأتي من الإعدادات.' : 'The description is an additional note; minimum order, delivery fee and free-delivery threshold come from settings.' }}</div>
                                                <div class="col-12 pricing-slot-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'هذه الفترات للعرض في الموقع فقط؛ تعديلها لا يغيّر مواعيد الحجز الفعلية في التطبيق.' : 'These periods appear on the website only and do not change actual booking availability in the app.' }}</div>
                                                <div class="col-12 pricing-carpet-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'يمكن كتابة :price في وصف الحاسبة لإظهار سعر المتر من إعدادات الموقع.' : 'Use :price in the calculator description to display the configured price per square meter.' }}</div>
                                                <div class="col-md-6 pricing-highlight-fields d-none">
                                                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'أيقونة البطاقة' : 'Card icon' }}</label>
                                                    <select class="form-select" name="icon_class" disabled>
                                                        <option value="fa-solid fa-truck-fast">{{ app()->getLocale() === 'ar' ? 'توصيل' : 'Delivery' }}</option>
                                                        <option value="fa-solid fa-stopwatch">{{ app()->getLocale() === 'ar' ? 'مدة' : 'Time' }}</option>
                                                        <option value="fa-solid fa-shield-halved">{{ app()->getLocale() === 'ar' ? 'عناية' : 'Care' }}</option>
                                                    </select>
                                                    <small class="text-muted">{{ app()->getLocale() === 'ar' ? 'استخدم :free_delivery لحد التوصيل المجاني و :clothes_duration لمدة الملابس من الإعدادات.' : 'Use :free_delivery for the free-delivery threshold and :clothes_duration for the configured delivery time.' }}</small>
                                                </div>
                                            @endif
                                            @if (($item?->slug ?? '') === 'b2b')
                                                <div class="col-12 b2b-demo-note d-none text-muted">{{ app()->getLocale() === 'ar' ? 'هذه بيانات توضيحية للموقع. استخدم العنوان للاسم أو الرقم المرجعي، والعنوان الفرعي للقيمة أو الحالة، والوصف للتفاصيل.' : 'These are website demo data. Use the title for the name or reference, subtitle for the value or status, and description for details.' }}</div>
                                                <div class="col-12 row b2b-host-demo-fields d-none">
                                                    @foreach (['ar' => 'العربية', 'en' => 'English'] as $locale => $language)
                                                        <div class="col-md-6">
                                                            <label class="form-label">{{ app()->getLocale() === 'ar' ? 'النص أسفل رمز المثال' : 'Text below the example code' }} ({{ $language }})</label>
                                                            <input class="form-control" name="translations[{{ $locale }}][link_text]" maxlength="255">
                                                        </div>
                                                    @endforeach
                                                </div>
                                                <div class="col-md-6 b2b-feature-icon d-none">
                                                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'أيقونة الميزة' : 'Feature icon' }}</label>
                                                    <select class="form-select" name="icon_class" disabled>
                                                        <option value="fa-solid fa-building">{{ app()->getLocale() === 'ar' ? 'فروع' : 'Branches' }}</option>
                                                        <option value="fa-solid fa-file-invoice">{{ app()->getLocale() === 'ar' ? 'فواتير' : 'Invoices' }}</option>
                                                        <option value="fa-solid fa-check">{{ app()->getLocale() === 'ar' ? 'اعتماد' : 'Check' }}</option>
                                                        <option value="fa-solid fa-star">{{ app()->getLocale() === 'ar' ? 'تقييم' : 'Rating' }}</option>
                                                        <option value="fa-solid fa-percent">{{ app()->getLocale() === 'ar' ? 'نسبة' : 'Percentage' }}</option>
                                                    </select>
                                                </div>
                                            @endif
                                            @if (in_array($item?->slug ?? '', ['coverage', 'riyadh'], true))
                                                <div class="col-md-6 coverage-highlight-fields d-none">
                                                    <label class="form-label">{{ app()->getLocale() === 'ar' ? 'أيقونة البطاقة' : 'Card icon' }}</label>
                                                    <select class="form-select" name="icon_class" disabled>
                                                        <option value="fa-solid fa-truck-fast">{{ app()->getLocale() === 'ar' ? 'توصيل' : 'Delivery' }}</option>
                                                        <option value="fa-solid fa-stopwatch">{{ app()->getLocale() === 'ar' ? 'مدة' : 'Time' }}</option>
                                                        <option value="fa-solid fa-calendar-days">{{ app()->getLocale() === 'ar' ? 'موعد' : 'Schedule' }}</option>
                                                    </select>
                                                    <small class="text-muted">{{ app()->getLocale() === 'ar' ? 'استخدم :free_delivery لحد التوصيل المجاني، و :clothes_duration لمدة الملابس، و :pickup_window لأوقات التغطية من الإعدادات.' : 'Use :free_delivery, :clothes_duration and :pickup_window to display values from settings.' }}</small>
                                                </div>
                                            @endif

                                            <div class="col-lg-9 ml-lg-auto">
                                                <button type="submit"
                                                    class="btn btn-primary font-weight-bold mr-2">{{ trans('Submit') }}</button>
                                            </div>

                                            <div class="col-12" id="entities-div"></div>
                                            <div class="col-12 mt-4 testimonial-manager-panel" id="testimonials-manager-panel" style="display:none">
                                                <div class="testimonial-manager-header">
                                                    <div>
                                                        <h3>{{ app()->getLocale() === 'ar' ? 'بطاقات آراء العملاء' : 'Customer review cards' }}</h3>
                                                        <p>{{ app()->getLocale() === 'ar' ? 'عدّل عنوان ووصف القسم أعلاه، وأدِر بطاقات آراء العملاء من هذا الجدول.' : 'Edit the section heading and description above, and manage the customer review cards in this table.' }}</p>
                                                    </div>
                                                    <a href="{{ route('dashboard.testimonials.create') }}" class="btn btn-primary" target="_blank" rel="noopener">
                                                        <i class="fas fa-plus"></i> {{ app()->getLocale() === 'ar' ? 'إضافة بطاقة' : 'Add a card' }}
                                                    </a>
                                                </div>
                                                <div class="table-responsive testimonial-manager-table-wrap">
                                                    <table class="table align-middle table-hover testimonial-manager-table">
                                                        <thead>
                                                            <tr>
                                                                <th>#</th>
                                                                <th>{{ app()->getLocale() === 'ar' ? 'الاسم' : 'Name' }}</th>
                                                                <th>{{ app()->getLocale() === 'ar' ? 'التصنيف' : 'Category' }}</th>
                                                                <th>{{ app()->getLocale() === 'ar' ? 'محتوى البطاقة' : 'Review' }}</th>
                                                                <th>{{ app()->getLocale() === 'ar' ? 'الحالة' : 'Status' }}</th>
                                                                <th>{{ app()->getLocale() === 'ar' ? 'الإجراء' : 'Action' }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @forelse($testimonials as $testimonial)
                                                                @php
                                                                    $testimonialAr = $testimonial->translate('ar');
                                                                    $testimonialEn = $testimonial->translate('en');
                                                                @endphp
                                                                <tr>
                                                                    <td>{{ $loop->iteration }}</td>
                                                                    <td>
                                                                        <div class="testimonial-manager-person">
                                                                            @if(filled($testimonial->avatar))
                                                                                <img src="{{ $testimonial->image_url }}" alt="{{ $testimonialAr?->name ?: $testimonialEn?->name }}" loading="lazy">
                                                                            @endif
                                                                            <div>
                                                                                <strong>{{ $testimonialAr?->name ?: $testimonialEn?->name }}</strong>
                                                                                @if($testimonialEn?->name && $testimonialAr?->name)<small>{{ $testimonialEn->name }}</small>@endif
                                                                            </div>
                                                                        </div>
                                                                    </td>
                                                                    <td>
                                                                        {{ $testimonialAr?->title ?: $testimonialAr?->location ?: $testimonialEn?->title ?: $testimonialEn?->location }}
                                                                    </td>
                                                                    <td class="testimonial-manager-review">
                                                                        <span>{{ $testimonialAr?->body ?: $testimonialEn?->body }}</span>
                                                                        @if(filled($testimonialEn?->body))<small>{{ $testimonialEn->body }}</small>@endif
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge {{ $testimonial->is_active ? 'badge-light-success' : 'badge-light-secondary' }}">
                                                                            {{ app()->getLocale() === 'ar' ? ($testimonial->is_active ? 'نشط' : 'متوقف') : ($testimonial->is_active ? 'Active' : 'Inactive') }}
                                                                        </span>
                                                                    </td>
                                                                    <td>
                                                                        <a href="{{ route('dashboard.testimonials.edit', $testimonial->id) }}" class="btn btn-sm btn-light-primary" target="_blank" rel="noopener">
                                                                            {{ app()->getLocale() === 'ar' ? 'تعديل' : 'Edit' }}
                                                                        </a>
                                                                        <button type="button" class="btn btn-sm btn-light-danger testimonial-delete-button" data-url="{{ route('dashboard.testimonials.delete', $testimonial->id) }}">
                                                                            {{ app()->getLocale() === 'ar' ? 'حذف' : 'Delete' }}
                                                                        </button>
                                                                    </td>
                                                                </tr>
                                                            @empty
                                                                <tr>
                                                                    <td colspan="6" class="text-center text-muted py-5">{{ app()->getLocale() === 'ar' ? 'لا توجد بطاقات آراء بعد.' : 'There are no review cards yet.' }}</td>
                                                                </tr>
                                                            @endforelse
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>

                            </div>
                        </div>
                    </div>
                    <div class="modal fade" id="sectionsDeleteModel" tabindex="-1"
                        aria-labelledby="sectionsDeleteModelLabel" aria-hidden="true">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h5 class="modal-title" id="sectionsDeleteModelLabel">{{ trans('Delete sections') }}
                                        <span></span></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                        aria-label="Close"></button>
                                </div>
                                <div class="modal-body">
                                    {{ trans('Are you sure you want to delete the sections') }} <span></span>?
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary"
                                        data-bs-dismiss="modal">{{ trans('Close') }}</button>
                                    <button type="button"
                                        class="btn btn-danger items-final-delete">{{ trans('Delete') }}</button>
                                </div>
                            </div>
                        </div>
                    </div>



                </div>
                <!--end::Card-->
            </div>
            <!--end::Container-->
        </div>
        <!--end::Post-->
    </div>
    <!--end::Content-->
    @include('media::mediaCenter.modal')
@endsection
@push('css')
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <link href="{{ asset('control') }}/js/custom/crud/form.css" rel="stylesheet" type="text/css" />
    <style>
        .page-editor-card { border: 0; border-radius: 16px; box-shadow: 0 8px 28px rgba(31, 51, 100, .07); }
        .page-editor-form .card-body { padding: clamp(16px, 2.4vw, 30px); row-gap: 8px; }
        .page-editor-form .form-group { margin-bottom: 14px !important; }
        .page-editor-form .nav-tabs { border-bottom-color: #e7ebf2; }
        .page-editor-form .page-seo-card { min-width: 0; }
        .page-editor-form .page-seo-card .nav.nav-tabs { width: 100%; max-width: 100%; margin-inline: 0 !important; padding-inline: 8px; box-sizing: border-box; background: transparent; }
        .page-editor-form .page-seo-card .nav.nav-tabs .nav-item { flex: 0 0 auto; }
        .page-editor-form .page-seo-card .tab-content, .page-editor-form .page-seo-card .tab-pane, .page-editor-form .page-seo-card .row { min-width: 0; }
        .page-editor-form .tab-content { padding: 4px 0 0; }
        .page-editor-form textarea.form-control { height: 112px !important; min-height: 88px; resize: vertical; }
        .page-editor-form .editor-container { height: 180px; border: 1px solid #e1e6ef; border-radius: 10px; overflow-y: auto; margin-bottom: 8px; }
        .page-editor-form .editor-container .ql-editor { min-height: 130px; }
        .page-editor-form .card-footer { position: sticky; bottom: 0; z-index: 3; background: rgba(255,255,255,.96); border-top: 1px solid #edf0f5; padding: 12px 24px; }
        .page-editor-form .card-footer .col-lg-9 { width: 100%; text-align: end; }
        .gift-section-intro { color: #68758b; margin: 6px 0 14px; }
        .gift-advanced-settings { border: 1px solid #e5eaf2; border-radius: 10px; padding: 12px 16px; }
        .gift-advanced-settings > summary { cursor: pointer; color: #344b6a; font-weight: 600; }
        .gift-advanced-settings[open] > summary { margin-bottom: 14px; }
        .gift-section-nav { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 18px; }
        .gift-section-tab { border: 1px solid #dbe4f1; background: #fff; color: #344b6a; border-radius: 9px; padding: 9px 14px; font-weight: 600; }
        .gift-section-tab:hover, .gift-section-tab[aria-pressed="true"] { background: #edf4ff; border-color: #4e7dbb; color: #315d9b; }
        .gift-section-tab:focus-visible { outline: 2px solid #315d9b; outline-offset: 2px; }
        .gift-section-count { color: #7185a2; font-size: 12px; margin-inline-start: 4px; }
        .gift-section-empty { color: #68758b; margin: 12px 0; }
        .gift-group-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 14px 16px; margin-bottom: 16px; border: 1px solid #dbe4f1; border-radius: 9px; background: #f6f9fe; }
        .gift-group-heading-label { display: block; color: #68758b; font-size: 12px; margin-bottom: 4px; }
        .gift-slot-entry { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; padding: 10px; border-bottom: 1px solid #dbe4f1; }
        .gift-slot-entry-actions { display: flex; gap: 8px; }
        .gift-slot-inputs { display: flex; flex: 1; flex-wrap: wrap; gap: 8px; }
        .gift-slot-inputs input { flex: 1 1 150px; }
        .gift-slot-drag { border: 0; background: transparent; color: #5579a8; cursor: grab; padding: 8px; touch-action: none; }
        .gift-slot-drag:focus-visible { outline: 2px solid #3f6fae; }
        #page-sections-table tr[hidden], .gift-section-tab[hidden] { display: none !important; }
        .gift-section-table-ar :is(th,td):is(:nth-child(2),:nth-child(4),:nth-child(5),:nth-child(6),:nth-child(7)),
        .gift-section-table-en :is(th,td):is(:nth-child(1),:nth-child(2),:nth-child(3),:nth-child(5),:nth-child(7)) { display: none; }
        .gift-section-table td { vertical-align: middle; }
        .section-order-hint { margin: 4px 0 12px; color: #68758b; font-size: 13px; }
        #page-sections-table .section-drag-handle { display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; margin-top: 6px; padding: 0; border: 0; border-radius: 6px; background: transparent; color: #7185a2; cursor: grab; touch-action: none; }
        #page-sections-table .section-drag-handle[hidden] { display: none; }
        #page-sections-table .section-drag-handle:hover { background: #edf3fa; color: #3f6fae; }
        #page-sections-table .section-drag-handle:active { cursor: grabbing; }
        #page-sections-table .section-drag-handle:focus-visible { outline: 2px solid #3f6fae; outline-offset: 2px; }
        #page-sections-table .section-drag-placeholder > td { background: #eaf2fc !important; }
        .testimonial-manager-panel { border: 1px solid #e7ebf2; border-radius: 14px; background: #f8faff; padding: 18px; }
        .testimonial-manager-header { display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 14px; }
        .testimonial-manager-header h3 { margin: 0 0 4px; color: #1f3364; font-size: 18px; font-weight: 700; }
        .testimonial-manager-header p { margin: 0; color: #727b8c; font-size: 13px; }
        .testimonial-manager-table-wrap { max-height: 360px; overflow: auto; border: 1px solid #e7ebf2; border-radius: 10px; background: #fff; }
        .testimonial-manager-table { min-width: 850px; margin: 0; }
        .testimonial-manager-table thead th { position: sticky; top: 0; z-index: 1; background: #f0f4fa; color: #4c5870; white-space: nowrap; }
        .testimonial-manager-table td { max-width: 210px; color: #4f596d; font-size: 13px; }
        .testimonial-manager-table td small { display: block; margin-top: 4px; color: #8891a1; font-weight: 400; }
        .testimonial-manager-person { display: flex; align-items: center; gap: 10px; min-width: 150px; }
        .testimonial-manager-person img { width: 42px; height: 42px; flex: 0 0 42px; border-radius: 50%; object-fit: cover; border: 1px solid #e7ebf2; background: #f0f4fa; }
        .testimonial-manager-review span, .testimonial-manager-review small { display: -webkit-box; overflow: hidden; -webkit-box-orient: vertical; -webkit-line-clamp: 3; }
        @media (max-width: 767px) { .page-editor-form .card-body { padding: 14px; } .page-editor-form .nav-tabs .nav-link { padding: 8px 12px; } }
        @media (max-width: 767px) { .testimonial-manager-header { align-items: flex-start; flex-direction: column; } }
    </style>
@endpush
@push('js')
    @if (in_array($item?->slug ?? '', ['home', 'faq', 'why-us', 'b2b', 'contact', 'app'], true))
        <script src="{{ asset('control/js/custom/page-faq-editor.js') }}?v=20261206-hero-1" defer></script>
    @endif
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/TableDnD/1.0.5/jquery.tablednd.js"></script>
    <script src="{{ asset('control') }}/js/custom/crud/form.js?v=20261206-3"></script>
    <script src="{{ asset('control/assets/vendor/libs/sortablejs/sortable.js') }}"></script>
    <script>
        $(document).ready(function() {
            var sectionsData = {!! json_encode($sectionsData) !!};
            $('#pageContentPreview').on('show.bs.modal', function () {
                const container = document.getElementById('pageContentPreviewBody');
                container.replaceChildren();
                const addText = (parent, tag, value, className) => {
                    const element = document.createElement(tag);
                    element.textContent = value || '';
                    if (className) element.className = className;
                    parent.appendChild(element);
                };
                const plainText = value => new DOMParser().parseFromString(String(value || ''), 'text/html').body.textContent.trim();
                ['ar', 'en'].forEach(locale => {
                    const language = document.createElement('section');
                    language.dir = locale === 'ar' ? 'rtl' : 'ltr';
                    language.className = 'border rounded p-4 mb-4';
                    addText(language, 'h3', locale === 'ar' ? 'العربية' : 'English', 'fs-5');
                    addText(language, 'h4', document.getElementById('title-' + locale)?.value, 'fs-6');
                    addText(language, 'p', plainText(document.getElementById('description-' + locale)?.value));
                    const seoTitle = document.querySelector('#operation-form [name="translations[' + locale + '][meta_title]"]')?.value;
                    const seoDescription = document.querySelector('#operation-form [name="translations[' + locale + '][meta_description]"]')?.value;
                    if (seoTitle) addText(language, 'p', (locale === 'ar' ? 'عنوان نتائج البحث: ' : 'Search title: ') + seoTitle, 'mb-1 text-muted');
                    if (seoDescription) addText(language, 'p', (locale === 'ar' ? 'وصف نتائج البحث: ' : 'Search description: ') + seoDescription, 'mb-1 text-muted');
                    document.querySelectorAll('#page-sections-table tbody tr').forEach(row => {
                        const data = $(row).data('data');
                        const translation = data?.translations?.[locale];
                        if (!translation) return;
                        const section = document.createElement('div');
                        section.className = 'border-top pt-3 mt-3';
                        addText(section, 'strong', translation.title);
                        if (translation.small_title) addText(section, 'p', translation.small_title, 'mb-1 text-muted');
                        if (translation.description) addText(section, 'p', plainText(translation.description), 'mb-1');
                        if (translation.link_text) addText(section, 'p', translation.link_text, 'mb-1');
                        if (translation.steps_text) addText(section, 'p', translation.steps_text.split('|').join(' · '), 'mb-1');
                        language.appendChild(section);
                    });
                    container.appendChild(language);
                });
            });
            const updateServiceCardFields = () => $('.service-card-fields').toggleClass('d-none', $('#page_id-template').val() !== 'service-card');
            $(document).on('change', '#page_id-template', updateServiceCardFields);
            $('#sectionsModal').on('shown.bs.modal', updateServiceCardFields);
            const updateGiftFeatureIcon = () => {
                const enabled = ['gift-benefit-item', 'gift-delivery-item'].includes($('#page_id-template').val());
                const collectionCard = ['gift-collection-item', 'gifts-collection-bouquet', 'gifts-collection-vase'].includes($('#page_id-template').val());
                $('.gift-feature-icon').toggleClass('d-none', !enabled).find('select').prop('disabled', !enabled);
                $('.gift-slot-note').toggleClass('d-none', $('#page_id-template').val() !== 'gift-slot-item');
                $('.gift-collection-note').toggleClass('d-none', !collectionCard);
                $('.gift-collections-group-note').toggleClass('d-none', $('#page_id-template').val() !== 'gifts-collections');
                $('.gift-delivery-slots').toggleClass('d-none', $('#page_id-template').val() !== 'gift-delivery-item');
                if ($('#page_id-template').val() !== 'gift-delivery-item') $('#gift-slots-payload-wrapper').attr('data-cms-omit', 'true');
                $('#image-div .media-center-group').data('max', collectionCard ? 1 : 3);
            };
            $(document).on('change', '#page_id-template', updateGiftFeatureIcon);
            $('#sectionsModal').on('shown.bs.modal', updateGiftFeatureIcon);
            const updateHomeCardIcon = () => {
                const enabled = ['home-why-item', 'home-app-item'].includes($('#page_id-template').val());
                $('.home-card-icon').toggleClass('d-none', !enabled).find('select').prop('disabled', !enabled);
                $('.home-order-fields').toggleClass('d-none', $('#page_id-template').val() !== 'home-order-item');
                $('.home-stat-note').toggleClass('d-none', !['home-stat-item', 'home-duration-stat', 'home-hero-stat'].includes($('#page_id-template').val()));
                $('.home-hero-fact-note').toggleClass('d-none', $('#page_id-template').val() !== 'home-hero-fact');
                $('.home-hero-items').toggleClass('d-none', $('#page_id-template').val() !== 'hero');
                $('.home-faq-note').toggleClass('d-none', $('#page_id-template').val() !== 'home-faq-item');
            };
            $(document).on('change', '#page_id-template', updateHomeCardIcon);
            $('#sectionsModal').on('shown.bs.modal', updateHomeCardIcon);
            const updatePricingPolicyNote = () => $('.pricing-policy-note').toggleClass('d-none', $('#page_id-template').val() !== 'pricing-policy-copy');
            $(document).on('change', '#page_id-template', updatePricingPolicyNote);
            $('#sectionsModal').on('shown.bs.modal', updatePricingPolicyNote);
            const updatePricingSlotNote = () => $('.pricing-slot-note').toggleClass('d-none', $('#page_id-template').val() !== 'pricing-slot-item');
            $(document).on('change', '#page_id-template', updatePricingSlotNote);
            $('#sectionsModal').on('shown.bs.modal', updatePricingSlotNote);
            const updatePricingCarpetNote = () => $('.pricing-carpet-note').toggleClass('d-none', $('#page_id-template').val() !== 'pricing-carpet-copy');
            $(document).on('change', '#page_id-template', updatePricingCarpetNote);
            $('#sectionsModal').on('shown.bs.modal', updatePricingCarpetNote);
            const updatePricingHighlight = () => {
                const enabled = $('#page_id-template').val() === 'pricing-highlight-item';
                $('.pricing-highlight-fields').toggleClass('d-none', !enabled).find('select').prop('disabled', !enabled);
            };
            $(document).on('change', '#page_id-template', updatePricingHighlight);
            $('#sectionsModal').on('shown.bs.modal', updatePricingHighlight);
            const updateB2bFeatureIcon = () => {
                const enabled = ['b2b-lms-feature-item', 'b2b-host-feature-item'].includes($('#page_id-template').val());
                $('.b2b-feature-icon').toggleClass('d-none', !enabled).find('select').prop('disabled', !enabled);
                $('.b2b-demo-note').toggleClass('d-none', !['b2b-demo-metric', 'b2b-demo-batch'].includes($('#page_id-template').val()));
                $('.b2b-host-demo-fields').toggleClass('d-none', $('#page_id-template').val() !== 'b2b-host-demo-copy');
            };
            $(document).on('change', '#page_id-template', updateB2bFeatureIcon);
            $('#sectionsModal').on('shown.bs.modal', updateB2bFeatureIcon);
            const updateCoverageHighlight = () => {
                const enabled = $('#page_id-template').val() === 'coverage-highlight-item';
                $('.coverage-highlight-fields').toggleClass('d-none', !enabled).find('select').prop('disabled', !enabled);
            };
            $(document).on('change', '#page_id-template', updateCoverageHighlight);
            $('#sectionsModal').on('shown.bs.modal', updateCoverageHighlight);
            let sectionOrderChanged = false;
            const sectionTableBody = document.querySelector('#page-sections-table tbody');
            const orderInputs = document.getElementById('section-order-inputs');
            const giftNav = document.querySelector('.gift-section-nav');
            const giftHeading = document.querySelector('.gift-group-heading');
            const editorGroups = @json($editorGroups);
            const giftHeadingTemplates = Object.fromEntries(Object.entries(editorGroups).filter(([, group]) => group[3]).map(([key, group]) => [key, group[3]]));
            const updateOrderControls = () => {
                if (!sectionTableBody) return;
                const visibleRows = [...sectionTableBody.querySelectorAll('tr')].filter(row => !row.hidden && (row.dataset.id || $(row).data('id')));
                const canReorder = visibleRows.length > 1;
                sectionTableBody.querySelectorAll('.section-drag-handle').forEach(handle => { handle.hidden = !canReorder; });
                document.querySelector('.section-order-hint')?.classList.toggle('d-none', !canReorder);
            };
            let giftHeadingRow = null;
            const giftGroups = Object.fromEntries(Object.entries(editorGroups).map(([key, group]) => [key, group[2]]));
            let selectedGiftGroup = Object.keys(giftGroups)[0] || 'other';
            const sectionTemplate = row => row.dataset.sectionTemplate || $(row).data('data')?.template;
            const refreshGiftGroups = () => {
                if (!giftNav || !sectionTableBody) return;
                const counts = {};
                let shown = 0;
                giftHeadingRow = null;
                const hasDeliveryCard = [...sectionTableBody.querySelectorAll('tr')].some(row => sectionTemplate(row) === 'gift-delivery-item');
                const hasHomeHero = @json(($item?->slug ?? '') === 'home') && [...sectionTableBody.querySelectorAll('tr')].some(row => sectionTemplate(row) === 'hero');
                sectionTableBody.querySelectorAll('tr').forEach(row => {
                    const template = sectionTemplate(row);
                    if (hasHomeHero && ['home-hero-fact', 'home-hero-stat'].includes(template)) { row.hidden = true; return; }
                    const group = Object.keys(giftGroups).find(key => giftGroups[key].includes(template)) || 'other';
                    const isHeading = giftHeadingTemplates[group] === template;
                    if (isHeading && group === selectedGiftGroup) giftHeadingRow = row;
                    if (isHeading) { row.hidden = true; return; }
                    if (template === 'gift-slot-item' && hasDeliveryCard) { row.hidden = true; return; }
                    counts[group] = (counts[group] || 0) + 1;
                    row.hidden = group !== selectedGiftGroup;
                    if (!row.hidden) shown++;
                });
                if (giftHeading) {
                    giftHeading.classList.toggle('d-none', !giftHeadingRow);
                    if (giftHeadingRow) {
                        const titleIndex = document.documentElement.lang === 'ar' ? 0 : 3;
                        giftHeading.querySelector('strong').textContent = giftHeadingRow.cells[titleIndex]?.textContent?.trim() || '';
                        giftHeading.querySelector('button').hidden = !giftHeadingRow.querySelector('.edit-item');
                    }
                }
                document.querySelectorAll('.page-group-resource').forEach(panel => {
                    counts[panel.dataset.group] = (counts[panel.dataset.group] || 0) + panel.querySelectorAll('.page-faq-entry').length;
                    panel.hidden = panel.dataset.group !== selectedGiftGroup;
                });
                giftNav.querySelectorAll('[data-gift-group]').forEach(button => {
                    const group = button.dataset.giftGroup;
                    button.setAttribute('aria-pressed', group === selectedGiftGroup ? 'true' : 'false');
                    button.querySelector('.gift-section-count').textContent = `(${counts[group] || 0})`;
                    if (group === 'other') button.hidden = !counts[group];
                });
                document.querySelector('.gift-section-empty')?.classList.toggle('d-none', shown > 0 || !!document.querySelector('.page-group-resource:not([hidden])'));
                updateOrderControls();
            };
            giftHeading?.querySelector('button').addEventListener('click', () => giftHeadingRow?.querySelector('.edit-item')?.click());
            giftNav?.addEventListener('click', event => {
                const button = event.target.closest('[data-gift-group]');
                if (!button) return;
                selectedGiftGroup = button.dataset.giftGroup;
                refreshGiftGroups();
            });
            document.querySelectorAll('.page-group-resource .page-faq-list').forEach(list => {
                new MutationObserver(refreshGiftGroups).observe(list, { childList: true });
            });
            document.addEventListener('page-hero-item-change', event => {
                if (!sectionTableBody) return;
                const { entity, deletedId } = event.detail;
                const id = String(deletedId || entity?.id || '');
                let row = [...sectionTableBody.querySelectorAll('tr')].find(candidate => String(candidate.dataset.id) === id);
                if (deletedId) { row?.remove(); return; }
                if (!entity) return;
                if (!row) {
                    row = document.createElement('tr');
                    row.dataset.id = id;
                    row.dataset.sectionTemplate = entity.template;
                    for (let i = 0; i < 9; i++) row.append(document.createElement('td'));
                    sectionTableBody.append(row);
                }
                $(row).data('data', entity);
                row.cells[0].textContent = entity.translations?.ar?.title || '';
                row.cells[3].textContent = entity.translations?.en?.title || '';
                refreshGiftGroups();
            });
            const slotLabels = {
                remove: @json(app()->getLocale() === 'ar' ? 'حذف' : 'Delete'),
                empty: @json(app()->getLocale() === 'ar' ? 'لا توجد فترات توصيل.' : 'No delivery periods.'),
                ar: @json(app()->getLocale() === 'ar' ? 'الفترة بالعربية' : 'Period in Arabic'),
                en: @json(app()->getLocale() === 'ar' ? 'الفترة بالإنجليزية' : 'Period in English'),
                drag: @json(app()->getLocale() === 'ar' ? 'اسحب أو استخدم سهمي الأعلى والأسفل لترتيب الفترة' : 'Drag or use up and down arrows to reorder'),
            };
            const slotPermissions = { edit: @json(auth()->user()?->can('dashboard.sections.edit') ?? false), remove: @json(auth()->user()?->can('dashboard.sections.delete') ?? false) };
            let slotDraft = [], slotBase = [], slotSortable = null;
            const slotList = document.querySelector('.gift-delivery-slots-list');
            const syncSlotPayload = () => {
                const wrapper = document.getElementById('gift-slots-payload-wrapper');
                if (!wrapper || !slotList) return;
                slotDraft = [...slotList.querySelectorAll('.gift-slot-entry')].map(entry => entry.slotData);
                wrapper.querySelector('input').value = JSON.stringify({ base: slotBase, slots: slotDraft });
                wrapper.dataset.cmsOmit = 'false';
            };
            const renderDeliverySlots = () => {
                if (!slotList) return;
                slotList.replaceChildren();
                if (!slotDraft.length) { slotList.textContent = slotLabels.empty; return; }
                slotDraft.forEach(slot => {
                    const entry = document.createElement('div');
                    entry.className = 'gift-slot-entry';
                    entry.slotData = slot;
                    if (slotPermissions.edit && slotDraft.length > 1) {
                        const handle = document.createElement('button');
                        handle.type = 'button';
                        handle.className = 'gift-slot-drag';
                        handle.setAttribute('aria-label', slotLabels.drag);
                        handle.title = slotLabels.drag;
                        handle.innerHTML = '<i class="fas fa-grip-vertical" aria-hidden="true"></i>';
                        handle.addEventListener('keydown', event => {
                            if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
                            event.preventDefault();
                            const sibling = event.key === 'ArrowUp' ? entry.previousElementSibling : entry.nextElementSibling;
                            if (!sibling) return;
                            if (event.key === 'ArrowUp') slotList.insertBefore(entry, sibling);
                            else slotList.insertBefore(sibling, entry);
                            syncSlotPayload();
                            handle.focus();
                        });
                        entry.append(handle);
                    }
                    const inputs = document.createElement('div');
                    inputs.className = 'gift-slot-inputs';
                    ['ar', 'en'].forEach(locale => {
                        const input = document.createElement('input');
                        input.type = 'text'; input.className = 'form-control';
                        input.lang = locale; input.dir = locale === 'ar' ? 'rtl' : 'ltr';
                        input.value = slot[locale]; input.placeholder = slotLabels[locale];
                        input.setAttribute('aria-label', slotLabels[locale]);
                        input.disabled = !slotPermissions.edit;
                        input.addEventListener('input', () => { slot[locale] = input.value; syncSlotPayload(); });
                        inputs.append(input);
                    });
                    entry.append(inputs);
                    if (slotPermissions.remove || !slot.id) {
                        const remove = document.createElement('button');
                        remove.type = 'button'; remove.className = 'btn btn-sm btn-outline-primary';
                        remove.textContent = slotLabels.remove;
                        remove.addEventListener('click', () => { entry.remove(); syncSlotPayload(); renderDeliverySlots(); });
                        entry.append(remove);
                    }
                    slotList.append(entry);
                });
            };
            $('#sectionsModal').on('shown.bs.modal', function () {
                if ($('#page_id-template').val() !== 'gift-delivery-item' || !slotList) return;
                const rows = [...sectionTableBody.querySelectorAll('tr')].filter(row => sectionTemplate(row) === 'gift-slot-item');
                slotBase = rows.map(row => {
                    const data = $(row).data('data');
                    return { id: Number(data.id), order: data.order == null ? null : Number(data.order), ar: data.translations?.ar?.title || '', en: data.translations?.en?.title || '' };
                });
                slotDraft = slotBase.map(({id, ar, en}) => ({ id, ar, en }));
                document.getElementById('gift-slots-payload-wrapper').dataset.cmsOmit = 'true';
                renderDeliverySlots();
                if (!slotSortable && typeof Sortable === 'function') slotSortable = Sortable.create(slotList, { handle: '.gift-slot-drag', animation: 150, onEnd: syncSlotPayload });
            });
            $('.gift-slot-add').on('click', function () {
                slotDraft.push({ id: null, ar: '', en: '' });
                renderDeliverySlots(); syncSlotPayload();
            });
            $(document).on('page-editor-slots-saved', function (_event, slots) {
                if (!sectionTableBody) return;
                [...sectionTableBody.querySelectorAll('tr')].filter(row => sectionTemplate(row) === 'gift-slot-item').forEach(row => row.remove());
                slots.forEach(data => {
                    const row = $('<tr>').attr('data-id', data.id).attr('data-section-template', 'gift-slot-item').data('data', data);
                    [data.translations?.ar?.title, '', '', data.translations?.en?.title, '', '', '', @json(app()->getLocale() === 'ar' ? 'فترة توصيل الهدايا' : 'Gift delivery period')].forEach(value => row.append($('<td>').text(value || '')));
                    const actions = $('<div>').addClass('d-flex justify-content-center');
                    if (slotPermissions.edit) actions.append($('<button type="button">').addClass('btn-operation edit-item mx-1').data('href', data.updateUrl).append($('<i>').addClass('fas fa-pencil-alt')));
                    if (slotPermissions.remove) actions.append($('<button type="button">').addClass('btn-operation delete-item mx-1').data('href', data.deleteUrl).append($('<i>').addClass('fas fa-trash')));
                    row.append($('<td>').addClass('options').append(actions));
                    $(sectionTableBody).append(row);
                });
            });
            const dragTitle = @json(app()->getLocale() === 'ar' ? 'اسحب لتغيير الترتيب' : 'Drag to reorder');
            const dragLabel = @json(app()->getLocale() === 'ar' ? 'ترتيب القسم: اسحب أو استخدم سهمي الأعلى والأسفل' : 'Reorder section: drag or use up and down arrow keys');
            const ensureDragHandles = () => {
                if (!sectionTableBody) return;
                sectionTableBody.querySelectorAll('tr').forEach(row => {
                    if (!(row.dataset.id || $(row).data('id')) || row.querySelector('.section-drag-handle')) return;
                    const cell = row.lastElementChild;
                    if (!cell) return;
                    const handle = document.createElement('button');
                    handle.type = 'button';
                    handle.className = 'section-drag-handle';
                    handle.title = dragTitle;
                    handle.setAttribute('aria-label', dragLabel);
                    const icon = document.createElement('i');
                    icon.className = 'fas fa-grip-vertical';
                    icon.setAttribute('aria-hidden', 'true');
                    handle.append(icon);
                    cell.append(handle);
                });
            };
            const syncSectionOrder = () => {
                if (!sectionOrderChanged || !sectionTableBody || !orderInputs) return;
                orderInputs.replaceChildren();
                [...sectionTableBody.querySelectorAll('tr')].forEach((row, index) => {
                    const sectionId = row.dataset.id || $(row).data('id');
                    if (!sectionId) return;
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `sections_order[${index}]`;
                    input.value = sectionId;
                    orderInputs.append(input);
                });
            };
            $(document).on('keydown', '#page-sections-table .section-drag-handle', function (event) {
                if (event.key !== 'ArrowUp' && event.key !== 'ArrowDown') return;
                event.preventDefault();
                const row = this.closest('tr');
                let sibling = event.key === 'ArrowUp' ? row.previousElementSibling : row.nextElementSibling;
                while (sibling?.hidden) sibling = event.key === 'ArrowUp' ? sibling.previousElementSibling : sibling.nextElementSibling;
                if (!sibling) return;
                if (event.key === 'ArrowUp') row.parentElement.insertBefore(row, sibling);
                else row.parentElement.insertBefore(sibling, row);
                sectionOrderChanged = true;
                syncSectionOrder();
                this.focus();
            });
            if (sectionTableBody) {
                ensureDragHandles();
                refreshGiftGroups();
                updateOrderControls();
                if (typeof Sortable === 'function') {
                    Sortable.create(sectionTableBody, {
                        handle: '.section-drag-handle',
                        draggable: 'tr:not([hidden])',
                        animation: 150,
                        ghostClass: 'section-drag-placeholder',
                        onEnd: function (event) {
                            if (event.oldIndex === event.newIndex) return;
                            sectionOrderChanged = true;
                            syncSectionOrder();
                        }
                    });
                }
                new MutationObserver(() => { ensureDragHandles(); refreshGiftGroups(); updateOrderControls(); syncSectionOrder(); }).observe(sectionTableBody, { childList: true });
            }
            $('.page-editor-form .nav-tabs, #sectionsModal .nav-tabs').each(function() {
                var tabs = $(this);
                var arabicButton = tabs.find('[data-bs-target$="-ar"]').first();
                var englishButton = tabs.find('[data-bs-target$="-en"]').first();
                if (!arabicButton.length || !englishButton.length) return;

                arabicButton.closest('li').prependTo(tabs);
                arabicButton.addClass('active').attr('aria-selected', 'true');
                englishButton.text('English').removeClass('active').attr('aria-selected', 'false');

                var arabicPane = $(arabicButton.attr('data-bs-target'));
                var englishPane = $(englishButton.attr('data-bs-target'));
                arabicPane.addClass('show active');
                englishPane.removeClass('show active');
            });

            $(document).on('click', '.testimonial-delete-button', function() {
                var button = $(this);
                var confirmMessage = @json(app()->getLocale() === 'ar' ? 'هل أنت متأكد من حذف بطاقة الرأي؟' : 'Delete this review card?');

                if (!window.confirm(confirmMessage)) return;

                button.prop('disabled', true);
                $.ajax({
                    url: button.data('url'),
                    type: 'DELETE',
                    data: { _token: $('meta[name="csrf-token"]').attr('content') },
                    success: function() { window.location.reload(); },
                    error: function() {
                        button.prop('disabled', false);
                        window.alert(@json(app()->getLocale() === 'ar' ? 'تعذر حذف بطاقة الرأي. حاول مرة أخرى.' : 'Could not delete this review card. Please try again.'));
                    }
                });
            });

            $('#page_id-template').change(function() {
                var template = $(this).val();
                var fields = ['title', 'small_title', 'description', 'image', 'video'];
                fields.forEach(function (field) {
                    var omit = sectionsData[template] && !sectionsData[template].has.includes(field);
                    $('#' + field + '-div').attr('data-cms-omit', omit ? 'true' : 'false');
                });
                $('#title-div').hide();
                $('#small_title-div').hide();
                $('#description-div').hide();
                $('#image-div').hide();
                $('#video-div').hide();
                $('#entities-div').empty();
                $('#testimonials-manager-panel').toggle(template === 'testimonials');
                if (!sectionsData[template]) return;
                let has = sectionsData[template].has;
                has.forEach(element => {
                    $('#' + element + '-div').show();
                });
                let entities = sectionsData[template].entity;
                let entitiesHtml = '';
                entities.forEach(element => {
                    if(element.route && element.title_key){
                        entitiesHtml += `<a class="btn btn-sm btn-outline-primary m-2" href="${element.route}" target="_blank" rel="noopener">${element.title_key}</a>`;
                    }
                });
                $('#entities-div').html(entitiesHtml);
            });
        });
    </script>
@endpush

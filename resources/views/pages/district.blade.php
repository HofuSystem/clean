@extends('layouts.landing')
@section('title', $title)

@php
    $rtl = app()->getLocale() === 'ar';
    $coverageTitle = $rtl ? 'تغطية الأحياء والمدن' : 'Cities and Districts Coverage';
    $northTitle = $rtl ? 'شمال الرياض' : 'North Riyadh';
    $crumbs = [
        ['@type' => 'ListItem', 'position' => 1, 'name' => $coverageTitle, 'item' => route('coverage')],
    ];
    if ($inNorth) {
        $crumbs[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $northTitle, 'item' => route('coverage.district', ['slug' => 'north-riyadh'])];
    }
    $crumbs[] = ['@type' => 'ListItem', 'position' => count($crumbs) + 1, 'name' => $area];
@endphp
@section('schema')
    <script type="application/ld+json">{!! \Illuminate\Support\Js::encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumbs]) !!}</script>
@endsection

@section('content')
    <article class="max-w-4xl mx-auto px-4 py-12">
        <nav aria-label="{{ $rtl ? 'مسار الصفحة' : 'Breadcrumb' }}" class="mb-6 text-sm text-sky-700">
            @foreach ($crumbs as $crumb)
                @if (isset($crumb['item']))
                    <a class="underline" href="{{ $crumb['item'] }}">{{ $crumb['name'] }}</a>
                    <span aria-hidden="true"> / </span>
                @else
                    <span aria-current="page">{{ $crumb['name'] }}</span>
                @endif
            @endforeach
        </nav>
        <div class="bg-white border border-gray-200 rounded-3xl p-6 md:p-10 space-y-5">
            <h1 class="text-3xl font-black text-slate-900">{{ $title }}</h1>
            <p class="text-slate-700 leading-relaxed">
                @if ($districtLinks)
                    {{ $rtl ? 'توفّر كلين ستيشن استلام الملابس من المنزل وتوصيلها بعد الغسيل في أحياء شمال الرياض المدرجة أدناه.' : 'Clean Station offers home laundry pickup and delivery in the North Riyadh districts listed below.' }}
                @else
                    {{ $rtl ? "تستلم كلين ستيشن الملابس من منزلك في حي {$area} بالرياض وتعيدها بعد الغسيل. حدّد عنوانك في التطبيق للتحقق من المواعيد المتاحة." : "Clean Station picks up laundry at your home in {$area}, Riyadh and delivers it back after cleaning. Enter your address in the app to check available times." }}
                @endif
            </p>
            <p class="text-slate-700 leading-relaxed">{{ $description }}</p>
            @if ($districtLinks)
                <h2 class="text-xl font-bold">{{ $rtl ? 'الأحياء المتاحة' : 'Available Districts' }}</h2>
                <ul class="flex flex-wrap gap-4">
                    @foreach ($districtLinks as $slug => $labels)
                        <li><a class="text-sky-700 underline" href="{{ route('coverage.district', ['slug' => $slug]) }}">{{ $labels[$rtl ? 0 : 1] }}</a></li>
                    @endforeach
                </ul>
            @endif
            <section class="space-y-3">
                @if ($districtLinks)
                    <h2 class="text-xl font-bold">{{ $rtl ? 'كيف ترتّب استلام ملابس مناسبة في شمال الرياض؟' : 'Planning laundry pickup in North Riyadh before an event?' }}</h2>
                    <p>{{ $rtl ? 'ابدأ بموعد المناسبة. بعد تحديد عنوانك في التطبيق، راجع موعد الإعادة المتاح لكل خدمة قبل اختيار وقت الاستلام. إذا كان طلبك يضم قطعًا تحتاج إلى عناية مختلفة، اذكر كل قطعة وخدمتها في ملاحظات الطلب.' : 'Start with the event date. Enter your address in the app and check the available return time for each service before choosing a pickup slot. If your items need different care, list each piece and its service in your order notes.' }}</p>
                @else
                    <h2 class="text-xl font-bold">{{ $rtl ? 'كيف تختار خدمة الغسيل؟' : 'Which laundry service should you choose?' }}</h2>
                @endif
                <ul class="space-y-2 text-slate-700">
                    @if ($districtLinks)
                        <li>
                            <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'dry-cleaning']) }}#care-guide">{{ $rtl ? 'العناية بالبدل الرسمية' : 'Formal suit care' }}</a>
                            {{ $rtl ? 'لمراجعة تعليمات الجاكيت والبنطال قبل تسليمهما.' : 'for checking jacket and trouser labels before pickup.' }}
                        </li>
                        @if ($showAbayaGuide)
                            <li>
                                <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'abayas']) }}#care-guide">{{ $rtl ? 'العناية بالعبايات المطرّزة' : 'Embroidered abaya care' }}</a>
                                {{ $rtl ? 'لتحديد تفاصيل التطريز والزينة التي تستحق التنبيه عند الطلب.' : 'for noting delicate embroidery and beadwork in your order.' }}
                            </li>
                        @endif
                    @endif
                    <li>
                        <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'wash-and-iron']) }}">{{ $rtl ? 'الغسيل والكي بالقطعة' : 'Wash and iron by item' }}</a>
                        {{ $rtl ? 'لمراجعة سعر كل قطعة، مثل الثوب أو القميص.' : 'to check individual prices for items such as thobes and shirts.' }}
                    </li>
                    <li>
                        <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'shoe-care']) }}#pickup">{{ $rtl ? 'تنظيف الأحذية' : 'Shoe cleaning' }}</a>
                        {{ $rtl ? 'لمعرفة التفاصيل التي تهمّ فريق العناية قبل استلام حذائك.' : 'for what to tell the care team before pickup.' }}
                    </li>
                    <li>
                        <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'carpet-upholstery-cleaning']) }}#rug-measurement">{{ $rtl ? 'غسيل السجاد' : 'Carpet cleaning' }}</a>
                        {{ $rtl ? 'لمعرفة طريقة قياس السجادة وتقدير التكلفة حسب المساحة.' : 'to measure your rug and estimate the cost by area.' }}
                    </li>
                    <li>
                        <a class="text-sky-700 underline" href="{{ route('pricing') }}">{{ $rtl ? 'قائمة الأسعار' : 'Price list' }}</a>
                        {{ $rtl ? 'لمقارنة تكلفة القطع بالحقائب ومراجعة شروط التوصيل قبل الطلب.' : 'to compare individual prices with laundry bags and review delivery terms.' }}
                    </li>
                </ul>
            </section>
            <div class="flex flex-wrap items-center gap-4">
                <a href="{{ config('analytics.web_download_url') }}" data-app-cta class="bg-sky-700 rounded-full px-6 py-3 text-white font-bold">{{ $rtl ? 'اطلب عبر التطبيق' : 'Order in the App' }}</a>
                <a href="{{ route('services') }}" class="text-sky-700 underline">{{ $rtl ? 'استعرض الخدمات' : 'Browse Services' }}</a>
            </div>
        </div>
    </article>
@endsection

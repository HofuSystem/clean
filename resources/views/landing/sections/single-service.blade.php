@php
    $isRtl = app()->getLocale() == 'ar';
    $name = $serviceConfig['name'] ?? ($category ? $category->name : $title);
    $tagline = $serviceConfig['tagline'] ?? ($isRtl ? 'خدمات كلين ستيشن المتميزة' : 'Clean Station Premium Services');
    $headline = $serviceConfig['headline'] ?? $title;
    $mainDescription = $serviceConfig['description'] ?? ($category ? $category->description : $description);
    $suitableTitle = $serviceConfig['suitable_title'] ?? ($isRtl ? 'القطع المناسبة للخدمة' : 'Suitable Items');
    $suitableItems = $serviceConfig['suitable_items'] ?? [];
    $sections = $serviceConfig['sections'] ?? [];
    $faqs = $serviceConfig['faqs'] ?? [];
    $serviceIcon = $icon ?? 'fa-solid fa-shirt';
@endphp

<div class="bg-gray-50 font-['Tajawal'] pb-16 min-h-screen">
    <div class="max-w-4xl mx-auto px-4 py-8 md:py-12">
        <!-- Breadcrumbs -->
        <nav class="text-sm text-gray-500 mb-6 flex items-center gap-2 {{ $isRtl ? 'text-right' : 'text-left' }}" aria-label="{{ $isRtl ? 'مسار الصفحة' : 'Breadcrumb' }}">
            <a href="{{ route('home') }}" class="hover:text-sky-600 transition">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a>
            <span class="text-gray-300">/</span>
            <a href="{{ route('services') }}" class="hover:text-sky-600 transition">{{ $isRtl ? 'الخدمات' : 'Services' }}</a> 
            <span class="text-gray-300">/</span>
            <span class="text-gray-800 font-medium">{{ $name }}</span>
        </nav>

        <!-- Main Article -->
        <article class="bg-white rounded-3xl p-6 sm:p-8 md:p-12 shadow-sm border border-gray-100 space-y-8 {{ $isRtl ? 'text-right' : 'text-left' }}">
            <!-- Header -->
            <header>
                <div class="flex items-center justify-between mb-4">
                    <span class="text-sky-600 font-bold text-xs uppercase tracking-widest block">
                        {{ $tagline }}
                    </span>
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl">
                        <i class="{{ $serviceIcon }}"></i>
                    </div>
                </div>
                
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-900 leading-tight mb-4">
                    {{ $headline }}
                </h1>
                <p class="text-gray-600 text-base md:text-lg leading-relaxed">
                    {{ $mainDescription }}
                </p>
            </header>

            @if (!empty($carePrices))
                <section id="care-prices" class="space-y-4">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">
                        @if ($slug === 'abayas')
                            {{ $isRtl ? 'كم سعر غسيل العباية وكيّها في الرياض؟' : 'How much does abaya cleaning and pressing cost in Riyadh?' }}
                        @else
                            {{ $isRtl ? 'كم سعر غسيل البطانية حسب المقاس في الرياض؟' : 'How much does blanket cleaning cost by size in Riyadh?' }}
                        @endif
                    </h2>
                    @foreach ($carePrices as $item => $amounts)
                        <div class="rounded-2xl bg-gray-50 p-4">
                            <h3 class="font-bold text-slate-900">{{ $item }}</h3>
                            <dl class="divide-y divide-gray-200">
                                @foreach ($amounts as $care => $amount)
                                    <div class="flex justify-between gap-4 py-2">
                                        <dt>{{ $care }}</dt>
                                        <dd class="font-bold">{{ $amount }} {{ $isRtl ? 'ر.س للقطعة' : 'SAR per item' }}</dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                    <p class="text-gray-600">
                        {{ $isRtl ? 'راجِع تعليمات العناية على ملصق القطعة قبل اختيار طريقة التنظيف.' : 'Check the care label before choosing a cleaning method.' }}
                    </p>
                </section>
            @endif

            @if (($slug ?? null) === 'carpet-upholstery-cleaning')
                <section id="rug-measurement" class="space-y-3 scroll-mt-24">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">{{ $isRtl ? 'كيف تقيس السجادة قبل طلب الغسيل؟' : 'How do you measure a rug before cleaning?' }}</h2>
                    <p>{{ $isRtl ? 'للسجادة المستطيلة، اضرب الطول في العرض بالمتر. سجادة طولها ٣ أمتار وعرضها متران مساحتها ٦ أمتار مربعة. قِس كل سجادة على حدة.' : 'For a rectangular rug, multiply the length by the width in metres. A 3 m by 2 m rug covers 6 m². Measure each rug separately.' }}</p>
                    @if (isset($carpetRate))
                        <p class="font-bold text-slate-900">
                            {{ $isRtl ? "سعر غسيل السجاد {$carpetRate} ر.س للمتر المربع. تكلفة غسيل سجادة بهذا المقاس" : "Carpet cleaning costs {$carpetRate} SAR per square metre. Cleaning a rug of this size costs" }}
                            {{ round($carpetRate * 6, 2) }} {{ $isRtl ? 'ر.س.' : 'SAR.' }}
                        </p>
                        <a class="inline-block text-sky-700 underline" href="{{ route('pricing') }}#carpet-calculator">{{ $isRtl ? 'احسب تكلفة غسيل السجاد حسب المساحة' : 'Estimate carpet cleaning by area' }}</a>
                    @endif
                </section>
            @endif

            @if (($slug ?? null) === 'dry-cleaning' && isset($dryCleanBags) && count($dryCleanBags) > 0)
                @php
                    $formatBagAmount = fn ($value) => rtrim(rtrim(number_format((float) $value, 2, '.', ''), '0'), '.');
                @endphp
                <section id="dry-clean-bag-pricing" class="space-y-4">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">
                        {{ $isRtl ? 'أسعار حقيبة التنظيف الجاف في الرياض' : 'Dry Cleaning Bag Pricing in Riyadh' }}
                    </h2>
                    @foreach ($dryCleanBags as $bag)
                        @php
                            [$bagTitle, $legacyCapacity] = \App\Support\WebsiteBagPrices::titleAndCapacity($bag->translate(app()->getLocale())?->name ?? $bag->name);
                            $bagDescription = \App\Support\WebsiteBagPrices::description($bag->translate(app()->getLocale())?->desc ?? $bag->desc);
                            $bagOptions = \App\Support\WebsiteBagPrices::options($bag, $extraPrices ?? []);
                        @endphp
                        <div class="rounded-2xl bg-gray-50 p-4 space-y-2">
                            <h3 class="font-bold text-slate-900">{{ $bagTitle }}</h3>
                            @if (filled($bagDescription))
                                <p class="text-sm text-gray-600">{{ $bagDescription }}</p>
                            @endif
                            <dl class="divide-y divide-gray-200">
                                @foreach ($bagOptions as $option)
                                    @php
                                        $capacity = $option['pieces_count'] !== null
                                            ? $option['pieces_count'] . ($isRtl ? ' قطعة' : ((int) $option['pieces_count'] === 1 ? ' piece' : ' pieces'))
                                            : ($legacyCapacity ?? ($isRtl ? 'حقيبة واحدة' : '1 bag'));
                                    @endphp
                                    <div class="flex flex-wrap justify-between gap-2 py-2">
                                        <dt class="text-slate-700">{{ $capacity }}</dt>
                                        <dd class="font-bold text-slate-900">
                                            {{ $formatBagAmount($option['price']) }} {{ $isRtl ? 'ريال' : 'SAR' }}
                                            @if ($option['extra_piece_price'] !== null)
                                                <span class="font-normal text-sm text-gray-600">
                                                    ({{ $isRtl ? 'القطعة الإضافية ' . $formatBagAmount($option['extra_piece_price']) . ' ريال' : 'extra piece ' . $formatBagAmount($option['extra_piece_price']) . ' SAR' }})
                                                </span>
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </div>
                    @endforeach
                    <div class="flex flex-wrap gap-4">
                        <a class="inline-block text-sky-700 underline" href="{{ route('pricing') }}">
                            {{ $isRtl ? 'كل الأسعار والحد الأدنى للطلب ورسوم التوصيل' : 'All prices, order minimums and delivery fees' }}
                        </a>
                        @if (\Core\Pages\Models\Page::where('slug', 'economy-bags')->where('is_active', true)->exists())
                            <a class="inline-block text-sky-700 underline" href="{{ route('services.single', ['slug' => 'economy-bags']) }}">
                                {{ $isRtl ? 'جميع الحقائب الاقتصادية' : 'All economy bags' }}
                            </a>
                        @endif
                    </div>
                </section>
            @endif

            @if (!empty($thobePrices))
                <section id="thobe-prices" class="space-y-3">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">
                        {{ $isRtl ? 'كم سعر غسيل الثوب وكيّه في الرياض؟' : 'How much does it cost to wash and iron a thobe in Riyadh?' }}
                    </h2>
                    <dl class="divide-y divide-gray-200">
                        @foreach ($thobePrices as $item => $amount)
                            <div class="flex justify-between gap-4 py-2">
                                <dt>{{ $item }}</dt>
                                <dd class="font-bold">{{ $amount }} {{ $isRtl ? 'ر.س للقطعة' : 'SAR per item' }}</dd>
                            </div>
                        @endforeach
                    </dl>
                    <a class="inline-block text-sky-700 underline" href="{{ route('pricing') }}">
                        {{ $isRtl ? 'كل الأسعار والحد الأدنى للطلب ورسوم التوصيل' : 'All prices, order minimums and delivery fees' }}
                    </a>
                </section>
            @endif

            @if (($slug ?? null) === 'economy-bags')
                <section class="space-y-4">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">{{ $isRtl ? 'الحقائب المتاحة' : 'Available Laundry Bags' }}</h2>
                    <p class="text-gray-600">{{ $isRtl ? 'عند اختيار الغسيل بالشنطة، ابدأ بنوع العناية التي تحتاجها ملابسك. راجع القطع المشمولة في كل حقيبة قبل اختيار السعة، خصوصًا للعبايات والأقمشة الحساسة.' : 'Choose a bag by the care your garments need. Check which items each bag accepts before selecting a size, especially for abayas and delicate fabrics.' }}</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @forelse ($bags as $bag)
                            @include('landing.partials.pricing-bag-card', ['bagOptions' => \App\Support\WebsiteBagPrices::options($bag, $extraPrices)])
                        @empty
                            <p class="text-sm text-gray-600">{{ $isRtl ? 'لا توجد حقائب متاحة حاليًا' : 'No bags are currently available.' }}</p>
                        @endforelse
                    </div>
                </section>
            @endif

            <!-- Suitable Items Checklist -->
            @if(!empty($suitableItems))
            <section class="space-y-4 pt-2">
                <h2 class="text-lg md:text-xl font-bold text-slate-900 {{ $isRtl ? 'border-r-4 pr-3 border-sky-600' : 'border-l-4 pl-3 border-sky-600' }}">
                    {{ $suitableTitle }}
                </h2>
                <ul class="grid grid-cols-1 md:grid-cols-2 gap-3 text-gray-700">
                    @foreach($suitableItems as $item)
                        <li class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-sky-600 text-sm"></i>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
            @endif

            <!-- Custom Content Sections -->
            @if(!empty($sections))
                @foreach($sections as $sec)
                <section class="space-y-4">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900 {{ $isRtl ? 'border-r-4 pr-3 border-sky-600' : 'border-l-4 pl-3 border-sky-600' }}">
                        {{ $sec['title'] }}
                    </h2>
                    <p class="text-gray-600 leading-relaxed">
                        {{ $sec['description'] }}
                    </p>
                </section>
                @endforeach
            @endif

            <!-- FAQ Section -->
            @if ($guide = \App\Support\WebsiteServicePages::careGuide($slug ?? '', app()->getLocale()))
                <section id="care-guide" class="space-y-3 scroll-mt-24">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">{{ $guide['title'] }}</h2>
                    <p>{{ $guide['advice'] }}</p>
                    <p class="rounded-xl bg-slate-50 p-4">
                        <strong class="block">{{ $isRtl ? 'مثال لملاحظة تكتبها في الطلب' : 'Example order note' }}</strong>
                        {{ $guide['example'] }}
                    </p>
                </section>
            @endif

            @if(!empty($faqs))
            <section id="faq" class="space-y-4 pt-4 border-t border-gray-100">
                <h2 class="text-lg md:text-xl font-bold text-slate-900 mb-4">
                    {{ $isRtl ? 'الأسئلة الشائعة حول الخدمة' : 'Frequently Asked Questions' }}
                </h2>
                <div class="space-y-3">
                    @foreach($faqs as $faq)
                    <details class="bg-gray-50 p-4 rounded-2xl border border-gray-200 group">
                        <summary class="font-bold text-slate-800 cursor-pointer list-none flex items-center justify-between">
                            <span>{{ $faq['q'] }}</span>
                            <i class="fa-solid fa-chevron-down text-xs text-gray-400 group-open:rotate-180 transition-transform"></i>
                        </summary>
                        <p class="mt-3 text-sm text-gray-600 leading-relaxed border-t border-gray-100 pt-3">
                            {{ $faq['a'] }}
                        </p>
                    </details>
                    @endforeach
                </div>
            </section>
            @endif

            @if (!empty($pickupLabel))
                <section id="pickup" class="space-y-3">
                    <h2 class="text-lg md:text-xl font-bold text-slate-900">{{ $pickupLabel }}</h2>
                    @if ($slug === 'shoe-care')
                        <p>{{ $isRtl ? 'هل حذاؤك من الشمواه أو الجلد، أم يجمع أكثر من خامة؟ اذكر الخامات وموضع البقعة وأي محاولة تنظيف سابقة في ملاحظات الطلب. إذا كنت تحتاج الحذاء لمناسبة، تحقّق من موعد إعادته قبل التأكيد.' : 'Is your pair suede, leather or a mix of materials? In the order notes, describe the materials, where the stain is and what you have already tried. If you need the shoes for an event, check the return date before confirming.' }}</p>
                    @endif
                    <p>{{ $isRtl ? 'حدّد عنوانك في التطبيق واختر موعدَي الاستلام والتوصيل المتاحين لحيّك. أضف أي تعليمات خاصة بالعناية بالقطع عند الطلب.' : 'Enter your address in the app to choose pickup and delivery times for your district. Include any special care instructions when you order.' }}</p>
                    <a class="inline-block text-sky-700 underline" href="{{ route('coverage') }}">{{ $isRtl ? 'تحقّق من تغطية حيّك' : 'Check district coverage' }}</a>
                </section>
            @endif

            <!-- CTA Actions -->
            <div class="text-center pt-6 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ config('analytics.web_download_url') }}" data-app-cta class="w-full sm:w-auto inline-flex items-center justify-center gap-3 bg-gradient-to-r from-sky-500 to-sky-700 text-white px-8 py-4 rounded-full font-bold text-base shadow-lg hover:shadow-sky-500/30 transition hover:-translate-y-0.5">
                    <i class="fa-solid fa-mobile-screen text-lg"></i>
                    <span>{{ $isRtl ? 'اطلب خدمتك عبر التطبيق الآن' : 'Order via App Now' }}</span>
                </a>
                <a href="{{ route('pricing') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-slate-100 text-slate-700 hover:bg-slate-200 px-8 py-4 rounded-full font-bold text-base transition">
                    <i class="fa-solid fa-tags text-sky-600"></i>
                    <span>{{ $isRtl ? 'قائمة الأسعار' : 'View Pricing' }}</span>
                </a>
            </div>
        </article>

        <div class="grid grid-cols-1 {{ filled($serviceDuration ?? null) ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }} gap-4 mt-8 {{ $isRtl ? 'text-right' : 'text-left' }}">
            <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-truck-fast"></i>
                </div>
                <div>
                    @if ($freeDeliveryMin !== null)
                        <div class="font-bold text-slate-900 text-xs md:text-sm">{{ $isRtl ? 'استلام وتوصيل مجاني' : 'Free Pickup & Delivery' }}</div>
                        <div class="text-[11px] text-gray-500">{{ $isRtl ? "للطلبات {$freeDeliveryMin} ر.س وفوق" : "For orders {$freeDeliveryMin} SAR+" }}</div>
                    @else
                        <div class="font-bold text-slate-900 text-xs md:text-sm">{{ $isRtl ? 'استلام وتوصيل' : 'Pickup & Delivery' }}</div>
                    @endif
                </div>
            </div>
            @if(filled($serviceDuration ?? null))
            <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-stopwatch-20"></i>
                </div>
                <div>
                    <div class="font-bold text-slate-900 text-xs md:text-sm">{{ $isRtl ? 'مدة الإنجاز' : 'Turnaround' }}</div>
                    <div class="text-[11px] text-gray-500">{{ $serviceDuration }}</div>
                </div>
            </div>
            @endif
            <div class="bg-white p-4 rounded-2xl border border-sky-100 shadow-sm flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-violet-100 text-violet-600 flex items-center justify-center flex-shrink-0">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <div class="font-bold text-slate-900 text-xs md:text-sm">{{ $isRtl ? 'غسيل منفصل 100%' : '100% Separate Wash' }}</div>
                    <div class="text-[11px] text-gray-500">{{ $isRtl ? 'في غسالة مستقلة لكل طلب' : 'Dedicated machine per order' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

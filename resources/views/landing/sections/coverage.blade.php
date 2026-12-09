@php
    $isRtl = app()->getLocale() == 'ar';
    $freeDeliveryMin = is_numeric($freeDeliveryMin ?? null) && (float) $freeDeliveryMin >= 0 ? (float) $freeDeliveryMin : null;
    $pickupWindow = \Core\Settings\Services\SettingsService::getDataBaseSetting('website_pickup_window_' . ($isRtl ? 'ar' : 'en'));
    $pickupWindow = is_string($pickupWindow) && trim($pickupWindow) !== '' ? trim($pickupWindow) : ($isRtl ? 'من 10 صباحاً إلى 11:59 ليلاً' : 'From 10:00 AM to 11:59 PM');
    $coveragePage = isset($page) && in_array($page->slug, ['coverage', 'riyadh'], true) ? $page : null;
    $soonCopy = $coveragePage?->sections?->firstWhere('template', 'coverage-soon')?->translate(app()->getLocale());
    $soonTabCopy = $coveragePage?->sections?->firstWhere('template', 'coverage-soon-tab')?->translate(app()->getLocale());
    $notFoundCopy = $coveragePage?->sections?->firstWhere('template', 'coverage-not-found')?->translate(app()->getLocale());
    $bottomCopy = $coveragePage?->sections?->firstWhere('template', 'coverage-bottom-copy')?->translate(app()->getLocale());

    $totalDistrictsCount = $cities->sum(function($c) {
        return $c->districts->count();
    });

    $cityIcons = [
        'الرياض' => 'fa-city',
        'Riyadh' => 'fa-city',
        'المبرز' => 'fa-tree-city',
        'الأحساء' => 'fa-tree-city',
        'Al Mubarraz' => 'fa-tree-city',
        'Al-Mubarraz' => 'fa-tree-city',
        'جدة' => 'fa-water',
        'Jeddah' => 'fa-water',
        'الدمام' => 'fa-building-columns',
        'Dammam' => 'fa-building-columns',
    ];

    function getCityIcon($cityName, $icons) {
        foreach ($icons as $key => $icon) {
            if (str_contains($cityName, $key)) {
                return $icon;
            }
        }
        return 'fa-city';
    }

    function getCityDisplayName($city) {
        $name = $city->name;
        if (str_contains($name, 'المبرز') || str_contains($name, 'Mubarraz')) {
            return app()->getLocale() == 'ar' ? 'المبرز - الأحساء' : 'Al-Mubarraz - Al-Ahsa';
        }
        return $name;
    }
@endphp

<div class="bg-slate-50 font-['Tajawal']">
    <!-- Hero Section -->
    <section class="bg-gradient-to-b from-sky-50 to-white py-10 md:py-14 text-center">
        <div class="max-w-5xl mx-auto px-4">
            @php
                $isCoverageIntroductionPage = in_array($page?->slug ?? null, ['coverage', 'riyadh'], true);
                $cmsHero = $isCoverageIntroductionPage ? ($section ?? null)?->translate(app()->getLocale()) : null;
                $intro = $isCoverageIntroductionPage ? \Core\Pages\Services\WebsitePageIntroduction::saved($page, app()->getLocale()) : null;
                $heroTitle = $intro?->title ?: $cmsHero?->title;
            @endphp
            <nav class="text-xs text-gray-500 mb-3 flex items-center justify-center gap-2 font-medium">
                <a href="{{ url('/') }}" class="hover:text-sky-600">{{ $isRtl ? 'الرئيسية' : 'Home' }}</a> <span class="text-gray-300">/</span>
                <span class="text-gray-800 font-bold">{{ $isRtl ? 'تغطية الأحياء والمدن' : 'Coverage' }}</span>
            </nav>
            @if($heroTitle)
                <h1 class="text-3xl md:text-5xl font-black text-slate-900 leading-tight mb-3">{{ $heroTitle }}</h1>
            @else
            <h1 class="text-3xl md:text-5xl font-black text-slate-900 leading-tight mb-3">
                {{ $isRtl ? 'تغطية الأحياء والمدن' : 'Districts & Cities Coverage' }}
            </h1>
            @endif
            <p class="text-gray-600 text-sm md:text-base max-w-2xl mx-auto leading-relaxed mb-6">
                @if($intro?->description !== null)
                    {!! nl2br(e(str_replace(':count', (string) $totalDistrictsCount, $intro->description))) !!}
                @elseif($cmsHero?->description)
                    @php
                        $heroDescription = str_replace(':count', (string) $totalDistrictsCount, (string) $cmsHero->description);
                        $heroDescription = html_entity_decode($heroDescription, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                        $heroDescription = preg_replace('~</p>\s*<p\b[^>]*>|<br\s*/?>~i', "\n", $heroDescription);
                        $heroDescription = trim(strip_tags($heroDescription));
                    @endphp
                    {!! nl2br(e($heroDescription)) !!}
                @elseif($isRtl)
                    نخدمك في أكثر من <strong>{{ $totalDistrictsCount }} حياً نشطاً بالرياض والمبرز (الأحساء)</strong> مع استلام وتوصيل لباب بيتك، وقريباً في جدة والدمام.
                @else
                    Serving you in over <strong>{{ $totalDistrictsCount }} active districts across Riyadh & Al-Mubarraz (Al-Ahsa)</strong> with door-to-door delivery, and coming soon to Jeddah & Dammam.
                @endif
            </p>

            <!-- City Filters (Scrollable on mobile, centered wrap on desktop) -->
            <div class="flex overflow-x-auto pb-2 mb-6 gap-2 sm:flex-wrap justify-start sm:justify-center -mx-4 px-4 sm:mx-0 sm:px-0" id="cityTabs" style="scrollbar-width: none; -ms-overflow-style: none;">
                <button class="city-tab active px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full font-bold text-xs md:text-sm border shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all" data-city="all">
                    <i class="fa-solid fa-map-location-dot {{ $isRtl ? 'ml-1' : 'mr-1' }}"></i> {{ $isRtl ? 'جميع الأحياء' : 'All Districts' }} (<span id="totalCount">{{ $totalDistrictsCount }}</span>)
                </button>

                @foreach($cities as $c)
                    <button class="city-tab px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full font-bold text-xs md:text-sm border shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all" data-city="{{ $c->id }}">
                        <i class="fa-solid {{ getCityIcon($c->name, $cityIcons) }} {{ $isRtl ? 'ml-1' : 'mr-1' }}"></i> {{ getCityDisplayName($c) }} ({{ $c->districts->count() }})
                    </button>
                @endforeach

                <button class="city-tab px-3.5 sm:px-5 py-2 sm:py-2.5 rounded-full font-bold text-xs md:text-sm border shadow-sm flex items-center gap-1.5 whitespace-nowrap shrink-0 transition-all" data-city="soon" data-city-name="{{ $isRtl ? 'جدة والدمام' : 'Jeddah & Dammam' }}">
                    <i class="fa-solid fa-sparkles {{ $isRtl ? 'ml-1' : 'mr-1' }}"></i> {{ $soonTabCopy?->title ?: ($isRtl ? 'قريباً (جدة والدمام)' : 'Coming Soon (Jeddah & Dammam)') }}
                </button>
            </div>

            <!-- Instant Search -->
            <div class="relative max-w-xl mx-auto">
                <i class="fa-solid fa-magnifying-glass absolute {{ $isRtl ? 'right-4' : 'left-4' }} top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input type="text" id="districtSearch" placeholder="{{ $isRtl ? 'ابحث عن اسم حيّك مباشرة... (مثال: الياسمين، الملقا، المبرز، العارض)' : 'Search your district directly... (e.g. Al-Yasmin, Al-Malqa, Al-Mubarraz)' }}" class="w-full {{ $isRtl ? 'pr-12 pl-4' : 'pl-12 pr-4' }} py-3 sm:py-3.5 rounded-2xl border-2 border-gray-200 bg-white text-xs sm:text-sm outline-none font-medium focus:border-sky-600 transition shadow-sm">
            </div>
        </div>
    </section>

    <!-- Highlights Bar -->
    <section class="max-w-6xl mx-auto px-4 mb-8">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 {{ $isRtl ? 'text-right' : 'text-left' }}">
            @if($coveragePage?->coverage_highlights_managed)
                @foreach($coveragePage->sections->where('template', 'coverage-highlight-item') as $highlight)
                    @php
                        $highlightCopy = $highlight->translate(app()->getLocale());
                        $replacements = [':free_delivery' => (string) $freeDeliveryMin, ':clothes_duration' => \App\Support\WebsiteTiming::clothes($isRtl ? 'ar' : 'en'), ':pickup_window' => $pickupWindow];
                    @endphp
                    @continue($freeDeliveryMin === null && str_contains(($highlightCopy?->title ?? '') . ($highlightCopy?->description ?? ''), ':free_delivery'))
                    <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-sky-100 shadow-sm flex items-center gap-3 sm:gap-4">
                        <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center text-lg sm:text-xl shrink-0"><i class="{{ $highlight->icon_class ?: 'fa-solid fa-check' }}" aria-hidden="true"></i></div>
                        <div>
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ strtr($highlightCopy?->title ?? '', $replacements) }}</div>
                            <div class="text-[11px] sm:text-xs text-gray-500">{{ strtr(strip_tags($highlightCopy?->description ?? ''), $replacements) }}</div>
                        </div>
                    </div>
                @endforeach
            @else
            @if($freeDeliveryMin !== null)
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-sky-100 shadow-sm flex items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-sky-100 text-sky-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                    <i class="fa-solid fa-truck-ramp-box"></i>
                </div>
                <div>
                    <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $isRtl ? 'استلام وتوصيل مجاني' : 'Free Pickup & Delivery' }}</div>
                    <div class="text-[11px] sm:text-xs text-gray-500">{{ $isRtl ? "للطلبات بـ {$freeDeliveryMin} ر.س وفوق وعروض مستمرة" : "For orders {$freeDeliveryMin} SAR+ and ongoing deals" }}</div>
                </div>
            </div>
            @endif
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-sky-100 shadow-sm flex items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $isRtl ? 'الملابس ' : 'Clothes in ' }}{{ \App\Support\WebsiteTiming::clothes($isRtl ? 'ar' : 'en') }}</div>
                    <div class="text-[11px] sm:text-xs text-gray-500">{{ $isRtl ? 'استلام سريع وتسليم بالوقت المحدد' : 'Fast pickup & on-time delivery' }}</div>
                </div>
            </div>
            <div class="bg-white p-3.5 sm:p-5 rounded-2xl sm:rounded-3xl border border-sky-100 shadow-sm flex items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                    <i class="fa-solid fa-clock"></i>
                </div>
                <div>
                    <div class="font-bold text-slate-900 text-xs sm:text-sm">{{ $isRtl ? 'فترات الاستلام والتوصيل' : 'Pickup & Delivery Periods' }}</div>
                    <div class="text-[11px] sm:text-xs text-gray-500">{{ $pickupWindow }}</div>
                </div>
            </div>
            @endif
        </div>
    </section>

    <!-- Districts Grid & Content -->
    <section class="max-w-6xl mx-auto px-4 pb-12">
        
        <!-- Expansion Banner (Coming Soon) -->
        <div id="soonBanner" class="bg-gradient-to-r from-amber-500 to-orange-500 text-white rounded-3xl p-6 mb-8 shadow-sm hidden">
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center gap-4">
                    <div class="w-14 h-14 rounded-2xl bg-white/20 flex items-center justify-center text-2xl flex-shrink-0">
                        <i class="fa-solid fa-plane-departure"></i>
                    </div>
                    <div class="{{ $isRtl ? 'text-right' : 'text-left' }}">
                        <h3 class="font-black text-lg md:text-xl" id="soonBannerTitle">
                            {{ $soonCopy?->title ?: ($isRtl ? 'قريباً في جدة والدمام!' : 'Coming soon to Jeddah & Dammam!') }}
                        </h3>
                        <p class="text-xs md:text-sm text-amber-100">
                            {{ filled($soonCopy?->description) ? strip_tags($soonCopy->description) : ($isRtl ? 'نعمل على توسيع أسطول كلين ستيشن لنصلكم في المنطقة الغربية والمنطقة الشرقية قريباً جداً.' : 'We are expanding Clean Station fleet to reach you in the Western and Eastern regions very soon.') }}
                        </p>
                    </div>
                </div>
                <a href="https://cleanstation.app.link/?channel=coverage" data-app-cta data-placement="coverage_soon" class="bg-white text-orange-600 px-6 py-2.5 rounded-full font-bold text-xs shadow hover:bg-amber-50 transition whitespace-nowrap">
                    {{ $soonCopy?->small_title ?: ($isRtl ? 'حمّل التطبيق وكن أول المستفيدين' : 'Download App & Be the First') }}
                </a>
            </div>
        </div>

        <!-- List of Districts -->
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-3" id="districtsGrid">
            @foreach($cities as $city)
                @foreach($city->districts as $district)
                    @php
                        $distName = trim($district->name ?? '');
                    @endphp
                    @if(!empty($distName))
                        <div class="district-card bg-white p-3.5 rounded-2xl border border-gray-200 shadow-sm {{ $isRtl ? 'text-right' : 'text-left' }}" data-city="{{ $city->id }}" data-name="{{ $distName }}">
                            <div class="flex items-center justify-between gap-1.5 mb-1">
                                <span class="font-bold text-slate-900 text-xs truncate" title="{{ $distName }}">{{ $distName }}</span>
                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>
                            </div>
                            <span class="text-[10px] text-gray-500 truncate block">{{ $city->name }} • {{ $isRtl ? 'نشط' : 'Active' }}</span>
                        </div>
                    @endif
                @endforeach
            @endforeach
        </div>

        @if (!empty($districtLinks))
            <nav class="mt-8 rounded-2xl border border-gray-200 bg-white p-5" aria-label="{{ $isRtl ? 'أدلة الأحياء' : 'District Guides' }}">
                <h3 class="mb-3 font-bold text-slate-900">{{ $isRtl ? 'أدلة الاستلام والتوصيل في الرياض' : 'Riyadh Pickup and Delivery Guides' }}</h3>
                <ul class="flex flex-wrap gap-4">
                    @foreach ($districtLinks as $slug => $labels)
                        <li><a class="text-sky-700 underline" href="{{ route('coverage.district', ['slug' => $slug]) }}">{{ $labels[$isRtl ? 0 : 1] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <!-- Didn't find your district CTA -->
        <div class="mt-8 bg-sky-50 border border-sky-200 rounded-3xl p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-4 {{ $isRtl ? 'text-right' : 'text-left' }}">
                <div class="w-12 h-12 bg-sky-100 text-sky-600 rounded-2xl flex items-center justify-center flex-shrink-0 text-xl">
                    <i class="fa-solid fa-map-pin"></i>
                </div>
                <div>
                    <h4 class="font-bold text-slate-900 text-base mb-0.5">
                        {{ $notFoundCopy?->title ?: ($isRtl ? 'مالقيت حيّك مسجل بالقائمة؟' : "Didn't find your district listed?") }}
                    </h4>
                    <p class="text-xs text-gray-600">
                        {{ filled($notFoundCopy?->description) ? strip_tags($notFoundCopy->description) : ($isRtl ? 'اختر "غير موجود بالقائمة" في التطبيق وبنتواصل معك ونوصل لك لباب بيتك!' : 'Select "Not in the list" in the app and we will contact you and deliver to your door!') }}
                    </p>
                </div>
            </div>
            <a href="https://cleanstation.app.link/?channel=coverage" data-app-cta data-placement="coverage_not_found" class="bg-sky-600 text-white px-6 py-2.5 rounded-full font-bold text-xs shadow hover:bg-sky-700 transition whitespace-nowrap">
                {{ $notFoundCopy?->small_title ?: ($isRtl ? 'اطلب بالتطبيق الحين' : 'Order via App Now') }}
            </a>
        </div>

        <!-- Bottom CTA -->
        <div class="text-center py-10">
            <p class="text-gray-500 text-sm mb-4 font-medium">
                {{ $bottomCopy?->title ?: ($isRtl ? 'كل أحياء الرياض والمبرز مغطاة بالكامل' : 'All districts in Riyadh and Al-Mubarraz are fully covered') }}
            </p>
            <a href="https://cleanstation.app.link/?channel=coverage" data-app-cta data-placement="coverage_bottom_cta" class="inline-block bg-sky-600 text-white px-10 py-3.5 rounded-full font-bold text-base shadow-lg hover:bg-sky-700 transition hover:-translate-y-0.5">
                <i class="fa-solid fa-mobile-screen {{ $isRtl ? 'ml-2' : 'mr-2' }}"></i> {{ $bottomCopy?->small_title ?: ($isRtl ? 'اطلب الآن عبر التطبيق' : 'Order Now via App') }}
            </a>
        </div>
    </section>
</div>

@push('scripts')
<style>
    .district-card { transition: all 0.2s ease; }
    .district-card:hover { transform: translateY(-2px); border-color: #0284c7; box-shadow: 0 8px 20px -6px rgba(2,132,199,0.15); }
    .district-card:empty,
    .district-card:not(:has(*)) {
        display: none !important;
    }
    .city-tab { transition: all 0.2s ease; background-color: #ffffff; color: #475569; border: 1px solid #e2e8f0; cursor: pointer; }
    .city-tab.active { background-color: #0284c7 !important; color: #ffffff !important; box-shadow: 0 4px 12px rgba(2,132,199,0.25); border-color: #0284c7 !important; }
    .city-tab:not(.active):hover { background-color: #f8fafc; color: #0284c7; }
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Safety cleanup: remove any empty/blank card artifacts if present
    document.querySelectorAll('.district-card').forEach(function(card) {
        if (!card.textContent.trim()) {
            card.remove();
        }
    });

    const tabs = document.querySelectorAll('.city-tab');
    const soonBanner = document.getElementById('soonBanner');
    const grid = document.getElementById('districtsGrid');
    const searchInput = document.getElementById('districtSearch');
    const allTab = document.querySelector('.city-tab[data-city="all"]');

    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            tabs.forEach(function(t) { t.classList.remove('active'); });
            tab.classList.add('active');
            
            var c = tab.dataset.city;
            if (c === 'soon') {
                soonBanner.classList.remove('hidden');
                grid.classList.add('hidden');
            } else {
                soonBanner.classList.add('hidden');
                grid.classList.remove('hidden');
                
                var cards = document.querySelectorAll('.district-card');
                cards.forEach(function(card) {
                    card.style.display = (c === 'all' || card.dataset.city === c) ? '' : 'none';
                });
            }

            if (searchInput) {
                searchInput.value = '';
            }
        });
    });

    // District Live Search
    if (searchInput) {
        var coverageSearchDebounce = null;
        searchInput.addEventListener('input', function(e) {
            var q = e.target.value.trim().toLowerCase();
            var cards = document.querySelectorAll('.district-card');
            
            // Activate "All Districts" tab whenever user searches
            if (allTab) {
                tabs.forEach(function(t) { t.classList.remove('active'); });
                allTab.classList.add('active');
            }

            soonBanner.classList.add('hidden');
            grid.classList.remove('hidden');

            var visibleCount = 0;
            cards.forEach(function(card) {
                var name = (card.dataset.name || '').toLowerCase();
                var text = card.textContent.toLowerCase();
                var visible = (q === '' || name.includes(q) || text.includes(q));
                card.style.display = visible ? '' : 'none';
                if (visible) visibleCount++;
            });

            // Tracking: coverage_search (debounced) + coverage_result
            clearTimeout(coverageSearchDebounce);
            if (q.length >= 2) {
                coverageSearchDebounce = setTimeout(function() {
                    window.cleanTrack && window.cleanTrack.coverageSearch(q);
                    var status = visibleCount > 0 ? 'active' : 'not_available';
                    window.cleanTrack && window.cleanTrack.coverageResult(status, q);
                }, 400);
            }
        });
    }
});

</script>
@endpush

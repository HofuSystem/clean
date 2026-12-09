@php
 $appFeatures = \Core\Pages\Models\Feature::with('translations')->where('section', 'b2c')->get();
 $defaultFeatureImage = ($section->image_url ?? null) ?: ($appFeatures->first()?->image_url ?? '');
 $intro = Route::is('app.features') ? \Core\Pages\Services\WebsitePageIntroduction::saved($page ?? null, app()->getLocale()) : null;
@endphp
<section id="app-features" class="bg-gray-900 text-white py-24 relative overflow-hidden">
    <div class="absolute inset-0 bg-brand-900/20"></div>
    <div class="max-w-7xl mx-auto px-4 relative z-10">
        <div class="grid lg:grid-cols-2 gap-16 items-center">
            <div class="order-2 lg:order-1 flex justify-center" data-aos="fade-right">
                <div class="app-feature-frame relative w-[300px] bg-gray-800 rounded-[3rem] border-[8px] border-gray-700 shadow-2xl overflow-hidden transform hover:rotate-1 transition duration-500">
                    <x-website-image id="app-feature-screen" :src="$defaultFeatureImage" sizes="284px" width="300" height="600" loading="lazy" decoding="async" alt="{{ $appFeatures->first()?->title ?? trans('app feature') }}" class="w-full h-full object-cover transition-opacity duration-300" />
                </div>
            </div>
            <div class="order-1 lg:order-2 text-center lg:text-start" data-aos="fade-left">
                @if(Route::is('app.features'))
                    <h1 class="text-3xl md:text-5xl font-black mb-6">{{ $intro?->title ?: (app()->isLocale('ar') ? 'مميزات تطبيق كلين ستيشن' : 'Clean Station App Features') }}</h1>
                @else
                    <h2 class="text-3xl md:text-5xl font-black mb-6">{{ $section->title ?? 'Clean Station App' }}</h2>
                @endif
                <div class="space-y-6 mt-8" id="app-features-list">
                    @foreach($appFeatures as $index => $feature)
                    @php $featureImage = $feature->image_url ?? $section->image_url ?? ''; @endphp
                    <div class="app-feature-item flex items-center gap-4 bg-white/5 p-4 rounded-xl border border-white/10 hover:border-brand-500 transition-colors cursor-pointer {{ $index === 0 ? '!border-brand-500 bg-white/10' : '' }}"
                         role="button"
                         tabindex="0"
                         data-image="{{ $featureImage }}"
                         data-srcset="{{ \App\Support\WebsiteImages::attributes($featureImage)['srcset'] ?? '' }}"
                         data-title="{{ $feature->title }}"
                         onclick="window.appFeatureSelect(this)"
                         onkeydown="if(event.key==='Enter'||event.key===' ') { event.preventDefault(); window.appFeatureSelect(this); }">
                        <i class="{{ $feature->icon }} text-2xl text-brand-400"></i>
                        <div class="text-start">
                            <h3 class="font-bold">{{ $feature->title }}</h3>
                            <p class="text-xs text-gray-400">{{ $feature->description }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
                <div class="mt-6 store-badge-row flex flex-row xs:flex-row gap-3 justify-center lg:justify-start w-full">
                    <a href="https://cleanstation.app.link/?channel=app_features" target="_blank" rel="noopener" onclick="typeof gtag === 'function' && gtag('event', 'click_download', { app_store: 'apple', campaign_source: 'website_app_features' });" class="store-badge-link hover:scale-105 transition-transform" aria-label="App Store"><img width="144" height="48" src="{{ asset(app()->getLocale() === 'ar' ? 'assets/store-badges/app-store-ar.svg' : 'assets/store-badges/app-store.svg') }}" loading="lazy" decoding="async" alt="{{ app()->getLocale() === 'ar' ? 'حمله من App Store' : 'Download Clean Station on the App Store' }}" class="store-badge store-badge-apple"></a>
                    <a href="https://cleanstation.app.link/?channel=app_features" target="_blank" rel="noopener" onclick="typeof gtag === 'function' && gtag('event', 'click_download', { app_store: 'google', campaign_source: 'website_app_features' });" class="store-badge-link hover:scale-105 transition-transform" aria-label="Google Play"><img width="161" height="48" src="{{ asset(app()->getLocale() === 'ar' ? 'assets/store-badges/google-play-ar.png' : 'assets/store-badges/google-play.svg') }}" loading="lazy" decoding="async" alt="{{ app()->getLocale() === 'ar' ? 'احصل عليه من Google Play' : 'Download Clean Station on Google Play' }}" class="store-badge store-badge-google"></a>
                </div>
            </div>
        </div>
    </div>
    <script>
        window.appFeatureSelect = function(el) {
            var img = el.getAttribute('data-image');
            if (!img) return;
            var screenEl = document.getElementById('app-feature-screen');
            if (screenEl) {
                screenEl.style.opacity = '0';
                setTimeout(function() {
                    screenEl.src = img;
                    var srcset = el.getAttribute('data-srcset');
                    if (srcset) screenEl.setAttribute('srcset', srcset);
                    else screenEl.removeAttribute('srcset');
                    screenEl.alt = el.getAttribute('data-title') || '';
                    screenEl.style.opacity = '1';
                }, 150);
            }
            document.querySelectorAll('#app-features-list .app-feature-item').forEach(function(item) {
                item.classList.remove('!border-brand-500', 'bg-white/10');
            });
            el.classList.add('!border-brand-500', 'bg-white/10');
        };
    </script>
</section>

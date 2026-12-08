@php
    $locale = app()->getLocale();
    $serviceLinks = $additionalServices ?? [];
@endphp
@if ($serviceLinks)
<section class="max-w-6xl mx-auto px-4 py-8" aria-labelledby="additional-service-links">
    <h2 id="additional-service-links" class="text-xl font-bold text-slate-900 mb-4">
        {{ $locale === 'ar' ? 'المزيد من خدمات العناية' : 'More Laundry and Fabric Care Services' }}
    </h2>
    <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($serviceLinks as $serviceSlug => $serviceLink)
            <li>
                <a class="flex items-center gap-3 h-full rounded-xl border border-gray-200 bg-white p-4 font-bold text-sky-700 hover:border-sky-500 focus-visible:outline focus-visible:outline-2"
                    href="{{ route('services.single', ['slug' => $serviceSlug]) }}">
                    <i class="{{ $serviceLink['icon'] }}" aria-hidden="true"></i>
                    {{ $serviceLink[$locale]['name'] }}
                </a>
            </li>
        @endforeach
    </ul>
</section>
@endif

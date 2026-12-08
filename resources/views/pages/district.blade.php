@extends('layouts.landing')
@section('title', $title)

@section('content')
    @php($rtl = app()->getLocale() === 'ar')
    <article class="max-w-4xl mx-auto px-4 py-12">
        <nav aria-label="{{ $rtl ? 'مسار الصفحة' : 'Breadcrumb' }}" class="mb-6 text-sm text-sky-700">
            <a href="{{ route('coverage') }}">{{ $rtl ? 'تغطية الأحياء والمدن' : 'Cities and Districts Coverage' }}</a>
        </nav>
        <div class="bg-white border border-gray-200 rounded-3xl p-6 md:p-10 space-y-5">
            <h1 class="text-3xl font-black text-slate-900">{{ $title }}</h1>
            <p class="text-slate-700 leading-relaxed">{{ $description }}</p>
            @if ($districtLinks)
                <h2 class="text-xl font-bold">{{ $rtl ? 'الأحياء المتاحة' : 'Available Districts' }}</h2>
                <ul class="flex flex-wrap gap-4">
                    @foreach ($districtLinks as $slug => $labels)
                        <li><a class="text-sky-700 underline" href="{{ route('coverage.district', ['slug' => $slug]) }}">{{ $labels[$rtl ? 0 : 1] }}</a></li>
                    @endforeach
                </ul>
            @endif
            <div class="flex flex-wrap items-center gap-4">
                <a href="https://cleanstation.app.link/?channel=coverage" data-app-cta class="bg-sky-700 rounded-full px-6 py-3 text-white font-bold">{{ $rtl ? 'اطلب عبر التطبيق' : 'Order in the App' }}</a>
                <a href="{{ route('services') }}" class="text-sky-700 underline">{{ $rtl ? 'استعرض الخدمات' : 'Browse Services' }}</a>
                <a href="{{ route('pricing') }}" class="text-sky-700 underline">{{ $rtl ? 'قائمة الأسعار' : 'Price List' }}</a>
            </div>
        </div>
    </article>
@endsection

@extends('layouts.landing')

@section('title', $blog->title . ' | Clean Station')

@section('content')
    <div class="pt-24">
        <div class="text-center mb-10">
            <h1 class="text-4xl font-black text-gray-900">{{ $blog->title }}</h1>
            <div class="h-1.5 w-24 bg-brand-500 mx-auto rounded-full mt-4"></div>
        </div>
        <section id="why-us" class="page-section bg-white py-16 md:py-24">
            <div class="max-w-7xl mx-auto px-4">
                
                {!! $blog->formatted_content !!}
                @if ($blog->slug === 'luxury-persian-carpet-cleaning-company')
                    @php($ar = app()->getLocale() === 'ar')
                    <section class="mt-8 space-y-3 border-t border-gray-200 pt-6 text-slate-700">
                        <h2 class="text-xl font-bold">{{ $ar ? 'كيف تقدّر تكلفة غسيل سجادتك في الرياض؟' : 'How much will it cost to clean your rug in Riyadh?' }}</h2>
                        <p>{{ $ar ? 'لسجادة مستطيلة، اضرب الطول في العرض بالمتر. سجادة بطول ٣ أمتار وعرض مترين مساحتها ٦ أمتار مربعة. إذا كانت السجادة حريرية أو يدوية الصنع، تحقّق من طريقة العناية والسعر المناسبين لها قبل الطلب.' : 'For a rectangular rug, multiply the length by the width in metres. A 3 m by 2 m rug covers 6 square metres. For silk or handwoven rugs, confirm the care method and price before ordering.' }}</p>
                        <div class="flex flex-wrap gap-4">
                            <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'carpet-upholstery-cleaning']) }}#rug-measurement">{{ $ar ? 'تفاصيل غسيل السجاد وحساب المساحة' : 'Carpet cleaning and measurement guide' }}</a>
                            <a class="text-sky-700 underline" href="{{ route('coverage') }}">{{ $ar ? 'تحقّق من تغطية حيّك' : 'Check pickup coverage in your district' }}</a>
                        </div>
                    </section>
                @endif
                @if (in_array($blog->slug, ['5-reasons-to-choose-dry-cleaning', 'dry-clean-vs-regular-wash'], true))
                    @php($ar = app()->getLocale() === 'ar')
                    <section class="mt-8 space-y-3 border-t border-gray-200 pt-6 text-slate-700">
                        <h2 class="text-xl font-bold">{{ $ar ? 'اطلب خدمة التنظيف الجاف في الرياض' : 'Book dry cleaning in Riyadh' }}</h2>
                        <p>{{ $ar ? 'تعرّف على تفاصيل الخدمة وأسعار حقيبة التنظيف الجاف مع الاستلام والتوصيل من بابك.' : 'Explore service details and dry cleaning bag pricing with doorstep pickup and delivery.' }}</p>
                        <div class="flex flex-wrap gap-4">
                            <a class="text-sky-700 underline" href="{{ route('services.single', ['slug' => 'dry-cleaning']) }}">{{ $ar ? 'تنظيف جاف بالرياض' : 'Dry cleaning in Riyadh' }}</a>
                            <a class="text-sky-700 underline" href="{{ route('pricing') }}">{{ $ar ? 'قائمة الأسعار' : 'View pricing' }}</a>
                        </div>
                    </section>
                @endif
                
            </div>
        </section>        
    </div>
@endsection
    

@extends('layouts.landing')
@section('title', $title ?? (app()->getLocale() == 'ar' ? 'قائمة الأسعار | كلين ستيشن' : 'Pricing List | Clean Station'))

@section('schema')
@php
    $pricingSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebPage',
        'name' => $title ?? (app()->getLocale() === 'ar' ? 'قائمة الأسعار | كلين ستيشن' : 'Pricing List | Clean Station'),
        'description' => $description ?? '',
    ];
@endphp
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($pricingSchema) !!}</script>
@endsection

@section('content')
    <div class="">
        @if(isset($page) && isset($page->sections) && $page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE)->isNotEmpty())
            @foreach($page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE) as $section)
                @if(!in_array($section->template, ['pricing-policy-copy', 'pricing-slots-copy', 'pricing-slot-item', 'pricing-highlight-item', 'pricing-carpet-copy', 'pricing-extra-bag-copy'], true))
                    @include('landing.sections.' . $section->template)
                @endif
            @endforeach
        @else
            @include('landing.sections.pricing')
        @endif
    </div>
@endsection

@extends('layouts.landing')
@section('title', $title)
@if ($slug === 'economy-bags')
    @push('preloads')
        @include('landing.partials.bag-option-assets')
    @endpush
@endif
@section('schema')
@php
    $locale = app()->getLocale();
    $serviceUrl = url($locale.'/services/'.$slug);
    $serviceSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        '@id' => $serviceUrl.'#service',
        'url' => $serviceUrl,
        'mainEntityOfPage' => ['@id' => $serviceUrl.'#webpage'],
        'name' => $serviceConfig['headline'] ?? $title,
        'provider' => ['@type' => 'Organization', '@id' => 'https://cleanstation.app/#organization', 'name' => $locale === 'ar' ? 'كلين ستيشن' : 'Clean Station'],
        'areaServed' => ['@type' => 'City', 'name' => 'Riyadh'],
        'description' => $serviceConfig['description'] ?? $description,
    ];
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'item' => url($locale)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $locale === 'ar' ? 'الخدمات' : 'Services', 'item' => url($locale.'/services')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $serviceConfig['name'] ?? $title],
        ],
    ];
@endphp
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($serviceSchema) !!}</script>
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($breadcrumbSchema) !!}</script>
@include('landing.partials.faq-schema', ['questions' => $serviceConfig['faqs'] ?? [], 'language' => $locale, 'pageUrl' => $serviceUrl])
@endsection

@section('content')
    <div class="">
        @if(empty($serviceConfig) && isset($page) && isset($page->sections) && $page->sections->isNotEmpty())
            @foreach($page->sections as $section)
                @include('landing.sections.' . $section->template)
            @endforeach
        @else
            @include('landing.sections.single-service')
        @endif
    </div>
@endsection

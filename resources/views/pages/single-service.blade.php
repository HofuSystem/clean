@extends('layouts.landing')
@section('title', $title)
@section('schema')
@php
    $locale = app()->getLocale();
    $serviceSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'Service',
        'name' => $title,
        'provider' => ['@type' => 'Organization', 'name' => 'Clean Station'],
        'areaServed' => ['@type' => 'City', 'name' => 'Riyadh'],
        'description' => $description,
    ];
    $breadcrumbSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => $locale === 'ar' ? 'الرئيسية' : 'Home', 'item' => url($locale)],
            ['@type' => 'ListItem', 'position' => 2, 'name' => $locale === 'ar' ? 'الخدمات' : 'Services', 'item' => url($locale.'/services')],
            ['@type' => 'ListItem', 'position' => 3, 'name' => $title],
        ],
    ];
@endphp
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($serviceSchema) !!}</script>
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($breadcrumbSchema) !!}</script>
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

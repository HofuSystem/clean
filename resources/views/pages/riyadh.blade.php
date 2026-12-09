@extends('layouts.landing')
@section('title', $title ?? (app()->getLocale() == 'ar' ? 'تغطية الأحياء والمدن | كلين ستيشن' : 'Coverage & Active Districts | Clean Station'))

@section('schema')
@php
    $coverageSchema = ['@context' => 'https://schema.org', '@type' => 'WebPage', 'name' => $title, 'description' => $description];
    $rtl = app()->getLocale() === 'ar';
    $coverageBreadcrumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => $rtl ? 'الرئيسية' : 'Home', 'item' => route('home')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $rtl ? 'تغطية الأحياء والمدن' : 'Coverage'],
    ]];
@endphp
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($coverageSchema) !!}</script>
<script type="application/ld+json">{!! \Illuminate\Support\Js::encode($coverageBreadcrumbs) !!}</script>
@endsection

@section('content')
    <div class="">
        @if(isset($page) && isset($page->sections) && $page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE)->isNotEmpty())
            @foreach($page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE) as $section)
                @if(!in_array($section->template, ['coverage-soon', 'coverage-soon-tab', 'coverage-not-found', 'coverage-bottom-copy', 'coverage-highlight-item'], true))
                    @include('landing.sections.' . $section->template)
                @endif
            @endforeach
        @else
            @include('landing.sections.coverage')
        @endif
    </div>
@endsection

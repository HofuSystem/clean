@extends('layouts.landing')
@section('title', $title ?: (app()->getLocale() === 'ar' ? 'الأسئلة الشائعة | كلين ستيشن' : 'FAQs | Clean Station'))
@section('content')
    <div class="">
        @if (!$page->sections->contains('template', 'faq') && $page->sections->contains('template', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE))
            @include('landing.sections.faq')
        @endif
        @foreach($page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE) as $section)
            @include('landing.sections.' . $section->template)
        @endforeach
    </div>
@endsection

@section('schema')
@include('landing.partials.faq-schema', [
    'questions' => $pageQuestions,
    'language' => app()->getLocale(),
    'pageUrl' => url(app()->getLocale().'/faq'),
    'faqAnchor' => 'faq-section',
])
@endsection

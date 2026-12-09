@extends('layouts.landing')
@section('title', 'تطبيق كلين ستيشن | Clean Station App')
@section('content')
    <div class="">
        @if (!$page->sections->contains('template', 'app-features') && $page->sections->contains('template', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE))
            @include('landing.sections.app-features')
        @endif
        @foreach($page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE) as $section)
            @include('landing.sections.' . $section->template)
        @endforeach
    </div>
@endsection

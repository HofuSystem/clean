@extends('layouts.landing')

@section('title', 'تواصل معنا | Clean Station')

@section('content')
    <div class="">
        @if (!$page->sections->contains('template', 'contact') && $page->sections->contains('template', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE))
            @include('landing.sections.contact')
        @endif
        @foreach($page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE) as $section)
            @include('landing.sections.' . $section->template)
        @endforeach
    </div>
@endsection

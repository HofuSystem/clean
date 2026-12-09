@extends('layouts.landing')
@section('title', $title)
@section('content')
    <div class=""> 
        @if (!$page->sections->contains('template', 'services'))
            @include('landing.sections.services')
        @endif
        @foreach($page->sections->where('template', '!=', \Core\Pages\Services\WebsitePageIntroduction::TEMPLATE) as $section)
            @if ($section->template !== 'service-card')
                @include('landing.sections.' . $section->template)
            @endif
        @endforeach
        @include('landing.partials.additional-service-links')
    </div>
@endsection

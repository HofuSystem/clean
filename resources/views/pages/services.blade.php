@extends('layouts.landing')
@section('title', 'خدماتنا | Clean Station')
@section('content')
    <div class=""> 
        @foreach($page->sections as $section)
            @if ($section->template !== 'service-card')
                @include('landing.sections.' . $section->template)
            @endif
        @endforeach
    </div>
@endsection

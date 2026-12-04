@extends('layouts.landing')

@section('title', 'قطاع الأعمال | Clean Station')

@section('content')
    <div class="">
        
        @foreach($page->sections as $section)
            @if(!in_array($section->template, ['b2b-lms-copy', 'b2b-host-copy', 'b2b-host-demo-copy', 'b2b-demo-copy', 'b2b-contract-item', 'b2b-lms-feature-item', 'b2b-demo-metric', 'b2b-demo-batch', 'b2b-host-feature-item'], true))
                @include('landing.sections.' . $section->template)
            @endif
        @endforeach
    </div>
@endsection

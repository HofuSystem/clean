@if (!empty($inlineBagStyles) && is_readable(public_path('assets/css/bag-options.css')))
<style>{!! file_get_contents(public_path('assets/css/bag-options.css')) !!}</style>
@else
<link rel="stylesheet" href="{{ asset('assets/css/bag-options.css') }}">
@endif
<script defer src="{{ asset('assets/js/bag-options.js') }}"></script>

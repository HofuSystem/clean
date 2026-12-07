@if (filled(config('analytics.branch.web_key')))
    <script defer src="{{ asset('assets/js/branch-web.js') }}?v=20261207-1" data-branch-key="{{ config('analytics.branch.web_key') }}"></script>
@endif

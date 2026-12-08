@if (filled(config('analytics.branch.web_key')))
    <script defer src="{{ asset('assets/js/branch-web.js') }}?v=20261208-1" data-branch-key="{{ config('analytics.branch.web_key') }}"
        @if(session()->has('b2b_lead_event_id')) data-b2b-lead-event-id="{{ session()->pull('b2b_lead_event_id') }}" @endif></script>
@endif

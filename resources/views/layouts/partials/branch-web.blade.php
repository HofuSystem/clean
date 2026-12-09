@php
    $leadEventId = session()->pull('b2b_lead_event_id');
    $leadBranchQueued = session()->pull('b2b_lead_branch_queued', false);
@endphp
@if (filled(config('analytics.branch.web_key')) || filled($leadEventId))
    <script defer src="{{ asset('assets/js/branch-web.js') }}?v=20261209-1" data-branch-key="{{ config('analytics.branch.web_key') }}"
        @if(filled($leadEventId)) data-b2b-lead-event-id="{{ $leadEventId }}" @endif
        @if($leadBranchQueued) data-b2b-lead-branch-queued="1" @endif></script>
@endif

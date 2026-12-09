<?php

namespace Tests\Feature\Audit;

use Tests\Support\IsolatedAuditTestCase;

class BranchWebBootstrapTest extends IsolatedAuditTestCase
{
    public function test_web_sdk_is_disabled_until_a_web_key_is_configured(): void
    {
        config(['analytics.branch.web_key' => null]);
        $this->assertStringNotContainsString('branch-web.js', view('layouts.partials.branch-web')->render());

        config(['analytics.branch.web_key' => 'key_test_1234']);
        $html = view('layouts.partials.branch-web')->render();
        $this->assertStringContainsString('branch-web.js', $html);
        $this->assertStringContainsString('data-branch-key="key_test_1234"', $html);
    }

    public function test_the_lead_marker_is_consumed_on_render(): void
    {
        config(['analytics.branch.web_key' => 'key_test_1234']);
        session()->flash('b2b_lead_event_id', 'e9fc35df-02a8-48fc-8e94-47573f4f9d66');
        session()->flash('b2b_lead_branch_queued', true);
        $html = view('layouts.partials.branch-web')->render();
        $this->assertStringContainsString('data-b2b-lead-event-id="e9fc35df-02a8-48fc-8e94-47573f4f9d66"', $html);
        $this->assertStringContainsString('data-b2b-lead-branch-queued="1"', $html);
        $nextRender = view('layouts.partials.branch-web')->render();
        $this->assertStringNotContainsString('data-b2b-lead-event-id', $nextRender);
        $this->assertStringNotContainsString('data-b2b-lead-branch-queued', $nextRender);
    }

    public function test_confirmed_lead_can_reach_tag_manager_without_a_branch_key(): void
    {
        config(['analytics.branch.web_key' => null]);
        session()->flash('b2b_lead_event_id', 'e9fc35df-02a8-48fc-8e94-47573f4f9d66');
        $this->assertStringContainsString('data-b2b-lead-event-id=', view('layouts.partials.branch-web')->render());
        $this->assertStringNotContainsString('branch-web.js', view('layouts.partials.branch-web')->render());
    }
}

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
        $this->assertStringContainsString('data-b2b-lead-event-id="e9fc35df-02a8-48fc-8e94-47573f4f9d66"', view('layouts.partials.branch-web')->render());
        $this->assertStringNotContainsString('data-b2b-lead-event-id', view('layouts.partials.branch-web')->render());
    }
}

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
}

<?php

namespace Tests\Feature\Audit;

use Core\Orders\Requests\Api\CreateOrderRequest;
use Tests\Support\IsolatedAuditTestCase;

class OptionalOrderAnalyticsTest extends IsolatedAuditTestCase
{
    private function prepare(array $input): CreateOrderRequest
    {
        $request = CreateOrderRequest::create('/api/client/orders', 'POST', $input);
        (new \ReflectionMethod($request, 'prepareForValidation'))->invoke($request);
        return $request;
    }

    public function test_invalid_optional_analytics_are_discarded_without_changing_order_fields(): void
    {
        foreach ([['platform' => 'invalid'], ['branch_first' => ['unexpected' => 'private']], 'not-an-array'] as $badContext) {
            $request = $this->prepare(['type' => 'clothes', 'order_price' => 115, 'analytics_context' => $badContext]);
            $this->assertNull($request->input('analytics_context'));
            $this->assertSame(115, $request->input('order_price'));
            $this->assertSame('clothes', $request->input('type'));
        }
    }

    public function test_valid_analytics_and_normalized_branch_boolean_are_kept(): void
    {
        $request = $this->prepare(['type' => 'clothes', 'analytics_context' => [
            'platform' => 'ios', 'branch_first' => ['clicked_branch_link' => 'true', 'campaign' => 'campaign'],
        ]]);
        $this->assertSame('ios', $request->input('analytics_context.platform'));
        $this->assertTrue($request->input('analytics_context.branch_first.clicked_branch_link'));
        $this->assertSame('campaign', $request->input('analytics_context.branch_first.campaign'));
    }
}

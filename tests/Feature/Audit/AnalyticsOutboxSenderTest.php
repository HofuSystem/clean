<?php

namespace Tests\Feature\Audit;

use Core\Orders\Models\AnalyticsOutbox;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class AnalyticsOutboxSenderTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Schema::create('analytics_outbox', function (Blueprint $table): void {
            $table->id(); $table->string('event_key')->unique(); $table->string('event_name');
            $table->string('destination'); $table->unsignedBigInteger('order_id')->nullable();
            $table->json('payload'); $table->string('status'); $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->nullable(); $table->timestamp('locked_at')->nullable();
            $table->timestamp('sent_at')->nullable(); $table->text('last_error')->nullable(); $table->timestamps();
        });
        config(['analytics.ga4.ios.firebase_app_id' => 'test-app', 'analytics.ga4.ios.api_secret' => 'test-secret', 'analytics.branch.ios_key' => 'key_test_example']);
    }

    private function event(string $destination, string $name, array $payload): AnalyticsOutbox
    {
        return AnalyticsOutbox::create([
            'event_key' => $destination.':'.$name, 'event_name' => $name, 'destination' => $destination,
            'payload' => ['event_name' => $name, ...$payload], 'status' => 'pending', 'attempts' => 0,
        ]);
    }

    public function test_valid_event_is_sent_once_and_marked_sent(): void
    {
        Http::fake(['www.google-analytics.com/*' => Http::response('', 204)]);
        $row = $this->event('ga4', 'order_created', ['platform' => 'ios', 'app_instance_id' => 'test-instance']);
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        $this->assertSame('sent', $row->fresh()->status);
        $this->assertEquals(1, $row->fresh()->attempts);
        Http::assertSentCount(1);
    }

    public function test_incomplete_purchase_and_unknown_platform_are_blocked_without_requests(): void
    {
        $purchase = $this->event('branch', 'purchase', ['platform' => 'ios', 'developer_identity' => 'test-user']);
        $platform = $this->event('ga4', 'order_created', ['platform' => 'unknown']);
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        $this->assertSame('blocked_financial_snapshot', $purchase->fresh()->status);
        $this->assertSame('blocked_unsupported_platform', $platform->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_transport_error_is_retried_without_storing_exception_or_secrets(): void
    {
        Http::fake(function () { throw new ConnectionException('failed https://example.test/?api_secret=private-secret'); });
        $row = $this->event('ga4', 'order_created', ['platform' => 'ios', 'app_instance_id' => 'test-instance']);
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        $this->assertSame('pending', $row->fresh()->status);
        $this->assertSame('Analytics transport or processing error.', $row->fresh()->last_error);
        $this->assertNotNull($row->fresh()->available_at);
    }

    public function test_old_http_failure_is_dead_lettered_with_safe_status(): void
    {
        Http::fake(['api2.branch.io/*' => Http::response('', 503)]);
        $row = $this->event('branch', 'order_created', ['platform' => 'ios', 'developer_identity' => 'test-user']);
        $row->forceFill(['created_at' => now()->subHours(73)])->save();
        $this->artisan('analytics:send-outbox')->assertSuccessful();
        $this->assertSame('dead_letter', $row->fresh()->status);
        $this->assertSame('Branch returned HTTP 503', $row->fresh()->last_error);
        $this->assertNull($row->fresh()->available_at);
    }
}

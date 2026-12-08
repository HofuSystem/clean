<?php

namespace Tests\Feature\Audit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class AnalyticsOutboxStatusTest extends IsolatedAuditTestCase
{
    public function test_status_is_aggregated_without_exposing_payload_or_modifying_rows(): void
    {
        Schema::create('analytics_outbox', function (Blueprint $table): void {
            $table->id(); $table->string('destination'); $table->string('status');
            $table->string('event_name'); $table->text('payload'); $table->timestamps();
        });
        DB::table('analytics_outbox')->insert([
            ['destination' => 'ga4', 'status' => 'sent', 'event_name' => 'purchase', 'payload' => '{"secret":"private-marker"}', 'created_at' => '2026-01-01 01:00:00'],
            ['destination' => 'ga4', 'status' => 'sent', 'event_name' => 'purchase', 'payload' => '{}', 'created_at' => '2026-01-02 01:00:00'],
            ['destination' => 'branch', 'status' => 'dead_letter', 'event_name' => 'order_created', 'payload' => '{}', 'created_at' => '2026-01-03 01:00:00'],
        ]);

        $this->assertSame(0, Artisan::call('analytics:outbox-status', ['--json' => true]));
        $output = Artisan::output();
        $this->assertStringNotContainsString('private-marker', $output);
        $rows = json_decode($output, true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(2, $rows);
        $this->assertSame(2, $rows[1]['total']);
        $this->assertSame('2026-01-01 01:00:00', $rows[1]['oldest']);
        $this->assertSame(3, DB::table('analytics_outbox')->count());
    }
}

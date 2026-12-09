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
        $this->assertSame(0, Artisan::call('analytics:outbox-status', [
            '--json' => true, '--event' => ['purchase'], '--since' => '2026-01-02',
        ]));
        $rows = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertCount(1, $rows);
        $this->assertSame(1, $rows[0]['total']);
    }

    public function test_acquisition_summary_deduplicates_orders_and_checks_for_prior_acquisitions(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('client_id'); $table->string('type');
        });
        Schema::create('analytics_outbox', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('order_id'); $table->string('destination');
            $table->string('event_name'); $table->json('payload'); $table->timestamps();
        });
        Schema::create('users', fn (Blueprint $table) => $table->id());
        (require database_path('migrations/2026_12_08_000020_create_b2b_leads_table.php'))->up();
        DB::table('users')->insert(['id' => 3]);
        \Core\B2B\Models\B2bLead::create([
            'user_id' => 3, 'event_id' => (string) \Illuminate\Support\Str::uuid(),
            'company_name' => 'PRIVATE COMPANY', 'contact_person' => 'PRIVATE CONTACT',
            'language' => 'ar', 'sector' => 'Hotel', 'volume_band' => '1000-5000',
            'campaign' => ['utm_source' => 'snapchat', 'utm_campaign' => 'winter'],
        ])->forceFill(['created_at' => '2026-01-05 00:00:00'])->save();

        foreach ([[1, 11, 'clothes'], [2, 11, 'fastorder'], [3, 12, 'clothes'], [4, 20, 'sales'], [5, 42, 'clothes'], [6, 50, 'clothes']] as [$id, $client, $type]) {
            DB::table('orders')->insert(['id' => $id, 'client_id' => $client, 'type' => $type]);
        }
        foreach ([
            [1, 'ga4', '2025-12-30', 100], [2, 'ga4', '2026-01-01', 100], [2, 'branch', '2026-01-01', 100],
            [2, 'ga4', '2026-01-01', 100], [3, 'ga4', '2026-01-02', 100], [4, 'ga4', '2026-01-03', 100],
            [5, 'ga4', '2026-01-04', null], [6, 'ga4', '2026-01-04', 0],
        ] as [$order, $destination, $date, $value]) {
            DB::table('analytics_outbox')->insert([
                'order_id' => $order, 'event_name' => 'purchase', 'destination' => $destination,
                'payload' => json_encode($value !== null ? ['value' => $value, 'branch_first' => ['channel' => 'snapchat', 'campaign' => 'winter']] : []),
                'created_at' => $date.' 00:00:00',
            ]);
        }

        $this->assertSame(0, Artisan::call('analytics:campaign-summary', ['--from' => '2026-01-01', '--to' => '2026-01-05', '--json' => true]));
        $output = Artisan::output();
        $this->assertStringNotContainsString('PRIVATE', $output);
        $this->assertSame([[
            'source' => 'snapchat', 'campaign' => 'winter', 'paid_orders' => 2,
            'first_recorded_buyers' => 1, 'b2b_leads' => 1, 'spend_sar' => null, 'cac_sar' => null,
        ]], json_decode($output, true, 512, JSON_THROW_ON_ERROR));

        $csv = tempnam(sys_get_temp_dir(), 'campaign-spend-');
        try {
            $header = "date,source,campaign,currency,spend\n";
            $first = "2026-01-01,snapchat,winter,SAR,80.20\n";
            file_put_contents($csv, $header.$first."2026-01-02,snapchat,winter,SAR,19.80\n2026-01-02,meta,spring,SAR,50\n");
            $arguments = ['--from' => '2026-01-01', '--to' => '2026-01-05', '--json' => true, '--spend' => $csv];
            $this->assertSame(0, Artisan::call('analytics:campaign-summary', $arguments));
            $rows = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);
            $this->assertNull($rows[0]['cac_sar']);
            $this->assertEquals(100, $rows[1]['spend_sar']);
            $this->assertEquals(100, $rows[1]['cac_sar']);
            file_put_contents($csv, $header.$first.$first);
            $this->assertSame(2, Artisan::call('analytics:campaign-summary', $arguments));
        } finally {
            unlink($csv);
        }
    }
}

<?php

namespace Tests\Feature\Audit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class MergeDuplicateDistrictsTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('districts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('city_id');
        });
        Schema::create('district_translations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('district_id');
            $table->string('locale');
            $table->string('name');
        });
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('district_id');
        });
        Schema::create('new_district_references', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('district_id');
        });
        DB::table('districts')->insert([['id' => 75, 'city_id' => 1], ['id' => 254, 'city_id' => 1]]);
        DB::table('district_translations')->insert([
            ['district_id' => 75, 'locale' => 'ar', 'name' => 'جامعة الإمام محمد بن سعود'],
            ['district_id' => 254, 'locale' => 'ar', 'name' => 'جامعة الإمام محمد بن سعود'],
        ]);
        DB::table('addresses')->insert(['district_id' => 254]);
    }

    public function test_unknown_references_prevent_the_merge(): void
    {
        DB::table('new_district_references')->insert(['district_id' => 254]);
        try {
            $this->migration()->up();
            $this->fail('Expected the merge to stop for unknown references.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('new_district_references', $exception->getMessage());
        }
        $this->assertSame(254, DB::table('addresses')->value('district_id'));
        $this->assertTrue(DB::table('districts')->where('id', 254)->exists());
    }

    public function test_known_addresses_move_to_the_canonical_district(): void
    {
        $this->migration()->up();
        $this->assertSame(75, DB::table('addresses')->value('district_id'));
        $this->assertFalse(DB::table('districts')->where('id', 254)->exists());
    }

    public function test_slot_exclusions_are_preserved_without_duplicate_rules(): void
    {
        Schema::create('district_slot_exclusions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('district_id');
            $table->string('type');
            $table->string('from');
            $table->string('to');
            $table->timestamps();
            $table->unique(['district_id', 'type', 'from', 'to']);
        });
        DB::table('district_slot_exclusions')->insert([
            ['district_id' => 75, 'type' => 'clothes', 'from' => '12:00', 'to' => '15:00'],
            ['district_id' => 254, 'type' => 'clothes', 'from' => '12:00', 'to' => '15:00'],
            ['district_id' => 254, 'type' => 'clothes', 'from' => '15:00', 'to' => '18:00'],
        ]);

        $this->migration()->up();

        $this->assertSame(2, DB::table('district_slot_exclusions')->where('district_id', 75)->count());
        $this->assertSame(0, DB::table('district_slot_exclusions')->where('district_id', 254)->count());
        $this->assertSame(75, DB::table('addresses')->value('district_id'));
    }

    private function migration(): object
    {
        return require base_path('packages/core/info/src/database/migrations/2026_11_29_000001_merge_duplicate_districts.php');
    }
}

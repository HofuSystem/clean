<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Facades\DB;
use Tests\Support\IsolatedAuditTestCase;

class DistrictEditTest extends IsolatedAuditTestCase
{
    public function test_status_edit_preserves_points_until_explicitly_replaced_or_cleared(): void
    {
        $this->withoutMiddleware();
        activity()->disableLogging();
        DB::statement('CREATE TABLE cities (id INTEGER PRIMARY KEY)');
        DB::statement('CREATE TABLE districts (id INTEGER PRIMARY KEY, city_id INTEGER, slug TEXT, status TEXT,
            created_at TEXT, updated_at TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE district_translations (id INTEGER PRIMARY KEY, district_id INTEGER, locale TEXT, name TEXT)');
        DB::statement('CREATE TABLE map_points (id INTEGER PRIMARY KEY, district_id INTEGER, lat REAL, lng REAL,
            created_at TEXT, updated_at TEXT, deleted_at TEXT)');
        DB::table('cities')->insert(['id' => 1]);
        DB::table('districts')->insert(['id' => 1, 'city_id' => 1, 'slug' => 'test', 'status' => 'active']);
        DB::table('map_points')->insert(['id' => 1, 'district_id' => 1, 'lat' => 24, 'lng' => 46]);

        $url = route('dashboard.districts.edit', 1);
        $data = [
            '_method' => 'PUT',
            'slug' => 'test',
            'city_id' => 1,
            'translations' => ['en' => ['name' => 'Test'], 'ar' => ['name' => 'اختبار']],
            'status' => 'not-active',
        ];
        $this->withHeader('Accept', 'application/json');
        $this->post($url, $data)->assertOk();
        $this->assertDatabaseHas('districts', ['id' => 1, 'status' => 'not-active']);
        $this->assertDatabaseHas('map_points', ['id' => 1, 'deleted_at' => null]);
        $this->assertDatabaseCount('map_points', 1);

        $data['status'] = 'paused';
        $this->post($url, $data + ['coordinates' => [['lat' => 25, 'lng' => 47]]])->assertOk();
        $this->assertDatabaseHas('districts', ['id' => 1, 'status' => 'paused']);
        $this->assertSoftDeleted('map_points', ['id' => 1]);
        $this->assertDatabaseHas('map_points', ['district_id' => 1, 'lat' => 25, 'lng' => 47, 'deleted_at' => null]);

        $this->post($url, $data + ['clear_coordinates' => '1'])->assertOk();
        $this->assertSame(0, DB::table('map_points')->whereNull('deleted_at')->count());
    }
}

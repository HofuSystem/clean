<?php

namespace Tests\Feature\Audit;

use Core\Users\Controllers\Api\UserAttributionController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class AttributionAndPageRouteTest extends IsolatedAuditTestCase
{
    public function test_attribution_retains_long_referring_links(): void
    {
        Schema::create('users', fn (Blueprint $table) => $table->id());
        DB::table('users')->insert(['id' => 1]);
        $create = require base_path('packages/core/users/src/database/migrations/2026_09_17_150000_create_user_attributions_table.php');
        $create->up();
        $expand = require base_path('packages/core/users/src/database/migrations/2026_12_05_000001_expand_attribution_referring_link.php');
        $expand->up();

        Auth::shouldReceive('id')->once()->andReturn(1);
        $link = 'https://example.test/?campaign='.str_repeat('a', 1000);
        $request = Request::create('/api/attribution', 'POST', [
            'install_uuid' => '32857b9e-59ac-4777-8204-c72a61a9e670',
            'is_attributed' => true,
            'referring_link' => $link,
        ]);

        $response = (new UserAttributionController())->store($request);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text', Schema::getColumnType('user_attributions', 'referring_link'));
        $this->assertSame($link, DB::table('user_attributions')->value('referring_link'));
    }

    public function test_page_show_route_rejects_non_numeric_identifiers(): void
    {
        $route = Route::getRoutes()->getByName('dashboard.pages.show');
        $this->assertNotNull($route);
        $pattern = '~^'.$route->wheres['id'].'$~';
        $this->assertSame(1, preg_match($pattern, '11'));
        $this->assertSame(0, preg_match($pattern, 'not-a-number'));
    }
}

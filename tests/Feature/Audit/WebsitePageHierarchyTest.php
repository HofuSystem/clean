<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Page;
use Core\Pages\Services\PagesService;
use Core\Users\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class WebsitePageHierarchyTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->string('image')->nullable();
            $table->boolean('is_active');
            $table->softDeletes();
        });
        Schema::create('page_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id');
            $table->string('locale');
            $table->string('title');
        });

        foreach ([
            [1, 'home', true, 'Home'],
            [2, 'riyadh', false, 'Legacy coverage'],
            [3, 'coverage', true, 'Coverage'],
            [4, 'services', true, 'Services'],
            [5, 'riyadh/north-riyadh', true, 'Laundry Pickup in North Riyadh'],
            [6, 'economy-bags', false, 'Economy Laundry Bags'],
            [7, 'riyadh/al-yasmin', true, 'Al Yasmin'],
        ] as [$id, $slug, $active, $title]) {
            DB::table('pages')->insert(['id' => $id, 'slug' => $slug, 'is_active' => $active, 'deleted_at' => $id === 7 ? now() : null]);
            DB::table('page_translations')->insert(['page_id' => $id, 'locale' => 'en', 'title' => $title]);
        }
    }

    public function test_main_table_and_counts_exclude_children_and_keep_trash_accessible(): void
    {
        $pages = $this->app->make(PagesService::class);
        $normal = $pages->dataTable(1);
        $this->assertSame(4, $normal['recordsTotal']);
        $this->assertSame(4, $pages->totalCount());
        $this->assertEqualsCanonicalizing([1, 2, 3, 4], $normal['data']->collection->pluck('id')->all());
        $this->assertSame(1, $pages->trashCount());

        $this->app->instance('request', Request::create('/admin/pages', 'POST', ['filters' => ['title' => 'North Riyadh']]));
        $this->assertSame(0, $pages->dataTable(2)['recordsFiltered']);

        $this->app->instance('request', Request::create('/admin/pages?trash=1', 'POST'));
        $trash = $pages->dataTable(3);
        $this->assertSame(1, $trash['recordsTotal']);
        $this->assertSame([7], $trash['data']->collection->pluck('id')->all());
    }

    public function test_related_pages_use_the_active_coverage_alias_and_stay_accessible_without_a_parent(): void
    {
        $pages = $this->app->make(PagesService::class);
        $this->assertSame([5], $pages->hierarchy(Page::findOrFail(3))['childPages']->modelKeys());
        $this->assertSame([6], $pages->hierarchy(Page::findOrFail(4))['childPages']->modelKeys());
        $this->assertSame(3, $pages->hierarchy(Page::findOrFail(5))['parentPage']->id);

        DB::table('pages')->where('id', 3)->update(['deleted_at' => now()]);
        $this->assertSame(2, $pages->hierarchy(Page::findOrFail(5))['parentPage']->id);
        DB::table('pages')->where('id', 2)->update(['deleted_at' => now()]);
        $this->assertNull($pages->hierarchy(Page::findOrFail(5))['parentPage']);
        $this->assertContains(5, $pages->dataTable(1)['data']->collection->pluck('id')->all());
    }

    public function test_coverage_panel_renders_links_to_the_named_child_editor(): void
    {
        app()->setLocale('en');
        $user = (new User)->forceFill(['id' => 99]);
        Gate::swap(new \Illuminate\Auth\Access\Gate($this->app, fn () => $user));
        Gate::define('dashboard.pages.edit', fn () => true);
        $item = Page::findOrFail(3);
        $html = view('pages::pages.pages.partials.child-pages', ['item' => $item]
            + $this->app->make(PagesService::class)->hierarchy($item))->render();

        $this->assertStringContainsString('Area and district pages', $html);
        $this->assertStringContainsString('Laundry Pickup in North Riyadh', $html);
        $this->assertStringContainsString(route('dashboard.pages.edit', 5), $html);
        $this->assertStringNotContainsString('Economy Laundry Bags', $html);
        $this->assertStringNotContainsString('data-page-delete-url=', $html);
    }
}

<?php

namespace Tests\Feature\Audit;

use App\Support\WebsiteRiyadhDistricts;
use App\Support\WebsiteServicePages;
use Core\Pages\Models\Page;
use Core\Pages\Models\Section;
use Core\Pages\Services\WebsitePageIntroduction;
use Core\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\Support\IsolatedAuditTestCase;

class WebsitePageEditorLayoutTest extends IsolatedAuditTestCase
{
    public function test_each_editor_orders_main_copy_settings_sections_and_children(): void
    {
        $user = (new User)->forceFill(['id' => 42]);
        $this->actingAs($user);
        Gate::swap(new \Illuminate\Auth\Access\Gate($this->app, fn () => $user));
        Gate::before(fn () => true);
        app()->setLocale('ar');

        $specialPages = [
            'home' => ['hero', 'data-group="reviews"'],
            'services' => ['services', 'data-gift-group="intro"'],
            'coverage' => ['coverage', 'data-gift-group="areas"'],
            'riyadh' => ['coverage', 'data-gift-group="areas"'],
            'pricing' => ['pricing', 'data-group="carpets"'],
            'gifts' => ['gifts-hero', 'data-gift-group="collections"'],
            'b2b' => ['b2b', 'data-group="sectors"'],
            'faq' => ['faq', 'data-group="intro"'],
            'why-us' => ['why-us', 'data-group="intro"'],
            'app' => ['app-features', 'data-group="features"'],
            'contact' => ['contact', 'data-group="requests"'],
            'privacy' => [null, 'name="website_page_settings[policy_ar]"'],
            'terms' => [null, 'name="website_page_settings[terms_ar]"'],
        ];
        foreach (WebsiteServicePages::SLUGS as $slug) {
            $specialPages[$slug] = [null, 'data-gift-group="faq"'];
        }
        foreach (array_keys(WebsiteRiyadhDistricts::content()) as $slug) {
            $specialPages['riyadh/'.$slug] = [null, null];
        }
        $specialPages['custom-page'] = [null, 'id="page-sections-table"'];
        $specialPages['blogs'] = [null, 'id="website-articles"'];

        $template = str_replace("@extends('admin::layouts.dashboard')", '', file_get_contents(
            base_path('packages/core/pages/src/resources/views/pages/pages/edit.blade.php')
        ));

        foreach ($specialPages as $slug => [$introTemplate, $expectedContent]) {
            $page = $this->page($slug, 1);
            if ($introTemplate) {
                $intro = (new Section)->forceFill(['id' => 7, 'template' => $introTemplate])
                    ->setRelation('translations', new Collection);
                $page->sections->push($intro);
            }
            $childPages = match ($slug) {
                'services' => new Collection([$this->page(WebsiteServicePages::SLUGS[0], 2)]),
                'coverage', 'riyadh' => new Collection([$this->page('riyadh/al-yasmin', 2)]),
                default => new Collection,
            };
            $paginator = new LengthAwarePaginator([], 0, 12);
            $html = Blade::render($template."\n@yield('content')", [
                'item' => $page,
                'title' => 'Edit page',
                'sectionsData' => [],
                'childPages' => $childPages,
                'testimonials' => collect(),
                'pageSectors' => collect(),
                'pageAppFeatures' => collect(),
                'pageFaqs' => collect(),
                'pageComparisons' => collect(),
                'pageContactRequests' => $paginator,
                'pageArticles' => $page->isBlogIndex() ? $paginator : null,
                'canEditWebsitePageSettings' => true,
                'websitePageSettings' => ['policy_ar' => '<p>نص تجريبي للخصوصية</p>'],
            ]);

            $fields = WebsitePageIntroduction::fields($slug);
            $primaryName = $fields ? 'page_introduction' : ($page->isBlogIndex() ? 'blog_intro' : 'translations');
            $advanced = strpos($html, 'id="page-advanced-settings"');
            $this->assertIsInt($advanced, $slug);
            $this->assertLessThan($advanced, strpos($html, 'name="'.$primaryName.'[ar][title]"'), $slug);
            $content = $advanced;
            if ($expectedContent !== null) {
                $content = strpos($html, $expectedContent);
                $this->assertIsInt($content, $slug);
                $this->assertGreaterThan($advanced, $content, $slug);
            }
            $this->assertStringContainsString('name="is_active"', $html, $slug);
            $this->assertStringContainsString('name="translations[ar][meta_title]"', $html, $slug);
            $this->assertStringNotContainsString('pageContentPreview', $html, $slug);
            if ($fields) {
                foreach (['small_title', 'description'] as $field) {
                    $this->assertSame(in_array($field, $fields, true), str_contains($html, 'name="page_introduction[ar]['.$field.']"'), $slug);
                }
            }
            if ($slug === 'contact') {
                $this->assertStringContainsString('data-group="details"', $html);
                $this->assertStringContainsString('name="website_page_settings[whatsapp]"', $html);
            }
            if ($childPages->isNotEmpty()) {
                $this->assertSame(1, substr_count($html, 'id="child-pages"'), $slug);
                $this->assertGreaterThan($content, strpos($html, 'id="child-pages"'), $slug);
            }
            if ($page->isBlogIndex() || in_array($slug, ['privacy', 'terms'], true) || str_starts_with($slug, 'riyadh/')) {
                $this->assertStringNotContainsString('id="page-sections-table"', $html, $slug);
            }
        }
    }

    public function test_saving_page_heading_preserves_legacy_copy_and_search_metadata(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key');
            $table->text('value')->nullable();
        });
        config(['activitylog.enabled' => false, 'app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->boolean('is_active');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('page_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id');
            $table->string('locale');
            $table->string('title');
            $table->string('meta_title')->nullable();
        });
        Schema::create('sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id');
            $table->string('template');
            $table->integer('order');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('section_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('section_id');
            $table->string('locale');
            $table->string('title');
            $table->string('small_title')->nullable();
            $table->text('description')->nullable();
        });
        $id = DB::table('pages')->insertGetId(['slug' => 'why-us', 'is_active' => true]);
        $pricingId = DB::table('pages')->insertGetId(['slug' => 'pricing', 'is_active' => true]);
        DB::table('page_translations')->insert(['page_id' => $id, 'locale' => 'ar', 'title' => 'لماذا تختارنا', 'meta_title' => 'اختيار المغسلة']);
        $this->actingAs((new User)->forceFill(['id' => 42, 'is_active' => true]));

        $edit = route('dashboard.pages.edit', $id);
        $this->putJson($edit, ['slug' => 'why-us', 'page_introduction' => ['ar' => ['description' => 'This page has no description field']]])
            ->assertUnprocessable();
        $this->putJson($edit, ['slug' => 'why-us', 'page_introduction' => ['ar' => ['title' => 'اختيار كلين ستيشن']]])
            ->assertOk();
        $this->putJson($edit, ['slug' => 'why-us', 'page_introduction' => ['en' => ['title' => 'Why Clean Station']]])
            ->assertOk();
        $this->putJson(route('dashboard.pages.edit', $pricingId), [
            'slug' => 'pricing', 'page_introduction' => ['ar' => ['description' => 'تسعير واضح']],
        ])->assertOk();

        $this->assertDatabaseCount('sections', 2);
        $this->assertDatabaseHas('page_translations', ['page_id' => $id, 'title' => 'لماذا تختارنا', 'meta_title' => 'اختيار المغسلة']);
        $page = Page::with('sections.translations')->findOrFail($id);
        $this->assertSame('اختيار كلين ستيشن', WebsitePageIntroduction::editorValues($page, 'ar')['title']);
        $this->assertSame('Why Clean Station', WebsitePageIntroduction::editorValues($page, 'en')['title']);
        $pricing = Page::with('sections.translations')->findOrFail($pricingId);
        $this->assertSame('قائمة الأسعار', WebsitePageIntroduction::editorValues($pricing, 'ar')['title']);
        $this->assertSame('تسعير واضح', WebsitePageIntroduction::editorValues($pricing, 'ar')['description']);

        app()->setLocale('ar');
        $template = str_replace("@extends('layouts.landing')", '', file_get_contents(resource_path('views/pages/why-us.blade.php')));
        $public = Blade::render($template."\n@yield('content')", ['page' => $page]);
        $this->assertStringContainsString('>اختيار كلين ستيشن</h1>', $public);
    }

    private function page(string $slug, int $id): Page
    {
        return (new Page)->forceFill(['id' => $id, 'slug' => $slug, 'is_active' => true])
            ->setRelation('translations', new Collection)
            ->setRelation('sections', new Collection);
    }
}

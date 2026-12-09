<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\PageController;
use Core\Blog\Models\Blog;
use Core\Blog\Services\BlogsService;
use Core\Pages\Models\Page;
use Core\Users\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class WebsiteArticleEditorTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'activitylog.enabled' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
        ]);
        $this->withoutMiddleware([LocaleSessionRedirect::class, LaravelLocalizationRedirectFilter::class]);

        Schema::create('blogs', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->string('image');
            $table->string('gallery')->nullable();
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('blog_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('blog_id');
            $table->string('locale');
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
        });
        Schema::create('blog_slug_redirects', function (Blueprint $table): void {
            $table->id();
            $table->string('old_slug')->unique();
            $table->string('new_slug')->nullable();
            $table->timestamps();
        });
    }

    public function test_blog_editor_creates_and_edits_an_article_with_the_existing_blog_routes(): void
    {
        $admin = Mockery::mock(User::class)->makePartial();
        $admin->forceFill(['id' => 99, 'is_active' => true]);
        $admin->shouldReceive('hasRole')->with('super_admin')->andReturnTrue();
        $this->actingAs($admin);
        Gate::swap(new \Illuminate\Auth\Access\Gate($this->app, fn () => $admin));
        Gate::define('dashboard.blogs.create', fn () => true);
        Gate::define('dashboard.blogs.edit', fn () => true);
        Gate::define('dashboard.blogs.delete', fn () => true);

        $create = route('dashboard.blogs.create');
        $this->get(route('dashboard.blogs.create', ['embedded' => 1]))->assertOk()
            ->assertSee('id="website-article-form"', false)
            ->assertSee('name="translations[en][title]"', false)
            ->assertSee('name="translations[ar][title]"', false)
            ->assertDontSee('redirect-to=', false);

        $draft = [
            'slug' => 'laundry-guide',
            'image' => '1',
            'status' => 'pending',
            'translations' => [
                'ar' => ['title' => 'دليل الغسيل', 'content' => ''],
                'en' => ['title' => 'Laundry guide', 'content' => '<p>Tips &amp; details</p>'],
            ],
        ];
        $this->postJson($create, ['slug' => $draft['slug']])->assertUnprocessable();
        $this->assertDatabaseCount('blogs', 0);
        $this->postJson($create, $draft)->assertOk();

        $article = Blog::sole();
        $this->assertSame('pending', $article->status);
        $edit = route('dashboard.blogs.edit', $article->id);
        $this->get(route('dashboard.blogs.edit', ['id' => $article->id, 'embedded' => 1]))->assertOk()
            ->assertSee('data-mode="edit"', false)
            ->assertSee('data-initial-html="&lt;p&gt;Tips &amp;amp; details&lt;/p&gt;"', false);

        $draft['_method'] = 'PUT';
        $draft['slug'] = 'clothing-care-guide';
        $draft['status'] = 'publish';
        $draft['published_at'] = now()->addDay()->format('Y-m-d\TH:i:s');
        $draft['translations']['ar']['title'] = 'دليل العناية بالملابس';
        $draft['translations']['en']['title'] = 'Clothing care guide';
        $this->postJson($edit, $draft)->assertUnprocessable();
        $draft['translations']['ar']['content'] = '<p>دليل العناية بالملابس</p>';
        $this->postJson($edit, $draft)->assertOk();
        $this->assertDatabaseCount('blogs', 1);
        $this->assertDatabaseHas('blog_translations', [
            'blog_id' => $article->id,
            'locale' => 'en',
            'title' => 'Clothing care guide',
            'content' => '<p>Tips &amp; details</p>',
        ]);
        $this->assertDatabaseHas('blog_slug_redirects', ['old_slug' => 'laundry-guide', 'new_slug' => 'clothing-care-guide']);

        $this->get(route('dashboard.blogs.index', ['embedded' => 1]))->assertOk()
            ->assertSee('data-article-delete-url=', false)
            ->assertSee(route('dashboard.blogs.delete', $article->id))
            ->assertSee('data-article-form-url=', false)
            ->assertSee($edit)
            ->assertSee(app()->isLocale('ar') ? 'دليل العناية بالملابس' : 'Clothing care guide')
            ->assertSee(app()->isLocale('ar') ? 'مجدول' : 'Scheduled');

        $this->deleteJson(route('dashboard.blogs.delete', $article->id))->assertOk()->assertJsonPath('status', true);
        $this->assertSoftDeleted($article);
        $this->get(route('dashboard.blogs.index', ['embedded' => 1]))->assertOk()
            ->assertDontSee('data-article-row', false)
            ->assertDontSee($edit);
    }

    public function test_embedded_article_routes_still_require_admin_access(): void
    {
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['id' => 100, 'is_active' => true]);
        $user->shouldReceive('hasRole')->andReturnFalse();
        $user->shouldReceive('can')->andReturnFalse();
        $this->actingAs($user);

        $this->get(route('dashboard.blogs.index', ['embedded' => 1]))->assertForbidden();
        $this->get(route('dashboard.blogs.create', ['embedded' => 1]))->assertForbidden();
        $this->get(route('dashboard.blogs.edit', ['id' => 1, 'embedded' => 1]))->assertForbidden();
        $this->deleteJson(route('dashboard.blogs.delete', 1))->assertForbidden();
    }

    public function test_blog_page_editor_uses_the_visible_headings_and_saves_them_in_both_languages(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
            $table->string('image')->nullable();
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
            $table->string('images')->nullable();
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
        $pageId = DB::table('pages')->insertGetId(['slug' => 'blogs', 'is_active' => true]);
        $serviceId = DB::table('pages')->insertGetId(['slug' => 'services', 'is_active' => true]);
        DB::table('page_translations')->insert(['page_id' => $pageId, 'locale' => 'ar', 'title' => 'المدونة', 'meta_title' => 'نتائج بحث المدونة']);
        $sectionId = DB::table('sections')->insertGetId(['page_id' => $pageId, 'template' => 'blogs', 'images' => 'cover.jpg', 'order' => 1]);
        DB::table('section_translations')->insert([
            ['section_id' => $sectionId, 'locale' => 'ar', 'title' => 'أحدث المقالات والنصائح', 'small_title' => 'Our Blog', 'description' => 'الوصف القديم'],
            ['section_id' => $sectionId, 'locale' => 'en', 'title' => 'Latest Articles', 'small_title' => 'Our Blog', 'description' => 'Old description'],
        ]);
        $admin = (new User)->forceFill(['id' => 99, 'is_active' => true]);
        $this->actingAs($admin);
        Gate::swap(new \Illuminate\Auth\Access\Gate($this->app, fn () => $admin));
        Gate::define('dashboard.blogs.create', fn () => true);

        app()->setLocale('ar');
        $initialTitle = 'أحدث المقالات والنصائح';
        $publicData = app(PageController::class)->blog()->getData();
        $this->assertSame(['title' => $initialTitle, 'subtitle' => $initialTitle], $publicData['blogIntroduction']);

        $adminView = str_replace("@extends('admin::layouts.dashboard')", '', file_get_contents(
            base_path('packages/core/pages/src/resources/views/pages/pages/edit.blade.php')
        ));
        $html = Blade::render($adminView."\n@yield('content')", [
            'item' => Page::findOrFail($pageId),
            'title' => 'تعديل الصفحة',
            'pageArticles' => app(BlogsService::class)->pageEditorArticles(),
            'sectionsData' => [],
        ]);
        $this->assertStringContainsString('name="blog_intro[ar][title]"', $html);
        $this->assertStringContainsString('name="blog_intro[ar][subtitle]"', $html);
        $this->assertSame(2, substr_count($html, 'value="'.$initialTitle.'"'));
        $this->assertStringContainsString('>التدوينات</h3>', $html);
        $this->assertStringNotContainsString('id="page-sections-table"', $html);

        $data = [
            'slug' => 'blogs',
            'blog_intro' => [
                'ar' => ['title' => 'أدلة العناية بالملابس', 'subtitle' => 'نصائح كلين ستيشن'],
                'en' => ['title' => 'Clothing care guides', 'subtitle' => ''],
            ],
        ];
        $this->putJson(route('dashboard.pages.edit', $serviceId), $data)->assertUnprocessable();
        $this->putJson(route('dashboard.pages.edit', $pageId), $data)->assertOk();
        $this->putJson(route('dashboard.pages.edit', $pageId), $data)->assertOk();
        $this->assertDatabaseCount('sections', 1);
        $this->assertDatabaseHas('sections', ['id' => $sectionId, 'images' => 'cover.jpg']);
        $this->assertDatabaseHas('section_translations', ['section_id' => $sectionId, 'locale' => 'ar', 'description' => 'الوصف القديم']);
        $this->assertDatabaseHas('page_translations', ['page_id' => $pageId, 'title' => 'المدونة', 'meta_title' => 'نتائج بحث المدونة']);

        app()->setLocale('ar');
        $publicData = app(PageController::class)->blog()->getData();
        $this->assertSame($data['blog_intro']['ar'], $publicData['blogIntroduction']);
        app()->setLocale('en');
        $publicData = app(PageController::class)->blog()->getData();
        $this->assertSame(['title' => 'Clothing care guides', 'subtitle' => null], $publicData['blogIntroduction']);
    }
}

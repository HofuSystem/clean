<?php

namespace Tests\Feature\Audit;

use Core\Blog\Models\Blog;
use Core\Users\Models\User;
use Illuminate\Database\Schema\Blueprint;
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
            ->assertSee('data-article-form-url=', false)
            ->assertSee($edit)
            ->assertSee(app()->isLocale('ar') ? 'دليل العناية بالملابس' : 'Clothing care guide')
            ->assertSee(app()->isLocale('ar') ? 'مجدول' : 'Scheduled');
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
    }
}

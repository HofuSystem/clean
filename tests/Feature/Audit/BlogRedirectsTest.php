<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\PageController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class BlogRedirectsTest extends IsolatedAuditTestCase
{
    public function test_the_digital_laundry_rename_keeps_the_article_and_campaign_query(): void
    {
        Schema::create('blogs', function (Blueprint $t): void {
            $t->id(); $t->string('slug')->unique(); $t->string('status');
            $t->timestamp('published_at')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('blog_slug_redirects', function (Blueprint $t): void {
            $t->id(); $t->string('old_slug')->unique(); $t->string('new_slug')->nullable(); $t->timestamps();
        });
        $id = DB::table('blogs')->insertGetId(['slug' => 'home-services-platform-saudi-arabia', 'status' => 'publish']);
        $migration = require database_path('migrations/2026_12_08_000011_rename_digital_laundry_article.php');
        $migration->up();
        $migration->up();
        $this->assertDatabaseCount('blogs', 1);
        $this->assertDatabaseCount('blog_slug_redirects', 1);
        $this->assertDatabaseHas('blogs', ['id' => $id, 'slug' => 'digital-laundry-platform-riyadh']);
        $response = app(PageController::class)->blogPost(
            Request::create('/en/blogs/home-services-platform-saudi-arabia?utm_campaign=wash'),
            'home-services-platform-saudi-arabia'
        );
        $this->assertSame(301, $response->getStatusCode());
        $this->assertStringEndsWith('/blogs/digital-laundry-platform-riyadh?utm_campaign=wash', $response->getTargetUrl());
    }

    /**
     * Test the 301 redirects for modified blog slugs.
     */
    public function test_blog_legacy_urls_redirect_correctly_with_301(): void
    {
        Schema::create('blogs', function (Blueprint $t): void {
            $t->id(); $t->string('slug'); $t->string('status'); $t->timestamp('published_at')->nullable(); $t->softDeletes();
        });
        Schema::create('blog_slug_redirects', function (Blueprint $t): void {
            $t->id(); $t->string('old_slug'); $t->string('new_slug')->nullable();
        });
        $redirects = [
            // Blog 1
            '/ar/blogs/the-sparkle-you-deserve-why-a-professional-cleaning-service-is-a-game-changer' 
                => '/ar/blogs/laundry-pickup-delivery-riyadh',

            // Blog 10
            '/ar/blogs/air-conditioner-cleaning-importance' 
                => '/ar/blogs/on-time-laundry-pickup-delivery-riyadh',

            // Blog 13
            '/ar/blogs/best-underground-water-tank-cleaning-company' 
                => '/ar/blogs/laundry-fabric-care-prices-riyadh',

            // Intermediate slugs from previous rename
            '/ar/blogs/pickup-delivery-on-time' 
                => '/ar/blogs/on-time-laundry-pickup-delivery-riyadh',
            '/ar/blogs/laundry-prices-riyadh' 
                => '/ar/blogs/laundry-fabric-care-prices-riyadh',
        ];

        foreach (array_unique(array_values($redirects)) as $target) {
            DB::table('blogs')->insert(['slug' => basename($target), 'status' => 'publish']);
        }
        $controller = app(PageController::class);
        foreach ($redirects as $source => $target) {
            DB::table('blog_slug_redirects')->insert(['old_slug' => basename($source), 'new_slug' => basename($target)]);
            $response = $controller->blogPost(Request::create($source.'?utm_source=campaign'), basename($source));
            $this->assertSame(301, $response->getStatusCode());
            $this->assertStringEndsWith('/blogs/'.basename($target).'?utm_source=campaign', $response->getTargetUrl());
        }
    }
}

<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\PageController;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class SeoOutputTest extends IsolatedAuditTestCase
{
    public function test_homepage_template_compiles_as_valid_php(): void
    {
        $template = file_get_contents(resource_path('views/landing/land.blade.php'));
        $compiled = app('blade.compiler')->compileString($template);
        $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE));
    }

    public function test_homepage_does_not_invent_a_missing_delivery_threshold(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        $this->withoutVite();
        $data = [
            'heroImageUrl' => '', 'page' => null, 'bags' => collect(), 'extraPrices' => [],
            'sampleProducts' => [], 'testimonials' => collect(), 'freeDeliveryMin' => null,
        ];
        $html = view('landing.land', $data)->render();
        $this->assertStringContainsString('assets/js/bag-options.js', $html);
        $this->assertStringNotContainsString('توصيل مجاني للطلبات بـ100', $html);
        $this->assertStringNotContainsString('Free delivery on orders of SAR 100', $html);
        $this->assertStringNotContainsString('للطلبات بـ ريال', $html);
        $data['freeDeliveryMin'] = 75.5;
        $html = view('landing.land', $data)->render();
        $this->assertTrue(str_contains($html, 'بـ75.5 ريال') || str_contains($html, 'SAR 75.5'));
        $data['freeDeliveryMin'] = 0;
        $html = view('landing.land', $data)->render();
        $this->assertTrue(str_contains($html, 'بـ0 ريال') || str_contains($html, 'SAR 0'));
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_service_delivery_copy_does_not_invent_an_unconfigured_threshold(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        app()->setLocale('ar');
        $service = PageController::serviceDefaults()['wash-and-iron']['ar'];
        $this->assertStringNotContainsString('توصيل مجاني', $service['meta_description']);
        $this->assertStringNotContainsString('توصيل مجاني', $service['description']);
        $data = ['serviceConfig' => $service, 'category' => null, 'title' => 'خدمة',
            'description' => '', 'freeDeliveryMin' => null];
        $html = view('landing.sections.single-service', $data)->render();
        $this->assertStringNotContainsString('استلام وتوصيل مجاني', $html);
        $data['freeDeliveryMin'] = 75.5;
        $html = view('landing.sections.single-service', $data)->render();
        $this->assertStringContainsString('75.5 ر.س', $html);
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_pricing_page_does_not_advertise_a_missing_delivery_threshold(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        app()->setLocale('ar');
        $this->withoutVite();
        $title = 'Prices " & </script>';
        $html = view('pages.pricing', [
            'page' => null, 'categories' => collect(), 'settings' => collect(),
            'bags' => collect(), 'extraPrices' => [], 'freeDeliveryMin' => null,
            'errors' => new \Illuminate\Support\ViewErrorBag, 'title' => $title,
        ])->render();
        $this->assertStringContainsString('assets/js/bag-options.js', $html);
        preg_match('/<script type="application\/ld\+json">(\{[^<]+\})<\/script>/s', $html, $matches);
        $this->assertSame($title, json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR)['name']);
        $this->assertStringNotContainsString('توصيل مجاني من', $html);
        $this->assertStringNotContainsString('التوصيل مجاني للطلبات', $html);
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_service_duration_uses_the_configured_language_and_service(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        Schema::create('pages', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->boolean('is_active'); $t->softDeletes();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->softDeletes();
        });
        DB::table('settings')->insert([
            ['key' => 'website_clothes_duration_ar', 'value' => 'من 20 إلى 24 ساعة'],
            ['key' => 'website_carpet_duration_en', 'value' => '5 to 8 days'],
        ]);
        $settingsCache = new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings');
        $settingsCache->setValue(null, null);
        try {
            $controller = new PageController(app(\Core\Pages\Services\ContactRequestsService::class));
            foreach ([
                ['ar', 'wash-and-iron', 'من 20 إلى 24 ساعة'],
                ['en', 'carpet-upholstery-cleaning', '5 to 8 days'],
            ] as [$language, $slug, $duration]) {
                app()->setLocale($language);
                $view = $controller->servicePost(Request::create('/'.$language.'/services/'.$slug), $slug)->getData();
                $this->assertSame($duration, $view['serviceDuration']);
                $this->assertStringContainsString($duration, $view['serviceConfig']['faqs'][array_key_last($view['serviceConfig']['faqs'])]['a']);
            }
            $this->assertNull($controller->servicePost(Request::create('/en/services/shoe-care'), 'shoe-care')->getData()['serviceDuration']);
        } finally {
            $settingsCache->setValue(null, null);
        }
    }

    public function test_coverage_page_does_not_invent_a_delivery_threshold(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        app()->setLocale('ar');
        $html = view('landing.sections.coverage', [
            'page' => null, 'cities' => collect(), 'freeDeliveryMin' => null,
        ])->render();
        $this->assertStringNotContainsString('استلام وتوصيل مجاني', $html);
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_sitemap_contains_four_bilingual_services_without_categories_or_fake_dates(): void
    {
        $xml = view('sitemap', ['blogs' => collect()])->render();
        $dom = new \DOMDocument;
        $this->assertTrue($dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach (['wash-and-iron', 'dry-cleaning', 'carpet-upholstery-cleaning', 'shoe-care'] as $slug) {
            foreach (['ar', 'en'] as $locale) {
                $url = 'https://cleanstation.app/'.$locale.'/services/'.$slug;
                $this->assertSame(1, $xpath->query('//s:url[s:loc="'.$url.'"]')->length);
            }
        }
        $this->assertSame(0, $xpath->query('//s:lastmod')->length);
        $urls = array_map(fn ($node) => $node->textContent, iterator_to_array($xpath->query('//s:loc')));
        $this->assertSame(count($urls), count(array_unique($urls)));
    }

    public function test_sitemap_queries_only_published_posts_and_uses_record_modification_time(): void
    {
        Schema::create('pages', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->boolean('is_active'); $t->softDeletes();
        });
        DB::table('pages')->insert([
            ['slug' => 'services', 'is_active' => true, 'deleted_at' => null],
            ['slug' => 'faq', 'is_active' => false, 'deleted_at' => null],
            ['slug' => 'contact', 'is_active' => true, 'deleted_at' => now()],
            ['slug' => 'privacy', 'is_active' => true, 'deleted_at' => null],
        ]);
        Schema::create('blogs', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->string('status'); $t->timestamp('published_at')->nullable();
            $t->timestamps(); $t->softDeletes();
        });
        foreach ([['public-post', 'publish', null], ['draft-post', 'pending', '2000-01-01'], ['future-post', 'publish', '2999-01-01']] as [$slug, $status, $date]) {
            DB::table('blogs')->insert(['slug' => $slug, 'status' => $status, 'published_at' => $date, 'updated_at' => '2025-01-02 03:04:05']);
        }
        // siteMap does not use the controller's contact-form dependency.
        $controller = (new \ReflectionClass(PageController::class))->newInstanceWithoutConstructor();
        DB::enableQueryLog(); DB::flushQueryLog();
        $response = $controller->siteMap();
        $this->assertCount(2, DB::getQueryLog());
        $xml = $response->getContent();
        $this->assertStringContainsString('/ar/blogs/public-post', $xml);
        $this->assertStringNotContainsString('draft-post', $xml);
        $this->assertStringNotContainsString('future-post', $xml);
        $this->assertStringContainsString(Carbon::parse('2025-01-02 03:04:05')->toISOString(), $xml);
        $this->assertStringContainsString('/ar/services</loc>', $xml);
        $this->assertStringContainsString('/ar/privacy</loc>', $xml);
        $this->assertStringNotContainsString('/ar/faq</loc>', $xml);
        $this->assertStringNotContainsString('/ar/contact-us</loc>', $xml);
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        foreach (['en', 'ar'] as $language) {
            $this->get('/sitemap.xml', ['Accept-Language' => $language])->assertOk()
                ->assertHeader('Content-Type', 'text/xml; charset=utf-8')
                ->assertSee('/ar/services</loc>', false)
                ->assertSee('/en/services</loc>', false);
        }
    }

    public function test_article_json_is_valid_and_cannot_close_its_script_element(): void
    {
        config(['app.url' => 'https://cleanstation.app']);
        app()->setLocale('en');
        $this->app->instance('request', Request::create('/en/blogs/guide?utm_source=test'));
        $blog = (object) ['title' => 'Guide </script><script>alert(1)</script>', 'meta_description' => 'Useful guide',
            'content' => '<p>Text</p>', 'published_at' => '2025-01-01 10:00:00', 'updated_at' => '2025-01-02 10:00:00'];
        $html = view('partials.blog-structured-data', compact('blog'))->render();
        $this->assertSame(1, substr_count($html, '</script>'));
        preg_match('/<script[^>]*>(.*?)<\/script>/s', $html, $match);
        $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('BlogPosting', $data['@type']);
        $this->assertSame($blog->title, $data['headline']);
        $this->assertSame('https://cleanstation.app/en/blogs/guide', $data['url']);
        $this->assertSame('en', $data['inLanguage']);
        $this->assertSame('2025-01-01T10:00:00+03:00', $data['datePublished']);
        $this->assertArrayNotHasKey('author', $data);
    }

    public function test_article_does_not_invent_missing_dates(): void
    {
        $blog = (object) ['title' => 'Guide', 'meta_description' => null, 'content' => '<p>Article text</p>',
            'published_at' => null, 'updated_at' => null];
        $html = view('partials.blog-structured-data', ['blog' => $blog, 'resolvedCanonicalUrl' => 'https://cleanstation.app/ar/blogs/guide'])->render();
        preg_match('/<script[^>]*>(.*?)<\/script>/s', $html, $match);
        $data = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('Article text', $data['description']);
        $this->assertArrayNotHasKey('datePublished', $data);
        $this->assertArrayNotHasKey('dateModified', $data);
    }
    public function test_blog_index_has_one_accessible_primary_heading(): void
    {
        // Render the actual page body without the layout's unrelated database widgets.
        $template = str_replace("@extends('layouts.landing')", '', file_get_contents(resource_path('views/pages/blog.blade.php')));
        $html = \Illuminate\Support\Facades\Blade::render($template."\n@yield('content')", [
            'page' => (object) ['sections' => collect()], 'title' => 'Laundry articles',
        ]);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $headings = $dom->getElementsByTagName('h1');
        $this->assertSame(1, $headings->length);
        $this->assertSame('Laundry articles', $headings->item(0)->textContent);
    }
}

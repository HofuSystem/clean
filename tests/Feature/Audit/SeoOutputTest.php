<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\PageController;
use App\Support\WebsiteServicePages;
use Carbon\Carbon;
use Core\Pages\Models\Page;
use Core\Pages\Models\Section;
use Core\Pages\Models\Testimonial;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class SeoOutputTest extends IsolatedAuditTestCase
{
    private function structuredData(string $html, string $type): array
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $matches);
        $nodes = [];
        foreach ($matches[1] as $block) {
            $data = json_decode($block, true, 512, JSON_THROW_ON_ERROR);
            foreach ($data['@graph'] ?? [$data] as $node) {
                if (($node['@type'] ?? null) === $type) {
                    $nodes[] = $node;
                }
            }
        }
        $this->assertCount(1, $nodes, $type);

        return $nodes[0];
    }

    public function test_website_and_page_editor_templates_compile_as_valid_php(): void
    {
        foreach ([
            'resources/views/landing/land.blade.php',
            'resources/views/pages/services.blade.php',
            'resources/views/pages/district.blade.php',
            'resources/views/landing/gifts.blade.php',
            'resources/views/landing/sections/services.blade.php',
            'resources/views/landing/sections/contact.blade.php',
            'resources/views/landing/sections/app-features.blade.php',
            'resources/views/landing/sections/b2b.blade.php',
            'resources/views/landing/sections/coverage.blade.php',
            'resources/views/landing/sections/faq.blade.php',
            'resources/views/landing/sections/pricing.blade.php',
            'packages/core/pages/src/resources/views/pages/pages/edit.blade.php',
        ] as $path) {
            $compiled = app('blade.compiler')->compileString(file_get_contents(base_path($path)));
            $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE), $path);
        }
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
        $this->assertStringContainsString('name="apple-itunes-app" content="app-id=1670950492"', $html);
        $this->assertStringNotContainsString('name="keywords"', $html);
        $this->assertStringNotContainsString('توصيل مجاني للطلبات بـ100', $html);
        $this->assertStringNotContainsString('Free delivery on orders of SAR 100', $html);
        $this->assertStringNotContainsString('للطلبات بـ ريال', $html);
        foreach (['id="why-us"', 'id="order-modes"', 'id="services"', 'id="app"', 'id="faq"', 'FAQPage', 'id="smart-mobile-cta"', '15K+', '0.05%'] as $absent) {
            $this->assertStringNotContainsString($absent, $html);
        }
        $data['freeDeliveryMin'] = 75.5;
        $html = view('landing.land', $data)->render();
        $this->assertTrue(str_contains($html, 'بـ75.5 ريال') || str_contains($html, 'SAR 75.5'));
        $data['freeDeliveryMin'] = 0;
        $html = view('landing.land', $data)->render();
        $this->assertTrue(str_contains($html, 'بـ0 ريال') || str_contains($html, 'SAR 0'));
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_homepage_uses_editable_section_copy_in_both_languages(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        $this->withoutVite();
        DB::table('settings')->insert([
            ['key' => 'whatsapps', 'value' => '["966500001234"]'],
            ['key' => 'email', 'value' => 'support@example.test'],
        ]);
        $page = (new Page(['slug' => 'home']))->setRelation('translations', new Collection);
        $page->setRelation('sections', new Collection);
        $review = (new Testimonial)->setRelation('translations', new Collection);
        $review->translateOrNew('ar')->body = 'رأي العميل';
        $review->translateOrNew('en')->body = 'Customer review';
        $publicCopy = [
            'home-why-item' => ['title' => ['الميزة', 'Why card']],
            'home-journey-item' => ['title' => ['الخطوة', 'Journey card']],
            'home-app-item' => ['title' => ['ميزة التطبيق', 'App card']],
            'home-order-item' => ['title' => ['طريقة الطلب', 'Order card']],
            'home-faq-item' => ['title' => ['سؤال منشور', 'Published question'], 'description' => ['الإجابة', 'Published answer']],
            'pricing' => [
                'small_title' => ['أسعار الحقائب للعائلات', 'Family bag prices'],
                'description' => ['وصف الحقائب من المحرّر', 'Bags description from the editor'],
            ],
            'home-pricing-copy' => ['title' => ['شارة الأسعار القديمة', 'Old pricing label']],
            'why-us' => ['small_title' => ['عنوان لماذا الفرعي', 'Custom why subtitle']],
            'services' => ['small_title' => ['عنوان الرحلة الفرعي', 'Custom journey subtitle']],
            'app-features' => ['small_title' => ['عنوان التطبيق الفرعي', 'Custom app subtitle']],
            'testimonials' => ['small_title' => ['عنوان الآراء الفرعي', 'Custom reviews subtitle']],
            'faq' => ['title' => ['قبل أن تطلب', 'Before you order']],
            'home-mobile-cta' => ['small_title' => ['نزّل التطبيق الآن', 'Get the app now']],
        ];
        foreach ($publicCopy as $template => $values) {
            $section = (new Section(['template' => $template]))->setRelation('translations', new Collection);
            foreach (['ar', 'en'] as $index => $locale) {
                foreach ($values as $field => $translations) {
                    $section->translateOrNew($locale)->{$field} = $translations[$index];
                }
                if ($template === 'faq') {
                    $section->translateOrNew($locale)->description = 'Legacy FAQ description';
                }
            }
            $page->sections->push($section);
        }
        $data = [
            'heroImageUrl' => '', 'page' => $page, 'bags' => collect(), 'extraPrices' => [],
            'sampleProducts' => [], 'testimonials' => collect([$review]), 'freeDeliveryMin' => null,
        ];

        foreach (['ar', 'en'] as $index => $locale) {
            app(\Mcamara\LaravelLocalization\LaravelLocalization::class)->setLocale($locale);
            $html = view('landing.land', $data)->render();
            $this->structuredData($html, 'WebPage');
            $org = $this->structuredData($html, 'Organization');
            $app = $this->structuredData($html, 'MobileApplication');
            $this->assertSame('+966500001234', $org['contactPoint']['telephone']);
            $this->assertSame('support@example.test', $org['contactPoint']['email']);
            $this->assertSame($org['@id'], $app['provider']['@id']);
            $this->assertSame(array_values(\App\Support\WebsiteIdentity::STORES), $app['sameAs']);
            $this->assertSame(config('analytics.web_download_url'), $app['installUrl']);
            $this->assertArrayNotHasKey('aggregateRating', $app);
            $faq = $this->structuredData($html, 'FAQPage');
            $this->assertSame($locale.'-SA', $faq['inLanguage']);
            $this->assertCount(1, $faq['mainEntity']);
            foreach ($faq['mainEntity'] as $item) {
                $this->assertStringContainsString('<summary>'.e($item['name']).'</summary>', $html);
                $this->assertStringContainsString('<p>'.e($item['acceptedAnswer']['text']).'</p>', $html);
            }
            foreach ($publicCopy as $template => $values) {
                foreach ($values as $translations) {
                    if ($template === 'home-pricing-copy') {
                        $this->assertStringNotContainsString($translations[$index], $html);
                    } else {
                        $this->assertStringContainsString($translations[$index], $html);
                    }
                }
            }
            $this->assertStringNotContainsString('Legacy FAQ description', $html);
            $pricing = $page->sections->firstWhere('template', 'pricing')->translate($locale);
            $pricing->small_title = null;
            $this->assertStringNotContainsString($publicCopy['home-pricing-copy']['title'][$index], view('landing.land', $data)->render());
        }
        app(\Mcamara\LaravelLocalization\LaravelLocalization::class)->setLocale('ar');
        $page->sections->firstWhere('template', 'pricing')->translate('ar')->description = '<p><br></p>';
        $this->assertStringNotContainsString('عبّ الحقيبة بملابسك وادفع سعر ثابت يوفّر عليك، والقطع الزايدة بسعر رمزي', view('landing.land', $data)->render());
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
        $this->assertSame($title, $this->structuredData($html, 'WebPage')['name']);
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
            $t->string('status'); $t->string('type'); $t->integer('parent_id')->nullable();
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
                $this->withoutVite();
                $html = view('pages.single-service', $view + ['errors' => new \Illuminate\Support\ViewErrorBag])->render();
                $schema = $this->structuredData($html, 'Service');
                $this->assertSame('https://cleanstation.app/#organization', $schema['provider']['@id']);
                $this->assertStringContainsString('id="faq"', $html);
                $questions = $this->structuredData($html, 'FAQPage')['mainEntity'];
                $this->assertSame(array_column($view['serviceConfig']['faqs'], 'a'), array_column(array_column($questions, 'acceptedAnswer'), 'text'));
                $this->assertStringContainsString($duration, $view['serviceConfig']['faqs'][array_key_last($view['serviceConfig']['faqs'])]['a']);
            }
            $this->assertNull($controller->servicePost(Request::create('/en/services/shoe-care'), 'shoe-care')->getData()['serviceDuration']);
        } finally {
            $settingsCache->setValue(null, null);
        }
    }

    public function test_additional_service_migration_preserves_edits_and_loads_each_translation(): void
    {
        Schema::create('users', fn (Blueprint $t) => $t->id());
        $migrations = base_path('packages/core/pages/src/database/migrations/');
        foreach ([
            '2025_08_09_164635_create_pages_table',
            '2025_08_09_164915_create_sections_table',
            '2026_01_29_215026_add_order_to_sections_table',
            '2026_12_01_000002_add_service_content_managed_to_pages',
        ] as $file) {
            (require $migrations.$file.'.php')->up();
        }
        Schema::table('page_translations', function (Blueprint $t) {
            $t->string('meta_title')->nullable(); $t->text('meta_description')->nullable();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->softDeletes();
            $t->string('status'); $t->string('type'); $t->integer('parent_id')->nullable();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        $migration = require database_path('migrations/2026_12_08_000010_seed_additional_website_service_pages.php');
        $migration->up();
        $pageId = DB::table('pages')->where('slug', 'abayas')->value('id');
        DB::table('page_translations')->where('page_id', $pageId)->where('locale', 'en')->update([
            'title' => 'Edited Abaya Care', 'description' => '&lt;p&gt;Edited service description&lt;/p&gt;',
        ]);
        $migration->up();
        $this->assertDatabaseCount('pages', 4);
        $this->assertDatabaseCount('page_translations', 8);
        $this->assertDatabaseCount('sections', 8);
        $this->assertDatabaseCount('section_translations', 16);
        $controller = app(PageController::class);
        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach (['abayas', 'bedding-blankets', 'curtains'] as $slug) {
                $data = $controller->servicePost(Request::create('/'.$locale.'/services/'.$slug), $slug)->getData();
                $body = view('landing.sections.single-service', $data)->render();
                $this->assertSame(1, substr_count($body, '<h1'));
                $this->assertStringNotContainsString('<main', $body);
                $this->assertStringContainsString(e($data['serviceConfig']['headline']), $body);
                $this->assertNotEmpty($data['serviceConfig']['faqs']);
                if ($slug === 'abayas' && $locale === 'en') {
                    $this->assertStringContainsString('Edited Abaya Care', $body);
                    $this->assertStringContainsString('Edited service description', $body);
                    $this->assertStringNotContainsString('&lt;p&gt;', $body);
                }
            }
        }
        DB::table('pages')->where('id', $pageId)->update(['is_active' => false]);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $controller->servicePost(Request::create('/en/services/abayas'), 'abayas');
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

    public function test_old_home_links_and_blog_pagination_use_the_localized_root_and_listing(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        foreach (['ar', 'en'] as $locale) {
            $this->get("/$locale/home?utm_source=test")->assertStatus(301)->assertRedirect("/$locale?utm_source=test");
            $path = "/$locale/blogs";
            $posts = new \Illuminate\Pagination\LengthAwarePaginator([], 30, 9, 2, ['path' => $path]);
            $html = $posts->links('pagination::tailwind', ['firstPageUrl' => $posts->path()])->render();
            $this->assertStringContainsString('href="'.$path.'"', $html);
            $this->assertStringNotContainsString('?page=1"', $html);
            $this->assertStringContainsString('?page=3"', $html);
        }
    }

    public function test_sitemap_contains_bilingual_services_without_categories_or_fake_dates(): void
    {
        Schema::create('pages', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->boolean('is_active'); $t->softDeletes();
        });
        foreach (array_keys(WebsiteServicePages::additional()) as $slug) {
            DB::table('pages')->insert(['slug' => $slug, 'is_active' => $slug !== 'curtains']);
        }
        $xml = app(PageController::class)->siteMapPages()->getContent();
        $dom = new \DOMDocument;
        $this->assertTrue($dom->loadXML($xml));
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        foreach (WebsiteServicePages::SLUGS as $slug) {
            foreach (['ar', 'en'] as $locale) {
                $url = 'https://cleanstation.app/'.$locale.'/services/'.$slug;
                $this->assertSame($slug === 'curtains' ? 0 : 1, $xpath->query('//s:url[s:loc="'.$url.'"]')->length);
            }
        }
        $this->assertSame(0, $xpath->query('//s:lastmod')->length);
        $urls = array_map(fn ($node) => $node->textContent, iterator_to_array($xpath->query('//s:loc')));
        $this->assertSame(count($urls), count(array_unique($urls)));
    }

    public function test_sitemap_templates_compile_with_a_literal_xml_declaration(): void
    {
        foreach (['sitemap', 'sitemap-index'] as $view) {
            $source = file_get_contents(resource_path('views/'.$view.'.blade.php'));
            $compiled = app('blade.compiler')->compileString($source);
            $this->assertNotEmpty(token_get_all($compiled, TOKEN_PARSE));
        }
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
        $controller = app(PageController::class);
        DB::enableQueryLog(); DB::flushQueryLog();
        $response = $controller->siteMapBlog();
        $this->assertCount(2, DB::getQueryLog());
        $xml = $response->getContent();
        $this->assertStringContainsString('/ar/blogs/public-post', $xml);
        $this->assertStringNotContainsString('draft-post', $xml);
        $this->assertStringNotContainsString('future-post', $xml);
        $this->assertStringContainsString(Carbon::parse('2025-01-02 03:04:05')->toISOString(), $xml);
        $pages = $controller->siteMapPages()->getContent();
        $this->assertStringContainsString('/ar/services</loc>', $pages);
        $this->assertStringContainsString('/ar/privacy</loc>', $pages);
        $this->assertStringNotContainsString('/ar/faq</loc>', $pages);
        $this->assertStringNotContainsString('/ar/contact-us</loc>', $pages);
        $this->createDistrictSchema();
        config(['app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        foreach (['en', 'ar'] as $language) {
            $this->get('/sitemap.xml', ['Accept-Language' => $language])->assertOk()
                ->assertHeader('Content-Type', 'application/xml')
                ->assertSee('<sitemapindex', false)
                ->assertSee('/sitemap-pages.xml</loc>', false)
                ->assertSee('/sitemap-blog.xml</loc>', false)
                ->assertDontSee('/sitemap-districts.xml</loc>', false);
            $this->get('/sitemap-pages.xml', ['Accept-Language' => $language])->assertOk()
                ->assertSee('/ar/services</loc>', false)->assertSee('/en/services</loc>', false)
                ->assertSee('hreflang="x-default" href="https://cleanstation.app/ar/services"', false);
        }
        $this->get('/ar/sitemap.xml')->assertStatus(301)->assertRedirect('/sitemap.xml');
        $this->get('/en/sitemap.xml')->assertStatus(301)->assertRedirect('/sitemap.xml');
    }

    public function test_district_urls_only_include_covered_bilingual_districts(): void
    {
        $this->createDistrictSchema();
        Schema::create('pages', function (Blueprint $t) {
            $t->id(); $t->string('slug'); $t->string('image'); $t->boolean('is_active'); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('page_translations', function (Blueprint $t) {
            $t->id(); $t->foreignId('page_id'); $t->string('locale'); $t->string('title'); $t->text('description');
            $t->string('meta_title'); $t->string('meta_description');
        });
        (require database_path('migrations/2026_12_08_000012_seed_riyadh_district_pages.php'))->up();
        DB::table('cities')->insert([['id' => 2, 'status' => 'active'], ['id' => 13, 'status' => 'active']]);
        foreach ([
            [1, 2, 'active', 'حي الياسمين', 'Al Yasmin'],
            [2, 2, 'inactive', 'الملقا', 'Al Malqa'],
            [3, 13, 'active', 'النرجس', 'Al Narjis'],
            [4, 2, 'active', 'حطين', null],
        ] as [$id, $city, $status, $ar, $en]) {
            DB::table('districts')->insert(['id' => $id, 'city_id' => $city, 'status' => $status]);
            DB::table('district_translations')->insert(['district_id' => $id, 'locale' => 'ar', 'name' => $ar]);
            if ($en) {
                DB::table('district_translations')->insert(['district_id' => $id, 'locale' => 'en', 'name' => $en]);
            }
        }

        $controller = app(PageController::class);
        $xml = $controller->siteMapDistricts()->getContent();
        $this->assertStringContainsString('/ar/riyadh/al-yasmin</loc>', $xml);
        $this->assertStringContainsString('/en/riyadh/north-riyadh</loc>', $xml);
        foreach (['al-malqa', 'al-narjis', 'hittin'] as $slug) {
            $this->assertStringNotContainsString('/riyadh/'.$slug, $xml);
        }
        $this->assertArrayHasKey('al-yasmin', $controller->district('north-riyadh')->getData()['districtLinks']);
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        foreach (['ar' => 'الياسمين', 'en' => 'Al Yasmin'] as $locale => $area) {
            app()->setLocale($locale);
            $north = $controller->district('north-riyadh')->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
            $this->assertStringContainsString('/services/dry-cleaning#care-guide', $north);
            $this->assertStringNotContainsString('/services/abayas#care-guide', $north);
            $this->assertStringContainsString($locale === 'ar' ? 'موعد المناسبة' : 'event date', $north);
            $html = $controller->district('al-yasmin')->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
            $crumbs = $this->structuredData($html, 'BreadcrumbList')['itemListElement'];
            $this->assertCount(3, $crumbs);
            $this->assertSame($area, $crumbs[2]['name']);
            $this->assertStringContainsString('/services/shoe-care#pickup', $html);
            $this->assertStringContainsString('/services/carpet-upholstery-cleaning#rug-measurement', $html);
            $this->assertStringContainsString('/riyadh/north-riyadh', $crumbs[1]['item']);
            $this->assertStringContainsString('/services/wash-and-iron', $html);
            $this->assertStringContainsString($locale === 'ar' ? 'حي الياسمين بالرياض' : 'Al Yasmin, Riyadh', $html);
        }
        DB::table('pages')->insert(['slug' => 'abayas', 'is_active' => true, 'image' => '']);
        $north = $controller->district('north-riyadh')->with('errors', new \Illuminate\Support\ViewErrorBag)->render();
        $this->assertStringContainsString('/services/abayas#care-guide', $north);
        $this->assertStringNotContainsString('/services/abayas#care-guide', $html);
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        app()->setLocale('en');
        $id = DB::table('pages')->where('slug', 'riyadh/al-yasmin')->value('id');
        DB::table('page_translations')->where('page_id', $id)->where('locale', 'en')->update(['title' => 'Edited district title']);
        $this->assertSame('Edited district title', $controller->district('al-yasmin')->getData()['title']);
        DB::table('pages')->where('id', $id)->update(['is_active' => false]);
        $this->assertStringNotContainsString('/riyadh/', $controller->siteMapDistricts()->getContent());
        DB::table('pages')->where('id', $id)->update(['is_active' => true]);
        DB::table('cities')->where('id', 2)->update(['status' => 'inactive']);
        $this->assertStringNotContainsString('/riyadh/', $controller->siteMapDistricts()->getContent());
        $this->expectException(\Symfony\Component\HttpKernel\Exception\NotFoundHttpException::class);
        $controller->district('al-yasmin');
    }

    private function createDistrictSchema(): void
    {
        Schema::create('cities', function (Blueprint $t) {
            $t->id(); $t->string('status'); $t->softDeletes();
        });
        Schema::create('districts', function (Blueprint $t) {
            $t->id(); $t->foreignId('city_id'); $t->string('status'); $t->softDeletes();
        });
        Schema::create('district_translations', function (Blueprint $t) {
            $t->id(); $t->foreignId('district_id'); $t->string('locale'); $t->string('name');
        });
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

    public function test_rug_guide_links_are_scoped_to_the_carpet_article(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id(); $t->string('key'); $t->text('value')->nullable();
        });
        $blog = (object) ['title' => 'Guide', 'image' => null, 'formatted_content' => '<p>Original article</p>',
            'published_at' => null, 'updated_at' => null];
        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);
            $blog->slug = 'luxury-persian-carpet-cleaning-company';
            $render = fn () => view('pages.single-blog', ['blog' => $blog, 'errors' => new \Illuminate\Support\ViewErrorBag])->render();
            $html = $render();
            $this->assertStringContainsString('<p>Original article</p>', $html);
            $this->assertStringContainsString($locale === 'ar' ? '٦ أمتار مربعة' : '6 square metres', $html);
            $this->assertStringContainsString('/services/carpet-upholstery-cleaning#rug-measurement', $html);
            $blog->slug = 'other-guide';
            $this->assertStringNotContainsString('#rug-measurement', $render());
        }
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
            'blogIntroduction' => ['title' => 'Laundry articles', 'subtitle' => 'Laundry and garment care'],
            'posts' => collect(),
        ]);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $headings = $dom->getElementsByTagName('h1');
        $this->assertSame(1, $headings->length);
        $this->assertSame('Laundry articles', $headings->item(0)->textContent);
        $this->assertStringContainsString('Laundry and garment care', $html);
    }
}

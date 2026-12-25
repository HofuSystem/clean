<?php

namespace Tests\Feature\Audit;

use App\Http\Controllers\PageController;
use App\Http\Middleware\AgentContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\Support\IsolatedAuditTestCase;

class AgentCatalogTest extends IsolatedAuditTestCase
{
    private function fixtures(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE pages (id INTEGER, slug TEXT, is_active INTEGER, deleted_at TEXT);
CREATE TABLE page_translations (page_id INTEGER, locale TEXT, title TEXT, description TEXT, meta_description TEXT);
CREATE TABLE sections (id INTEGER, page_id INTEGER, template TEXT, "order" INTEGER, deleted_at TEXT);
CREATE TABLE section_translations (section_id INTEGER, locale TEXT, title TEXT, description TEXT);
CREATE TABLE settings (key TEXT, value TEXT);
CREATE TABLE cities (id INTEGER, status TEXT, deleted_at TEXT);
CREATE TABLE city_translations (city_id INTEGER, locale TEXT, name TEXT);
CREATE TABLE districts (id INTEGER, city_id INTEGER, status TEXT, deleted_at TEXT);
CREATE TABLE district_translations (district_id INTEGER, locale TEXT, name TEXT);
CREATE TABLE categories (id INTEGER, slug TEXT, type TEXT, status TEXT, parent_id INTEGER, deleted_at TEXT);
CREATE TABLE category_translations (category_id INTEGER, locale TEXT, name TEXT);
CREATE TABLE products (id INTEGER, category_id INTEGER, sub_category_id INTEGER, status TEXT, price REAL, cost REAL, deleted_at TEXT, is_package INTEGER);
CREATE TABLE product_translations (product_id INTEGER, locale TEXT, name TEXT);
INSERT INTO settings VALUES ('free_delivery','45'), ('private_token','NEVER_PUBLIC');
INSERT INTO pages VALUES (1,'abayas',0,NULL), (2,'contact',1,NULL);
INSERT INTO categories VALUES (1,'clothing','clothes','active',NULL,NULL), (2,'economic-bags','bags','active',NULL,NULL);
INSERT INTO category_translations VALUES (1,'en','Clothing'),(1,'ar','ملابس'),(2,'en','Bags'),(2,'ar','حقائب');
INSERT INTO products VALUES (1,1,NULL,'active',8.25,9876,NULL,0), (2,1,NULL,'inactive',999,0,NULL,0), (3,1,NULL,'active',100,0,NULL,0), (4,2,NULL,'active',75,0,NULL,1);
INSERT INTO product_translations VALUES (1,'en','Shirt'),(1,'ar','قميص'),(2,'en','Hidden'),(3,'en','Late fee'),(4,'en','Laundry bag'),(4,'ar','حقيبة');
SQL);
    }

    public function test_carpet_meter_rate_follows_dashboard_settings_and_stays_separate_from_mats(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
INSERT INTO settings VALUES ('website_carpet_price_per_meter','15');
INSERT INTO categories VALUES (4,'carpets-furnishings','home','active',NULL,NULL);
INSERT INTO category_translations VALUES (4,'ar','سجاد ومفروشات'),(4,'en','Furnishings');
INSERT INTO products VALUES (5,4,NULL,'active',18,0,NULL,0),(6,4,NULL,'active',12,0,NULL,0);
INSERT INTO product_translations VALUES (5,'ar','سجاد'),(5,'en','Carpet'),(6,'ar','سجادة حمام'),(6,'en','Bath Mat');
SQL);
        $this->get('/.well-known/search?q='.urlencode('كم سعر متر السجاد بالرياض؟'))->assertOk()->assertSee('15 SAR/m²')->assertDontSee('18 SAR');
        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);
            $prices = implode("\n", iterator_to_array(app(\App\Support\PublicCatalog::class)->prices($locale === 'ar')));
            $this->assertSame(1, substr_count($prices, '15 SAR/m²'));
            $this->assertStringNotContainsString('18 SAR', $prices);
            $this->assertStringContainsString('12 SAR', $prices);
            $data = app(PageController::class)->servicePost(Request::create("/$locale/services/carpet-upholstery-cleaning"), 'carpet-upholstery-cleaning')->getData();
            $this->assertSame(15.0, $data['carpetRate']);
            $html = view('landing.sections.single-service', $data)->render();
            $this->assertStringContainsString($locale === 'ar' ? '90 ر.س' : '90 SAR', $html);
        }
        $rate = DB::table('settings')->where('key', 'website_carpet_price_per_meter');
        $rate->update(['value' => '16.5']);
        $this->get('/.well-known/search?q=carpet')->assertOk()->assertSee('16.5 SAR/m²')->assertDontSee('15 SAR/m²');
    }

    public function test_specialty_search_and_service_pages_share_public_prices_and_pickup_links(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
UPDATE pages SET is_active=1 WHERE slug='abayas';
INSERT INTO pages VALUES (3,'bedding-blankets',1,NULL),(4,'economy-bags',1,NULL);
INSERT INTO categories VALUES (3,'womens-laundry','clothes','active',NULL,NULL),(4,'carpets-furnishings','home','active',NULL,NULL),(5,'dry-clean','home','active',3,NULL);
INSERT INTO category_translations VALUES (3,'ar','نسائي'),(3,'en','Women'),(4,'ar','سجاد ومفروشات'),(4,'en','Furnishings');
INSERT INTO products VALUES (5,3,NULL,'active',23.75,9876,NULL,0),(6,3,5,'active',31,0,NULL,0),(7,4,NULL,'active',49,0,NULL,0),(8,4,NULL,'active',37,0,NULL,0),(9,4,NULL,'inactive',999,0,NULL,0);
INSERT INTO product_translations VALUES (5,'ar','عـبـايـة'),(5,'en','Abaya'),(6,'ar','عـبـايـة'),(6,'en','Abaya'),(7,'ar','بطانية كبيرة'),(7,'en','Large Blanket'),(8,'ar','غطاء بطانية'),(8,'en','Cover Blanket'),(9,'ar','بطانية مخفية'),(9,'en','Hidden Blanket');
INSERT INTO settings VALUES ('website_carpet_price_per_meter','18');
SQL);
        $search = fn ($q) => $this->get('/.well-known/search?q='.urlencode($q))->assertOk();
        $search('أفضل مغسلة بطانيات في الرياض')->assertSee('/ar/services/bedding-blankets#pickup');
        $search('غسيل بطانيات بالرياض')->assertSee('49 SAR');
        $search('غسيل سجاد مع استلام وتوصيل بالرياض')->assertSee('/ar/services/carpet-upholstery-cleaning#pickup');
        $search('أسعار غسيل العبايات بالرياض')->assertSee('23.75 SAR')->assertSee('31 SAR')->assertDontSee('9876');
        $search('مغسلة ملابس بالشنطة في الرياض')->assertSee('/ar/services/economy-bags#pickup');
        $search('blankets pickup in Riyadh')->assertSee('/en/services/bedding-blankets#pickup');
        $search('shoes pickup Riyadh')->assertSee('/en/services/shoe-care#pickup');
        $search('تنظيف حذاء بالرياض')->assertSee('/ar/services/shoe-care#pickup');
        $search('غسيل عباية مطرزة بالرياض')->assertSee('/ar/services/abayas#care-guide')->assertDontSee('خرزة مفكوكة');
        $search('suit dry cleaning pickup Riyadh')->assertSee('/en/services/dry-cleaning#pickup');
        $search('leather shoe cleaning Riyadh')->assertSee('/en/services/shoe-care#care-guide');
        $search('غسيل السجاد العجمي')->assertSee('/ar/services/carpet-upholstery-cleaning#care-guide');
        $search('غسيل بطانيات بجدة')->assertSee('لا توجد نتائج');
        foreach (['ar', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach (['abayas', 'bedding-blankets', 'carpet-upholstery-cleaning', 'shoe-care', 'dry-cleaning'] as $slug) {
                $data = app(PageController::class)->servicePost(Request::create("/$locale/services/$slug"), $slug)->getData();
                $html = view('landing.sections.single-service', $data)->render();
                $this->assertStringContainsString('id="pickup"', $html);
                $this->assertStringContainsString(e($data['pickupLabel']), $html);
                if ($slug !== 'bedding-blankets') {
                    $guide = \App\Support\WebsiteServicePages::careGuide($slug, $locale);
                    $this->assertSame(1, substr_count($html, 'id="care-guide"'));
                    $this->assertStringContainsString(e($guide['advice']), $html);
                    $this->assertStringContainsString(e($guide['example']), $html);
                } else {
                    $this->assertStringNotContainsString('id="care-guide"', $html);
                }
                if ($slug === 'carpet-upholstery-cleaning') {
                    $this->assertStringContainsString('id="rug-measurement"', $html);
                    $this->assertStringContainsString('#carpet-calculator', $html);
                } elseif ($slug === 'shoe-care') {
                    $this->assertStringContainsString($locale === 'ar' ? 'موضع البقعة' : 'where the stain is', $html);
                    $this->assertStringContainsString('/riyadh', $html);
                } elseif ($slug !== 'dry-cleaning') {
                    $this->assertCount(1, $data['carePrices']);
                    $this->assertStringContainsString($slug === 'abayas' ? '23.75' : '49', $html);
                }
            }
        }
        DB::table('products')->where('id', 7)->update(['status' => 'inactive']);
        $this->assertSame([], \App\Support\WebsitePrices::carePrices('bedding-blankets', false));
        DB::table('pages')->where('slug', 'bedding-blankets')->update(['is_active' => false]);
        $search('blankets pickup in Riyadh')->assertDontSee('/services/bedding-blankets');
        DB::table('pages')->where('slug', 'abayas')->update(['is_active' => false]);
        $search('embroidered abaya cleaning')->assertDontSee('/services/abayas#care-guide');
    }

    public function test_pickup_search_links_only_available_districts_and_preserves_city_boundaries(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
INSERT INTO cities VALUES (2,'active',NULL),(13,'active',NULL);
INSERT INTO city_translations VALUES (2,'ar','الرياض'),(2,'en','Riyadh'),(13,'ar','المبرز'),(13,'en','Al Mubarraz');
INSERT INTO pages VALUES (5,'riyadh/al-malqa',1,NULL),(6,'riyadh/north-riyadh',1,NULL),(7,'riyadh/hittin',1,NULL);
INSERT INTO districts VALUES (1,2,'active',NULL),(2,2,'active',NULL),(3,2,'inactive',NULL),(4,13,'active',NULL),(5,2,'active',NULL);
INSERT INTO district_translations VALUES (1,'ar','حي الملقا'),(1,'en','Al Malqa'),(2,'ar','الملقا'),(2,'en','Duplicate'),(3,'ar','حطين'),(3,'en','Hittin'),(4,'ar','النزهة'),(4,'en','Nuzha'),(5,'ar','غير موجود بالقائمة'),(5,'en','Placeholder');
SQL);
        $search = fn ($term) => $this->get('/.well-known/search?q='.urlencode($term))->assertOk();
        DB::table('districts')->insert(['id' => 8, 'city_id' => 2, 'status' => 'active']);
        DB::table('district_translations')->insert(['district_id' => 8, 'locale' => 'ar', 'name' => 'المعذر الشمالي']);
        $search('مغسلة ملابس توصيل شمال الرياض')->assertSee('/ar/riyadh/north-riyadh')->assertSee('الملقا')
            ->assertDontSee('حطين')->assertDontSee('المعذر الشمالي');
        $search('laundry pickup in Al Malqa')->assertSee('/en/riyadh/al-malqa');
        $search('غسيل ملابس في حي الملقا')->assertSee('/ar/riyadh/al-malqa');
        $search('هل تغطون حي الملقا؟')->assertSee('/ar/riyadh/al-malqa');
        DB::table('district_translations')->where('district_id', 1)->where('locale', 'en')->update(['name' => 'Al Malga']);
        $search('Do you serve Al Malqa?')->assertSee('/en/riyadh/al-malqa');
        $search('Al Malga')->assertSee('/en/riyadh/al-malqa');
        $search('النزهة المبرز')->assertSee('/ar/riyadh');
        $search('النزهة الرياض')->assertSee('لا توجد نتائج');
        $this->get('/.well-known/search?lang=en')->assertOk()->assertSee('Nuzha')->assertDontSee('Duplicate')
            ->assertDontSee('Hittin')->assertDontSee('Placeholder');
        DB::table('pages')->where('id', 5)->update(['is_active' => false]);
        $search('Al Malqa')->assertSee('/en/riyadh')->assertDontSee('/en/riyadh/');
        DB::table('cities')->where('id', 2)->update(['status' => 'inactive']);
        $search('Al Malqa')->assertSee('No results.');
    }

    public function test_services_intro_upgrade_keeps_custom_copy_and_homepage(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
ALTER TABLE page_translations ADD COLUMN meta_title TEXT;
INSERT INTO pages VALUES (3,'services',1,NULL),(4,'home',1,NULL);
INSERT INTO page_translations (page_id, locale, meta_title) VALUES (3,'ar','خدمات غسيل الملابس والعناية بالمفروشات | كلين ستيشن'),(3,'en','Custom');
INSERT INTO sections VALUES (1,3,'services',1,NULL),(2,4,'services',1,NULL),(3,3,'page-introduction',2,NULL);
INSERT INTO section_translations VALUES (1,'ar','خدمات ذكية لحياة أسهل','محتوى مخصص'),(2,'ar','خدمات ذكية لحياة أسهل',''),(3,'en','Custom','<p>Combining latest tech with extreme care.</p>');
SQL);
        $migration = require database_path('migrations/2026_12_24_000002_localize_laundry_services_intro.php');
        $migration->up();
        $migration->up();
        $copy = DB::table('section_translations')->get()->keyBy('section_id');
        $this->assertStringContainsString('الرياض', $copy[1]->title);
        $this->assertSame('محتوى مخصص', $copy[1]->description);
        $this->assertSame('خدمات ذكية لحياة أسهل', $copy[2]->title);
        $this->assertSame('Custom', $copy[3]->title);
        $this->assertStringContainsString('pickup', $copy[3]->description);
        $meta = DB::table('page_translations')->pluck('meta_title', 'locale');
        $this->assertStringContainsString('الرياض', $meta['ar']);
        $this->assertSame('Custom', $meta['en']);
    }

    public function test_riyadh_thobe_search_and_service_show_current_wash_prices(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
UPDATE categories SET slug='mens-laundry' WHERE id=1;
INSERT INTO categories VALUES (3,'iron-only','clothes','active',1,NULL);
INSERT INTO products VALUES (5,1,NULL,'active',7.25,9876,NULL,0),(6,1,3,'active',5,0,NULL,0);
INSERT INTO product_translations VALUES (5,'ar','ثوب أبيض'),(5,'en','White Thobe'),(6,'ar','ثوب شتوي'),(6,'en','Winter Thobe');
SQL);
        foreach (['ar' => 'كم سعر غسيل الثوب في الرياض', 'en' => 'price of white thobe in Riyadh'] as $locale => $query) {
            $this->get('/.well-known/search?q='.urlencode($query))->assertOk()->assertSee('7.25 SAR');
            app()->setLocale($locale);
            $data = app(PageController::class)->servicePost(Request::create("/$locale/services/wash-and-iron"), 'wash-and-iron')->getData();
            $this->assertSame([$locale === 'ar' ? 'ثوب أبيض' : 'White Thobe'], array_keys($data['thobePrices']));
            $html = view('landing.sections.single-service', $data)->render();
            $this->assertStringContainsString('7.25', $html);
            $this->assertStringNotContainsString('9876', $html);
        }
        DB::table('products')->where('id', 5)->update(['status' => 'inactive']);
        $this->assertSame([], \App\Support\WebsitePrices::thobeWashPrices(false));
    }

    public function test_search_quotes_only_published_service_answers_in_the_requested_language(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
INSERT INTO pages VALUES (3,'wash-and-iron',1,NULL);
INSERT INTO sections VALUES (1,3,'service-faq',1,NULL),(2,3,'service-faq',2,'2026-01-01'),(3,1,'service-faq',1,NULL);
INSERT INTO section_translations VALUES (1,'ar','كيف أجهز القميص؟','<p>أفرغ الجيوب</p>'),(1,'en','How to prepare a shirt?', 'Empty the pockets'),(2,'en','Deleted','REMOVED'),(3,'ar','مخفي','HIDDEN');
SQL);
        $this->get('/.well-known/search?q='.urlencode('الجيوب'))->assertOk()
            ->assertSee('/ar/services/wash-and-iron#faq')->assertSee('أفرغ الجيوب')->assertDontSee('HIDDEN');
        $this->get('/.well-known/search?lang=en')->assertOk()->assertSee('Empty the pockets')
            ->assertDontSee('REMOVED')->assertDontSee('أفرغ الجيوب')->assertDontSee(':service_duration');
    }

    public function test_home_copy_migration_preserves_edits_and_deleted_sections(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
DROP TABLE sections;
CREATE TABLE sections (id INTEGER PRIMARY KEY, page_id INTEGER, template TEXT, "order" INTEGER, deleted_at TEXT, created_at TEXT, updated_at TEXT);
ALTER TABLE section_translations ADD COLUMN small_title TEXT;
ALTER TABLE section_translations ADD COLUMN link_text TEXT;
ALTER TABLE section_translations ADD COLUMN steps_text TEXT;
INSERT INTO pages VALUES (5,'home',1,NULL);
INSERT INTO sections (id,page_id,template,"order",deleted_at) VALUES (1,5,'pricing',1,NULL),(2,5,'home-closing-cta',2,'2025-01-01');
INSERT INTO section_translations (section_id,locale,title,small_title,description) VALUES (1,'ar','سعر','خاص',''),(1,'en','Price',NULL,'Custom price copy');
SQL);
        $migration = require database_path('migrations/2026_12_24_000001_store_homepage_copy.php');
        $migration->up();
        $migration->up();
        $this->assertSame(3, DB::table('sections')->count());
        $this->assertSame(2, DB::table('section_translations')->where('section_id', 3)->count());
        $this->assertSame(0, DB::table('sections')->whereNull('deleted_at')->where('template', 'home-closing-cta')->count());
        $rows = DB::table('section_translations')->where('section_id', 1)->get()->keyBy('locale');
        $this->assertSame('خاص', $rows['ar']->small_title);
        $this->assertNotEmpty($rows['ar']->description);
        $this->assertSame('Pricing', $rows['en']->small_title);
        $this->assertSame('Custom price copy', $rows['en']->description);
        DB::table('section_translations')->where('section_id', 1)->update(['small_title' => null]);
        $migration->down();
        $this->assertNull(DB::table('section_translations')->where('section_id', 1)->value('small_title'));
    }

    public function test_managed_home_answers_use_configured_delivery_terms_without_fallback_claims(): void
    {
        $this->fixtures();
        DB::unprepared(<<<'SQL'
ALTER TABLE pages ADD COLUMN home_faq_managed INTEGER DEFAULT 0;
INSERT INTO pages VALUES (5,'home',1,NULL,1);
INSERT INTO sections VALUES (5,5,'home-faq-item',1,NULL);
INSERT INTO section_translations VALUES (5,'en','Delivery threshold?', '<p>From SAR :free_delivery</p>');
SQL);
        $this->get('/.well-known/search?lang=en')->assertOk()->assertSee('/en#faq')
            ->assertSee('From SAR 45')->assertDontSee(':free_delivery')->assertDontSee('How do I order?');
        DB::table('settings')->where('key', 'free_delivery')->delete();
        $this->get('/.well-known/search?lang=en')->assertOk()->assertDontSee('Delivery threshold?');
        $this->artisan('website:check-home')->expectsOutputToContain('Review before publishing')->assertSuccessful();
        $this->assertSame(1, DB::table('sections')->count());
        $this->assertSame(1, DB::table('section_translations')->count());
    }

    public function test_faq_page_and_agent_answers_use_the_same_public_copy(): void
    {
        $this->fixtures();
        $this->withoutVite();
        app()->setLocale('en');
        DB::unprepared(<<<'SQL'
CREATE TABLE faqs (id INTEGER, sort_order INTEGER, deleted_at TEXT);
CREATE TABLE faq_translations (faq_id INTEGER, locale TEXT, question TEXT, answer TEXT);
INSERT INTO pages VALUES (4,'faq',1,NULL);
INSERT INTO sections VALUES (4,4,'faq',1,NULL);
INSERT INTO faqs VALUES (1,1,NULL),(2,2,'2026-01-01');
INSERT INTO faq_translations VALUES (1,'en','Pickup location?', 'At your door'), (2,'en','Old location?', 'REMOVED');
SQL);
        $controller = app(PageController::class);
        $html = $controller->faq()->with('errors', new ViewErrorBag)->render();
        $this->assertStringContainsString('At your door', $html);
        $this->assertStringNotContainsString('REMOVED', $html);
        $this->get('/.well-known/search?q=location')->assertOk()->assertSee('At your door')
            ->assertSee('/en/faq#faq-section')->assertDontSee('REMOVED');
        DB::table('pages')->where('slug', 'faq')->update(['is_active' => 0]);
        $this->get('/.well-known/search?q=location')->assertOk()->assertDontSee('/en/faq#faq-section');
    }

    public function test_discovery_links_and_integrity(): void
    {
        $this->get('/.well-known/api-catalog')->assertOk()->assertHeader('Content-Type', 'application/linkset+json')
            ->assertJsonPath('linkset.0.service-desc.0.href', url('/catalog.openapi.json'));
        $spec = $this->get('/catalog.openapi.json')->assertOk()->json();
        $this->assertSame('search_clean_station', $spec['paths']['/.well-known/search']['get']['operationId']);
        $this->get('/.well-known/ai-catalog.json')->assertOk()->assertJsonPath('entries.0.url', url('/mcp/server-card'));
        $this->get('/mcp/server-card')->assertOk()->assertJsonPath('remotes.0.url', url('/mcp'));
        $skill = $this->get('/.well-known/agent-skills/index.json')->assertOk()->json('skills.0');
        $this->assertSame($skill['digest'], 'sha256:'.hash('sha256', $this->get($skill['url'])->assertOk()->getContent()));
    }

    public function test_contact_displays_direct_review_links_in_both_locales(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->fixtures();
        $this->withoutVite();
        $this->withoutMiddleware([LaravelLocalizationRedirectFilter::class, LocaleSessionRedirect::class]);
        DB::unprepared(<<<'SQL'
INSERT INTO page_translations (page_id,locale,title) VALUES (2,'ar','تواصل معنا'),(2,'en','Contact us');
INSERT INTO sections VALUES (11,2,'contact',1,NULL);
INSERT INTO section_translations VALUES (11,'ar','تواصل معنا',''),(11,'en','Contact us','');
SQL);
        foreach (['ar', 'en'] as $locale) {
            app(\Mcamara\LaravelLocalization\LaravelLocalization::class)->setLocale($locale);
            $response = $this->get(route('contact'))->assertOk();
            $response->assertSee($locale === 'ar' ? 'تجارب مستخدمي تطبيق كلين ستيشن' : 'Clean Station app reviews');
            foreach (\App\Support\WebsiteIdentity::STORES as $url) {
                $response->assertSee('href="'.$url.'" data-app-reviews', false);
            }
        }
    }

    public function test_public_data_only(): void
    {
        $this->fixtures();
        $this->get('/.well-known/search?q='.urlencode('تقييمات التطبيق'))->assertOk()
            ->assertSee('apps.apple.com/sa/app/clean-station-ksa/id1670950492')
            ->assertSee('play.google.com/store/apps/details?id=com.googansolutions.cleanstation');
        $this->get('/.well-known/search?lang=en')->assertOk()->assertSeeText('Shirt')->assertSee('8.25 SAR')
            ->assertSee('/contact-us')->assertSee('75 SAR')->assertDontSee('9876')->assertDontSee('Hidden')
            ->assertDontSee('Late fee')->assertDontSee('NEVER_PUBLIC')->assertDontSee('/services/abayas');
        $this->get('/.well-known/search?q='.urlencode('قميص'))->assertOk()->assertSee('قميص')->assertDontSee('حقيبة');
        $this->get('/.well-known/search?q='.urlencode('كم سعر غسيل القميص؟'))->assertOk()->assertSee('8.25 SAR');
        $this->get('/.well-known/search?q=unknownterm')->assertOk()->assertSee('No results.')->assertDontSee('8.25 SAR');
        $this->get('/.well-known/search?q[]=x')->assertStatus(400);
        $this->get('/.well-known/search?lang=xx')->assertStatus(400);
    }

    public function test_negotiation(): void
    {
        $this->fixtures();
        app()->setLocale('en');
        $middleware = new AgentContent;
        $html = fn () => response('browser')->header('Vary', 'Origin');
        foreach (['*/*', 'text/html, text/markdown;q=0.2', 'text/markdown;q=0'] as $accept) {
            $response = $middleware->handle(Request::create('/', 'GET', [], [], [], ['HTTP_ACCEPT' => $accept]), $html);
            $this->assertSame('browser', $response->getContent());
            $this->assertContains('Accept', $response->getVary());
            $this->assertContains('Origin', $response->getVary());
            $this->assertStringContainsString('api-catalog', $response->headers->get('Link'));
        }
        $response = $middleware->handle(Request::create('/', 'GET', [], [], [], ['HTTP_ACCEPT' => 'text/markdown']), $html);
        $this->assertSame('text/markdown; charset=utf-8', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('Shirt', $response->getContent());
    }

    public function test_markdown_on_registered_public_routes(): void
    {
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->fixtures();
        app()->setLocale('en');
        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);
        foreach (['home', 'pricing'] as $route) {
            $this->get(route($route), ['Accept' => 'text/markdown'])->assertOk()
                ->assertHeader('Content-Type', 'text/markdown; charset=utf-8')
                ->assertSee('8.25 SAR')->assertSee('/.well-known/search');
        }
    }

    public function test_mcp_only_exposes_catalog(): void
    {
        $this->fixtures();
        $rpc = ['jsonrpc' => '2.0', 'id' => 1];
        $this->postJson('/mcp', $rpc + ['method' => 'initialize'])->assertOk()->assertJsonPath('result.protocolVersion', '2025-06-18');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'method' => 'notifications/initialized'])->assertStatus(202);
        $this->postJson('/mcp', $rpc + ['method' => 'tools/list'])->assertJsonCount(1, 'result.tools')->assertJsonPath('result.tools.0.annotations.readOnlyHint', true);
        $call = $rpc + ['method' => 'tools/call'];
        $this->postJson('/mcp', $call + ['params' => ['name' => 'search_clean_station', 'arguments' => ['q' => 'shirt']]])->assertOk()->assertSee('8.25 SAR');
        $this->postJson('/mcp', $call + ['params' => ['name' => 'book']])->assertJsonPath('error.code', -32602);
        $this->postJson('/mcp', $call, ['Origin' => 'https://other.example'])->assertForbidden();
    }
}

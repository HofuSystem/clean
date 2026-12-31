<?php

namespace Tests\Feature\Audit;

use App\Http\Middleware\NoIndexPrivatePages;
use App\Http\Middleware\RedirectLegacyUrls;
use App\Support\WebsiteFaqs;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Tests\Support\IsolatedAuditTestCase;

class PublicSearchTest extends IsolatedAuditTestCase
{
    public function test_retired_services_and_singular_blog_redirect_directly(): void
    {
        foreach ([
            'services/car-wash' => 'ar/services/wash-and-iron',
            'locations/riyadh/car-wash' => 'ar/services/wash-and-iron',
            'en/services/car-wash/' => 'en/services/wash-and-iron',
            'ar/services/home-cleaning' => 'ar/services/carpet-upholstery-cleaning',
            'en/locations/riyadh/house-cleaning' => 'en/services/carpet-upholstery-cleaning',
            'ar/blog' => 'ar/blogs',
            'en/blog' => 'en/blogs',
            'ar/blog/dry-cleaning-riyadh' => 'ar/services/dry-cleaning',
            'ar/blog/dry-cleaning-riyadh/' => 'ar/services/dry-cleaning',
            'en/blog/dry-cleaning-riyadh' => 'en/services/dry-cleaning',
            'blog/dry-cleaning-riyadh' => 'ar/services/dry-cleaning',
        ] as $from => $to) {
            $query = '?tag=a&tag=b%2Bc';
            $this->get("https://cleanstation.app/$from$query")->assertStatus(301)
                ->assertRedirect("https://cleanstation.app/$to$query");
        }

        $next = fn () => response('ok');
        $crm = Request::create('https://crm.cleanstation.app/services/car-wash');
        $this->assertSame(200, (new RedirectLegacyUrls)->handle($crm, $next)->getStatusCode());
        $this->assertSame('noindex, nofollow', (new NoIndexPrivatePages)->handle($crm, $next)->headers->get('X-Robots-Tag'));
    }

    public function test_dry_cleaning_seo_migration_updates_defaults_and_preserves_edits(): void
    {
        DB::statement('CREATE TABLE pages (id INTEGER PRIMARY KEY, slug TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE page_translations (id INTEGER PRIMARY KEY, page_id INTEGER, locale TEXT, meta_title TEXT, meta_description TEXT)');
        DB::table('pages')->insert(['id' => 1, 'slug' => 'dry-cleaning']);
        DB::table('page_translations')->insert([
            'page_id' => 1,
            'locale' => 'ar',
            'meta_title' => 'تنظيف جاف ودراي كلين في الرياض | كلين ستيشن',
            'meta_description' => 'خدمة دراي كلين في الرياض للأقمشة الحساسة والبدل والفساتين، مع معالجة مناسبة للحالة واستلام وتوصيل من الباب.',
        ]);

        $migration = require database_path('migrations/2026_12_31_120000_update_dry_cleaning_seo.php');
        $migration->up();

        $row = DB::table('page_translations')->where('page_id', 1)->where('locale', 'ar')->first();
        $this->assertSame('تنظيف جاف بالرياض من بابك | حقيبة 10 قطع بـ129 ريال — كلين ستيشن', $row->meta_title);
        $this->assertStringContainsString('حقيبة 10 قطع بـ129 ريال', $row->meta_description);
        $this->assertStringContainsString('توصيل مجاني للطلبات من 70 ريال', $row->meta_description);

        DB::table('page_translations')->where('page_id', 1)->where('locale', 'ar')->update([
            'meta_title' => 'Custom title',
            'meta_description' => 'Custom description',
        ]);
        $migration->up();

        $after = DB::table('page_translations')->where('page_id', 1)->where('locale', 'ar')->first();
        $this->assertSame('Custom title', $after->meta_title);
        $this->assertSame('Custom description', $after->meta_description);
    }

    public function test_dry_cleaning_service_page_displays_bag_pricing_and_blog_links(): void
    {
        DB::unprepared(<<<'SQL'
CREATE TABLE pages (id INTEGER PRIMARY KEY, slug TEXT, image TEXT, is_active INTEGER, service_content_managed INTEGER DEFAULT 0, deleted_at TEXT);
CREATE TABLE page_translations (id INTEGER PRIMARY KEY, page_id INTEGER, locale TEXT, title TEXT, description TEXT, meta_title TEXT, meta_description TEXT);
CREATE TABLE sections (id INTEGER PRIMARY KEY, page_id INTEGER, template TEXT, "order" INTEGER, deleted_at TEXT);
CREATE TABLE section_translations (id INTEGER PRIMARY KEY, section_id INTEGER, locale TEXT, title TEXT, description TEXT);
CREATE TABLE settings (id INTEGER PRIMARY KEY, key TEXT, value TEXT);
CREATE TABLE categories (id INTEGER PRIMARY KEY, slug TEXT, type TEXT, status TEXT, parent_id INTEGER, deleted_at TEXT);
CREATE TABLE category_translations (id INTEGER PRIMARY KEY, category_id INTEGER, locale TEXT, name TEXT);
CREATE TABLE products (id INTEGER PRIMARY KEY, category_id INTEGER, sub_category_id INTEGER, status TEXT, price REAL, cost REAL, is_package INTEGER, deleted_at TEXT);
CREATE TABLE product_translations (id INTEGER PRIMARY KEY, product_id INTEGER, locale TEXT, name TEXT, "desc" TEXT);
CREATE TABLE product_variants (id INTEGER PRIMARY KEY, product_id INTEGER, price REAL, pieces_count INTEGER, extra_piece_price REAL, status TEXT, sort_order INTEGER DEFAULT 0, deleted_at TEXT);
INSERT INTO settings (key, value) VALUES ('free_delivery', '70');
INSERT INTO pages (id, slug, image, is_active) VALUES (1, 'dry-cleaning', '', 1), (2, 'economy-bags', '', 1);
INSERT INTO page_translations (page_id, locale, title, description, meta_title, meta_description) VALUES (1, 'ar', '', '', '', '');
INSERT INTO categories (id, slug, type, status, parent_id) VALUES (1, 'economic-bags', 'bags', 'active', NULL);
INSERT INTO category_translations (category_id, locale, name) VALUES (1, 'ar', 'الحقائب الاقتصادية'), (1, 'en', 'Economy Bags');
INSERT INTO products (id, category_id, status, price, cost, is_package) VALUES (10, 1, 'active', 129, 0, 1), (11, 1, 'active', 75, 0, 1);
INSERT INTO product_translations (product_id, locale, name, "desc") VALUES
    (10, 'ar', 'حقيبة دراي كلين', 'مناسبة للبدل والأقمشة الحساسة'),
    (10, 'en', 'Dry Cleaning Bag', 'For suits and delicate fabrics'),
    (11, 'ar', 'حقيبة غسيل وكوي', 'ملابس يومية'),
    (11, 'en', 'Wash & Iron Bag', 'Daily wear');
INSERT INTO product_variants (id, product_id, price, pieces_count, extra_piece_price, status) VALUES (1, 10, 129, 10, 19, 'active');
SQL);

        app()->setLocale('ar');
        $data = app(\App\Http\Controllers\PageController::class)
            ->servicePost(Request::create('/ar/services/dry-cleaning'), 'dry-cleaning')
            ->getData();

        $this->assertSame('تنظيف جاف بالرياض من بابك | حقيبة 10 قطع بـ129 ريال — كلين ستيشن', $data['metaTitle']);
        $this->assertStringContainsString('129 ريال', $data['metaDescription']);

        $html = view('landing.sections.single-service', $data)->render();
        $this->assertStringContainsString('id="dry-clean-bag-pricing"', $html);
        $this->assertStringContainsString('10 قطعة', $html);
        $this->assertStringContainsString('129 ريال', $html);
        $this->assertStringContainsString('القطعة الإضافية 19 ريال', $html);
        $this->assertStringNotContainsString('حقيبة غسيل وكوي', $html);

        $blog = (object) ['title' => 'Guide', 'image' => null, 'formatted_content' => '<p>Body</p>',
            'published_at' => null, 'updated_at' => null, 'slug' => '5-reasons-to-choose-dry-cleaning'];
        $blogHtml = view('pages.single-blog', ['blog' => $blog, 'errors' => new \Illuminate\Support\ViewErrorBag])->render();
        $this->assertStringContainsString('تنظيف جاف بالرياض', $blogHtml);
        $this->assertStringContainsString('/services/dry-cleaning', $blogHtml);

        $blog->slug = 'other-article';
        $otherHtml = view('pages.single-blog', ['blog' => $blog, 'errors' => new \Illuminate\Support\ViewErrorBag])->render();
        $this->assertStringNotContainsString('/services/dry-cleaning', $otherHtml);

        $this->assertStringContainsString("route('services.single', ['slug' => 'dry-cleaning'])", file_get_contents(resource_path('views/landing/land.blade.php')));
        $this->assertStringContainsString('تنظيف جاف بالرياض', file_get_contents(resource_path('views/landing/land.blade.php')));
        $this->assertStringContainsString('تنظيف جاف بالرياض', file_get_contents(resource_path('views/landing/sections/blogs.blade.php')));
    }

    public function test_bilingual_content_update_is_repeatable_and_preserves_edits(): void
    {
        DB::statement('CREATE TABLE pages (id INTEGER PRIMARY KEY, slug TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE sections (id INTEGER PRIMARY KEY, page_id INTEGER, template TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE section_translations (section_id INTEGER, locale TEXT, title TEXT)');
        DB::statement('CREATE TABLE faqs (id INTEGER PRIMARY KEY, sort_order INTEGER, created_at TEXT, updated_at TEXT, deleted_at TEXT)');
        DB::statement('CREATE TABLE faq_translations (id INTEGER PRIMARY KEY, faq_id INTEGER, locale TEXT, question TEXT, answer TEXT)');
        DB::table('pages')->insert(['id' => 1, 'slug' => 'home']);
        DB::table('sections')->insert(['id' => 1, 'page_id' => 1, 'template' => 'page-introduction']);
        DB::table('section_translations')->insert([
            ['section_id' => 1, 'locale' => 'ar', 'title' => 'غسيلك علينا، ووقتك لك!'],
            ['section_id' => 1, 'locale' => 'en', 'title' => 'Your Laundry Is on Us, Your Time Is Yours!'],
        ]);
        $migration = require database_path('migrations/2026_12_29_000001_update_laundry_home_and_faq.php');
        $migration->up();
        $this->assertStringContainsString('Riyadh', DB::table('section_translations')->where('locale', 'en')->value('title'));
        DB::table('section_translations')->where('locale', 'en')->update(['title' => 'Edited']);
        $migration->up();
        $this->assertDatabaseHas('section_translations', ['title' => 'Edited']);
        $this->assertStringContainsString('الرياض', DB::table('section_translations')->where('locale', 'ar')->value('title'));
        foreach (['en' => 'Riyadh', 'ar' => 'الرياض'] as $locale => $city) {
            app()->setLocale($locale);
            $questions = WebsiteFaqs::questions();
            $this->assertCount(4, $questions);
            $this->assertStringContainsString($city, $questions[0]['q']);
        }
    }
}

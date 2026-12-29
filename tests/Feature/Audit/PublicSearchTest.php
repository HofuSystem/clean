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

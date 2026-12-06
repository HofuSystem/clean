<?php

namespace Tests\Feature\Audit;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class GiftCollectionContentTest extends IsolatedAuditTestCase
{
    public function test_each_card_uses_its_own_image_and_editable_text(): void
    {
        $blade = file_get_contents(resource_path('views/landing/gifts.blade.php'));
        $start = strpos($blade, "@if(\$page?->gift_collections_managed)");
        $end = strpos($blade, '<p class="inapp">', $start);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $view = substr($blade, $start, $end - $start);
        $card = static function (string $template, string $title, string $image) {
            return new class($template, $title, $image) {
                public function __construct(public string $template, private string $title, public array|string|null $images_urls) {}
                public function translate(string $locale): object { return (object) ['title' => $this->title, 'small_title' => 'شارة', 'description' => 'وصف البطاقة']; }
            };
        };
        $page = (object) ['gift_collections_managed' => true, 'sections' => collect([
            $card('gifts-collection-bouquet', 'باقات', 'https://example.test/card-one.png'),
            $card('gifts-collection-vase', 'فازات', 'https://example.test/card-two.png'),
            $card('gift-collection-item', 'إضافية', 'https://example.test/extra.png'),
        ])];

        $html = Blade::render($view, [
            'page' => $page, 'lang' => 'ar', 'isRtl' => true,
            'collectionImages' => ['https://example.test/gallery-one.png', 'https://example.test/gallery-two.png'],
            'localGiftFallback' => 'https://example.test/fallback.png',
            'copyFor' => fn () => null,
        ]);
        $this->assertStringContainsString('https://example.test/card-one.png', $html);
        $this->assertStringContainsString('https://example.test/card-two.png', $html);
        $this->assertStringContainsString('https://example.test/extra.png', $html);
        $this->assertStringNotContainsString('https://example.test/gallery-one.png', $html);
        $this->assertStringContainsString('وصف البطاقة', $html);
    }

    public function test_migration_preserves_displayed_and_existing_card_images(): void
    {
        Schema::create('pages', function (Blueprint $table): void { $table->id(); $table->string('slug'); $table->boolean('gift_collections_managed'); $table->softDeletes(); });
        Schema::create('sections', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('page_id'); $table->string('template'); $table->string('images')->nullable(); $table->softDeletes(); });
        DB::table('pages')->insert(['id' => 1, 'slug' => 'gifts', 'gift_collections_managed' => true]);
        DB::table('sections')->insert([
            ['id' => 1, 'page_id' => 1, 'template' => 'gifts-collections', 'images' => 'gallery/one.webp,gallery/two.webp'],
            ['id' => 2, 'page_id' => 1, 'template' => 'gifts-collection-bouquet', 'images' => 'gallery/old.webp'],
            ['id' => 3, 'page_id' => 1, 'template' => 'gifts-collection-vase', 'images' => null],
        ]);
        $migration = require base_path('packages/core/pages/src/database/migrations/2026_12_05_000021_assign_gift_collection_images_to_cards.php');
        $migration->up();
        $migration->up();

        $this->assertSame('gallery/one.webp,gallery/old.webp', DB::table('sections')->where('id', 2)->value('images'));
        $this->assertSame('gallery/two.webp', DB::table('sections')->where('id', 3)->value('images'));
        $this->assertSame('gallery/one.webp,gallery/two.webp', DB::table('sections')->where('id', 1)->value('images'));
    }

    public function test_gift_editor_exposes_fields_for_every_gift_item(): void
    {
        $sections = \Core\Settings\Helpers\ToolHelper::sectionsData();
        foreach (['gifts-collection-bouquet', 'gifts-collection-vase', 'gift-collection-item'] as $template) {
            $this->assertSame(['title', 'small_title', 'description', 'image'], $sections[$template]['has']);
        }
        $this->assertNotContains('image', $sections['gifts-collections']['has']);
        foreach (['gifts-occasions', 'gifts-benefits', 'gifts-steps', 'gifts-faq', 'gifts-cta'] as $template) {
            $this->assertSame(['title', 'description'], $sections[$template]['has']);
        }
        $this->assertSame(['title', 'small_title', 'description', 'image'], $sections['gifts-hero']['has']);
        $this->assertSame(['title', 'small_title', 'description'], $sections['gifts-collections']['has']);
        foreach (['gift-occasion-item', 'gift-slot-item', 'gift-step-item', 'gift-faq-item', 'gift-benefit-item', 'gift-delivery-item'] as $template) {
            $this->assertContains('title', $sections[$template]['has']);
        }
    }

    public function test_migration_populates_only_missing_original_card_copy(): void
    {
        Schema::create('pages', function (Blueprint $table): void { $table->id(); $table->string('slug'); $table->softDeletes(); });
        Schema::create('sections', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('page_id'); $table->string('template'); $table->softDeletes(); });
        Schema::create('section_translations', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('section_id'); $table->string('locale'); $table->string('small_title')->nullable(); $table->text('description')->nullable(); });
        DB::table('pages')->insert(['id' => 1, 'slug' => 'gifts']);
        DB::table('sections')->insert(['id' => 1, 'page_id' => 1, 'template' => 'gifts-collection-bouquet']);
        DB::table('section_translations')->insert(['section_id' => 1, 'locale' => 'ar', 'small_title' => '', 'description' => 'وصف مخصص']);

        $migration = require base_path('packages/core/pages/src/database/migrations/2026_12_05_000020_initialize_gift_collection_copy.php');
        $migration->up();
        $copy = DB::table('section_translations')->first();
        $this->assertSame('طبيعية وساحرة', $copy->small_title);
        $this->assertSame('وصف مخصص', $copy->description);
    }
}

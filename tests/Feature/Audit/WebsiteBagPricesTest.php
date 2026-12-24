<?php

namespace Tests\Feature\Audit;

use App\Support\WebsiteBagPrices;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Blade;
use Tests\Support\IsolatedAuditTestCase;

class WebsiteBagPricesTest extends IsolatedAuditTestCase
{
    public function test_active_bag_variants_supply_their_own_price_capacity_and_extra_piece_price(): void
    {
        app()->setLocale('ar');
        Schema::create('categories', function (Blueprint $table): void {
            $table->id(); $table->string('slug'); $table->string('status');
            $table->unsignedBigInteger('parent_id')->nullable(); $table->softDeletes();
        });
        Schema::create('products', function (Blueprint $table): void {
            $table->id(); $table->string('status'); $table->decimal('price', 10, 2)->nullable(); $table->softDeletes();
            $table->unsignedBigInteger('category_id')->nullable(); $table->boolean('is_package')->default(false);
        });
        Schema::create('product_translations', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('product_id'); $table->string('locale');
            $table->string('name'); $table->text('desc')->nullable();
        });
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id(); $table->unsignedBigInteger('product_id'); $table->unsignedInteger('quantity');
        });
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id(); $table->integer('product_id'); $table->integer('pieces_count')->nullable();
            $table->decimal('price', 10, 2); $table->decimal('extra_piece_price', 10, 2)->nullable();
            $table->string('status'); $table->integer('sort_order'); $table->softDeletes();
        });
        DB::table('categories')->insert(['id' => 1, 'status' => 'active', 'slug' => 'economic-bags']);
        DB::table('products')->insert([
            ['id' => 22, 'status' => 'active', 'price' => 99, 'category_id' => 1, 'is_package' => true],
            ['id' => 23, 'status' => 'inactive', 'price' => 79, 'category_id' => 1, 'is_package' => true],
            ['id' => 221, 'status' => 'active', 'price' => 109, 'category_id' => 1, 'is_package' => true],
            ['id' => 310, 'status' => 'active', 'price' => 9, 'category_id' => 1, 'is_package' => false],
            ['id' => 329, 'status' => 'active', 'price' => 0, 'category_id' => 1, 'is_package' => false],
        ]);
        DB::table('product_translations')->insert([
            ['product_id' => 22, 'locale' => 'ar', 'name' => 'حقيبة الغسيل', 'desc' => 'غسيل وكوي - 9 ريال لكل قطعة إضافية'],
            ['product_id' => 221, 'locale' => 'ar', 'name' => 'حقيبة الطي - 25 قطعة', 'desc' => 'غسيل وطي'],
        ]);
        DB::table('order_items')->insert([['product_id' => 22, 'quantity' => 5], ['product_id' => 221, 'quantity' => 2]]);
        DB::table('product_variants')->insert([
            ['id' => 1, 'product_id' => 22, 'pieces_count' => 25, 'price' => 149.5, 'extra_piece_price' => 6.25, 'status' => 'active', 'sort_order' => 2, 'deleted_at' => null],
            ['id' => 2, 'product_id' => 22, 'pieces_count' => 10, 'price' => 60, 'extra_piece_price' => null, 'status' => 'active', 'sort_order' => 1, 'deleted_at' => null],
            ['id' => 3, 'product_id' => 22, 'pieces_count' => 50, 'price' => 200, 'extra_piece_price' => 3, 'status' => 'not-active', 'sort_order' => 0, 'deleted_at' => null],
        ]);
        $catalog = WebsiteBagPrices::catalog();
        $this->assertSame([22, 221], $catalog['bags']->modelKeys());
        $this->assertSame(22, $catalog['mostOrderedBagId']);
        $legacy = $catalog['extraPrices'];
        $this->assertArrayNotHasKey(22, $legacy);
        $options = WebsiteBagPrices::options($catalog['bags']->first(), $legacy);
        $this->assertCount(2, $options);
        $this->assertSame(10, $options[0]['pieces_count']);
        $this->assertEquals(60, $options[0]['price']);
        $this->assertNull($options[0]['extra_piece_price']);
        $this->assertSame(25, $options[1]['pieces_count']);
        $this->assertEquals(149.5, $options[1]['price']);
        $this->assertEquals(6.25, $options[1]['extra_piece_price']);

        $source = file_get_contents(resource_path('views/landing/land.blade.php'));
        $start = strpos($source, '<!-- Dynamic Bags from Backend -->');
        $end = strpos($source, '<!-- Dynamic Per-Piece Table', $start);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $home = Blade::render(substr($source, $start, $end - $start), $catalog + ['isRtl' => true, 'lang' => 'ar']);

        $source = file_get_contents(resource_path('views/landing/sections/pricing.blade.php'));
        $start = strpos($source, '<div class="mb-10 w-full">');
        $end = strpos($source, '<!-- Extra items add-on -->', $start);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $pricing = Blade::render(substr($source, $start, $end - $start), $catalog + ['isRtl' => true]);
        $service = view('landing.sections.single-service', $catalog + [
            'slug' => 'economy-bags', 'category' => null, 'freeDeliveryMin' => null,
            'serviceConfig' => \App\Support\WebsiteServicePages::additional()['economy-bags']['ar'],
        ])->render();
        foreach ([$home, $pricing, $service] as $html) {
            $this->assertSame(1, preg_match('/<h3[^>]*>حقيبة الغسيل<\/h3>/u', $html));
            $this->assertSame(1, substr_count($html, 'الأكثر طلباً'));
            $this->assertSame(1, substr_count($html, 'role="tablist"'));
            $this->assertSame(2, substr_count($html, 'role="tab"'));
            $this->assertStringContainsString('aria-selected="true" tabindex="0"', $html);
            $this->assertStringContainsString('aria-selected="false" tabindex="-1"', $html);
            $this->assertMatchesRegularExpression('/role="tabpanel"[^>]+-option-1"[^>]+\shidden/u', $html);
            $this->assertStringContainsString('149.5', $html);
            $this->assertStringContainsString('6.25', $html);
            $this->assertStringContainsString('10 قطعة', $html);
            $this->assertStringContainsString('القطعة الإضافية 0 ريال', $html);
            $this->assertStringNotContainsString('50 قطعة', $html);
        }
        $this->assertStringContainsString('غسيل وكوي', $pricing);
        $this->assertStringNotContainsString('9 ريال لكل قطعة إضافية', $pricing);
    }

    public function test_extra_prices_use_active_products_and_never_invent_missing_values(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
            $table->decimal('price', 10, 2)->nullable();
            $table->softDeletes();
        });
        DB::table('products')->insert([
            ['id' => 310, 'status' => 'active', 'price' => 5.75, 'deleted_at' => null],
            ['id' => 323, 'status' => 'active', 'price' => 0, 'deleted_at' => null],
            ['id' => 329, 'status' => 'inactive', 'price' => 12, 'deleted_at' => null],
            ['id' => 409, 'status' => 'active', 'price' => 19, 'deleted_at' => now()],
        ]);

        $prices = WebsiteBagPrices::extraPrices();
        $this->assertEquals(5.75, $prices[22]);
        $this->assertEquals(0, $prices[23]);
        $this->assertArrayNotHasKey(221, $prices);
        $this->assertArrayNotHasKey(318, $prices);
        DB::table('products')->where('id', 310)->update(['price' => null]);
        $this->assertArrayNotHasKey(22, WebsiteBagPrices::extraPrices());
    }

    public function test_carpet_calculator_requires_an_explicit_valid_rate(): void
    {
        $source = file_get_contents(resource_path('views/landing/sections/pricing.blade.php'));
        $start = strpos($source, "                @if(\$carpetPrice !== null");
        $end = strpos($source, "                @if(\$category->slug == 'economic-bags')", $start);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $fragment = substr($source, $start, $end - $start);
        $priceLine = collect(explode("\n", $source))->first(fn ($line) => str_contains($line, '$carpetPrice ='));
        $template = '@php '.$priceLine.' @endphp'.$fragment;
        $base = [
            'category' => (object) ['slug' => 'carpets-furnishings', 'name' => 'Carpets'],
            'isRtl' => false, 'carpetDuration' => '4 days', 'carpetCopy' => null,
            'formatAmount' => fn ($value) => (string) $value,
        ];

        $this->assertStringNotContainsString('carpetLength', Blade::render($template, $base + ['settings' => []]));
        $html = Blade::render($template, $base + ['settings' => ['website_carpet_price_per_meter' => '15']]);
        $this->assertStringContainsString('15 SAR / m²', $html);
        $this->assertMatchesRegularExpression('/id="carpetPriceText"[^>]*>\s*90\s/', $html);
        $this->assertStringContainsString('carpetLength', Blade::render($template, $base + ['settings' => ['website_carpet_price_per_meter' => '0']]));
        $this->assertStringNotContainsString('carpetLength', Blade::render($template, $base + ['settings' => ['website_carpet_price_per_meter' => '-1']]));
    }
}

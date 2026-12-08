<?php

namespace Tests\Feature\Audit;

use App\Support\WebsiteBagPrices;
use Core\Products\Models\Product;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Blade;
use Tests\Support\IsolatedAuditTestCase;

class WebsiteBagPricesTest extends IsolatedAuditTestCase
{
    public function test_active_bag_variants_supply_their_own_price_capacity_and_extra_piece_price(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->id(); $table->string('status'); $table->decimal('price', 10, 2)->nullable(); $table->softDeletes();
        });
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id(); $table->integer('product_id'); $table->integer('pieces_count')->nullable();
            $table->decimal('price', 10, 2); $table->decimal('extra_piece_price', 10, 2)->nullable();
            $table->string('status'); $table->integer('sort_order'); $table->softDeletes();
        });
        DB::table('products')->insert([
            ['id' => 22, 'status' => 'active', 'price' => 99, 'deleted_at' => null],
            ['id' => 310, 'status' => 'active', 'price' => 9, 'deleted_at' => null],
        ]);
        DB::table('product_variants')->insert([
            ['id' => 1, 'product_id' => 22, 'pieces_count' => 25, 'price' => 149.5, 'extra_piece_price' => 6.25, 'status' => 'active', 'sort_order' => 2, 'deleted_at' => null],
            ['id' => 2, 'product_id' => 22, 'pieces_count' => 10, 'price' => 60, 'extra_piece_price' => null, 'status' => 'active', 'sort_order' => 1, 'deleted_at' => null],
            ['id' => 3, 'product_id' => 22, 'pieces_count' => 50, 'price' => 200, 'extra_piece_price' => 3, 'status' => 'not-active', 'sort_order' => 0, 'deleted_at' => null],
        ]);
        $bag = Product::with(['variants' => fn ($q) => $q->where('status', 'active')])->findOrFail(22);
        $legacy = WebsiteBagPrices::extraPrices();
        $this->assertArrayNotHasKey(22, $legacy);
        $options = WebsiteBagPrices::options($bag, $legacy);
        $this->assertCount(2, $options);
        $this->assertSame(10, $options[0]['pieces_count']);
        $this->assertEquals(60, $options[0]['price']);
        $this->assertNull($options[0]['extra_piece_price']);
        $this->assertSame(25, $options[1]['pieces_count']);
        $this->assertEquals(149.5, $options[1]['price']);
        $this->assertEquals(6.25, $options[1]['extra_piece_price']);

        $translation = (new \Core\Products\Models\ProductTranslation())->forceFill(['locale' => 'ar', 'name' => 'حقيبة الغسيل']);
        $bag->setRelation('translations', collect([$translation]));
        $source = file_get_contents(resource_path('views/landing/land.blade.php'));
        $start = strpos($source, '<div class="bags">');
        $end = strpos($source, '<!-- Dynamic Per-Piece Table', $start);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $html = Blade::render(substr($source, $start, $end - $start), [
            'bags' => collect([$bag]), 'lang' => 'ar', 'isRtl' => true,
            'extraPrices' => $legacy, 'mostOrderedBagId' => null,
        ]);
        $this->assertStringContainsString('149.5', $html);
        $this->assertStringContainsString('6.25', $html);
        $this->assertStringContainsString('10 قطعة', $html);
        $this->assertStringNotContainsString('200', $html);

        app()->setLocale('ar');
        $bag->is_package = true;
        $source = file_get_contents(resource_path('views/landing/sections/pricing.blade.php'));
        $start = strpos($source, '<div class="mb-10 w-full">');
        $end = strpos($source, '<!-- Extra items add-on -->', $start);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $html = Blade::render(substr($source, $start, $end - $start), [
            'category' => (object) ['products' => collect([$bag])], 'isRtl' => true,
            'extraBagPrices' => $legacy, 'formatAmount' => fn ($value) => (string) $value,
        ]);
        $this->assertStringContainsString('149.5', $html);
        $this->assertStringContainsString('6.25', $html);
        $this->assertStringContainsString('10 قطعة', $html);
        $this->assertStringNotContainsString('>200 <span', $html);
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
        $this->assertStringContainsString('carpetLength', Blade::render($template, $base + ['settings' => ['website_carpet_price_per_meter' => '0']]));
        $this->assertStringNotContainsString('carpetLength', Blade::render($template, $base + ['settings' => ['website_carpet_price_per_meter' => '-1']]));
    }
}

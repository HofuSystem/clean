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

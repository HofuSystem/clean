<?php

namespace Tests\Feature\Audit;

use Core\Orders\Services\DeliveryPriceResolver;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class DeliveryPriceResolverTest extends IsolatedAuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('delivery_prices', function (Blueprint $table): void {
            $table->id();
            $table->integer('category_id')->nullable();
            $table->integer('city_id')->nullable();
            $table->integer('district_id')->nullable();
            $table->decimal('price', 10, 2);
            $table->decimal('free_delivery', 10, 2)->nullable();
            $table->softDeletes();
        });
        DB::table('delivery_prices')->insert([
            ['id' => 1, 'category_id' => null, 'city_id' => null, 'district_id' => null, 'price' => 5, 'free_delivery' => 80, 'deleted_at' => null],
            ['id' => 2, 'category_id' => 8, 'city_id' => 3, 'district_id' => 12, 'price' => 12, 'free_delivery' => 120, 'deleted_at' => null],
            ['id' => 3, 'category_id' => 8, 'city_id' => 3, 'district_id' => 99, 'price' => 50, 'free_delivery' => 200, 'deleted_at' => null],
            ['id' => 4, 'category_id' => 8, 'city_id' => 3, 'district_id' => 12, 'price' => 60, 'free_delivery' => 200, 'deleted_at' => now()],
        ]);
    }

    public function test_numeric_strings_match_the_same_area_rule_as_integer_ids(): void
    {
        $resolver = app(DeliveryPriceResolver::class);
        $integer = $resolver->find(8, 3, 12);
        $string = $resolver->find('8', '3', '12');
        $this->assertSame(2, $integer->id);
        $this->assertSame($integer->id, $string->id);
        $this->assertEquals(12, $string->price);
        $this->assertEquals(120, $string->free_delivery);
    }

    public function test_array_categories_and_unspecified_ids_preserve_existing_matching_rules(): void
    {
        $resolver = app(DeliveryPriceResolver::class);
        $this->assertSame(2, $resolver->find([7, 8], 3, 12)->id);
        $this->assertSame(1, $resolver->find(null, null, null)->id);
        $this->assertSame(1, $resolver->find('invalid', '3', '12')->id);
    }

    public function test_area_threshold_falls_back_to_global_only_when_null(): void
    {
        $resolver = app(DeliveryPriceResolver::class);
        $rule = $resolver->find(8, 3, 12);
        $this->assertEquals(12, $resolver->charge($rule, 119, 80, 5));
        $this->assertEquals(0, $resolver->charge($rule, 120, 80, 5));
        $rule->free_delivery = null;
        $this->assertEquals(12, $resolver->charge($rule, 79, 80, 5));
        $this->assertEquals(0, $resolver->charge($rule, 80, 80, 5));
        $this->assertEquals(12, $resolver->charge($rule, 80, null, 5));
        $this->assertEquals(12, $resolver->charge($rule, null, 80, 5));
        $this->assertEquals(12, $resolver->charge($rule, 80, -1, 5));
        $rule->free_delivery = 0;
        $this->assertEquals(0, $resolver->charge($rule, 0, 80, 5));
        $this->assertEquals(5, $resolver->charge(null, 79, 80, 5));
    }
}

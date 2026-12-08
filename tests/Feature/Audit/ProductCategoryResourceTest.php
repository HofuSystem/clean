<?php

namespace Tests\Feature\Audit;

use Core\Products\DataResources\Api\SimpleProductResource;
use Core\Products\Models\Product;
use Core\Products\Models\ProductTranslation;
use Core\Settings\Services\SettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class ProductCategoryResourceTest extends IsolatedAuditTestCase
{
    public function test_product_response_exposes_category_identifier_without_changing_existing_price(): void
    {
        Schema::create('settings', function (Blueprint $t): void { $t->id(); $t->string('key'); $t->text('value')->nullable(); });
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        $product = new Product(['id' => 42, 'category_id' => 7, 'price' => 12, 'cost' => 5, 'quantity' => 3, 'points' => 1]);
        $product->id = 42;
        $ar = new ProductTranslation(['name' => 'منتج', 'desc' => '']); $ar->locale = 'ar';
        $en = new ProductTranslation(['name' => 'Product', 'desc' => '']); $en->locale = 'en';
        $product->setRelation('translations', collect([$ar, $en]));
        foreach (['prices', 'productSettings', 'favers', 'variants'] as $relation) $product->setRelation($relation, collect());
        $product->setRelation('category', null);
        $product->setRelation('subCategory', null);
        $data = (new SimpleProductResource($product))->toArray(Request::create('/api/products'));
        $this->assertSame(42, $data['id']);
        $this->assertSame(7, $data['category_id']);
        $this->assertEquals(12, $data['price']);
        $product->category_id = null;
        $this->assertNull((new SimpleProductResource($product))->toArray(Request::create('/api/products'))['category_id']);
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
    }
}

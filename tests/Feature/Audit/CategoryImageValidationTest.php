<?php

namespace Tests\Feature\Audit;

use Core\Categories\Controllers\Dashboard\CategoriesController;
use Core\Categories\Requests\CategoriesRequest;
use Core\Categories\Services\CategoriesService;
use Core\Categories\Services\CategorySettingsService;
use Core\Info\Services\CitiesService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Mockery;
use RuntimeException;
use Tests\Support\IsolatedAuditTestCase;

class CategoryImageValidationTest extends IsolatedAuditTestCase
{
    public function test_category_and_nested_subcategory_images_are_required(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('slug');
        });
        app()->setLocale('ar');
        $request = new CategoriesRequest();
        $data = [
            'slug' => 'test-category',
            'type' => 'clothes',
            'translations' => ['ar' => ['name' => 'تصنيف'], 'en' => ['name' => 'Category']],
        ];
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $this->assertTrue($validator->fails());
        $this->assertSame('يرجى اختيار صورة للتصنيف.', $validator->errors()->first('image'));

        $data['image'] = 'categories/example.png';
        $this->assertTrue(Validator::make($data, $request->rules(), $request->messages())->passes());
        $data['image'] = str_repeat('a', 256);
        $this->assertTrue(Validator::make($data, $request->rules(), $request->messages())->fails());
        $data['image'] = 'categories/example.png';
        $data['sub_categories'] = [[
            'type' => 'clothes',
            'translations' => ['ar' => ['name' => 'فرعي'], 'en' => ['name' => 'Subcategory']],
        ]];
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $this->assertTrue($validator->fails());
        $this->assertSame('يرجى اختيار صورة لكل تصنيف فرعي.', $validator->errors()->first('sub_categories.0.image'));
        $data['sub_categories'][0]['image'] = 'categories/sub.png';
        $this->assertTrue(Validator::make($data, $request->rules(), $request->messages())->passes());
        app()->setLocale('en');
        unset($data['image']);
        $validator = Validator::make($data, $request->rules(), $request->messages());
        $this->assertSame('Please select a category image.', $validator->errors()->first('image'));
    }

    public function test_unexpected_save_error_does_not_return_exception_details(): void
    {
        $service = Mockery::mock(CategoriesService::class);
        $service->shouldReceive('storeOrUpdate')->once()->andThrow(new RuntimeException('internal SQL marker'));
        $controller = new CategoriesController(
            $service,
            Mockery::mock(CitiesService::class),
            Mockery::mock(CategorySettingsService::class),
        );
        $request = CategoriesRequest::create('/ar/admin/sub-categories/create', 'POST');
        $response = $controller->storeOrUpdate($request);

        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringNotContainsString('internal SQL marker', $response->getContent());
    }
}

<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Testimonial;
use Core\Pages\Services\TestimonialsService;
use Core\Pages\Requests\TestimonialsRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PageTestimonialEditorTest extends IsolatedAuditTestCase
{
    public function test_editor_reads_and_updates_existing_review_and_keeps_its_image(): void
    {
        config(['activitylog.enabled' => false]);
        Schema::create('testimonials', function (Blueprint $table): void { $table->id(); $table->string('avatar')->nullable(); $table->integer('rating')->nullable(); $table->boolean('is_active')->nullable(); $table->timestamps(); $table->softDeletes(); });
        Schema::create('testimonial_translations', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('testimonial_id'); $table->string('locale'); $table->string('name'); $table->string('title')->nullable(); $table->string('location')->nullable(); $table->text('body')->nullable(); });
        $user = new class extends \Illuminate\Foundation\Auth\User { public function can($abilities, $arguments = []): bool { return true; } };
        $guard = Mockery::mock(); $guard->shouldReceive('user')->andReturn($user); $guard->shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('guard')->andReturn($guard); Auth::shouldReceive('user')->andReturn($user); Auth::shouldReceive('userResolver')->andReturn(fn () => $user);
        \Illuminate\Support\Facades\Gate::before(fn () => true);
        $data = ['avatar' => 'gallery/review.webp', 'rating' => 4, 'is_active' => true, 'translations' => ['ar' => ['name' => 'عميل', 'title' => 'خدمة', 'location' => 'الرياض', 'body' => 'رأي'], 'en' => ['name' => 'Customer', 'title' => 'Service', 'location' => 'Riyadh', 'body' => 'Review']]];
        $review = app(TestimonialsService::class)->storeOrUpdate($data);
        app()->setLocale('ar');
        $html = view('pages::pages.pages.partials.testimonial-editor', ['testimonials' => Testimonial::with('translations')->get()])->render();
        $this->assertStringContainsString('gallery/review.webp', $html);
        $this->assertStringContainsString('عميل', $html);
        $this->assertStringNotContainsString('data-field="location"', $html);
        $this->assertStringContainsString('data-optional-fields="title,body"', $html);
        $data['translations']['ar']['body'] = 'رأي معدل';
        $data['translations']['ar']['title'] = null;
        $data['translations']['en']['title'] = null;
        unset($data['translations']['ar']['location'], $data['translations']['en']['location']);
        $this->assertTrue(\Illuminate\Support\Facades\Validator::make($data, (new TestimonialsRequest())->rules())->passes());
        app(TestimonialsService::class)->storeOrUpdate($data, $review->id);
        $saved = Testimonial::with('translations')->findOrFail($review->id);
        $this->assertSame('رأي معدل', $saved->translate('ar')->body);
        $this->assertSame('gallery/review.webp', $saved->avatar);
        $this->assertNull($saved->translate('ar')->title);
        $this->assertSame('الرياض', $saved->translate('ar')->location);
    }
}

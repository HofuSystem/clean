<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Feature;
use Core\Pages\Services\FeaturesService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PageSectorEditorTest extends IsolatedAuditTestCase
{
    public function test_editor_preserves_legacy_visible_bullets_when_saving(): void
    {
        config(['activitylog.enabled' => false]);
        Schema::create('features', function (Blueprint $table): void { $table->id(); $table->string('section'); $table->string('icon')->nullable(); $table->string('image')->nullable(); $table->boolean('sector_bullets_managed')->default(false); $table->boolean('is_active')->nullable(); $table->integer('sort_order')->nullable(); $table->timestamps(); $table->softDeletes(); });
        Schema::create('feature_translations', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('feature_id'); $table->string('locale'); $table->string('title'); $table->string('description'); $table->text('bullets_text')->nullable(); });
        $user = new class extends \Illuminate\Foundation\Auth\User { public function can($abilities, $arguments = []): bool { return true; } };
        $guard = Mockery::mock(); $guard->shouldReceive('user')->andReturn($user); $guard->shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('guard')->andReturn($guard); Auth::shouldReceive('user')->andReturn($user); Auth::shouldReceive('userResolver')->andReturn(fn () => $user);
        \Illuminate\Support\Facades\Gate::before(fn () => true);
        $feature = new Feature(['section' => 'b2b', 'icon' => 'fa-solid fa-building', 'sector_bullets_managed' => false]);
        $feature->id = 10;
        $feature->translateOrNew('ar')->fill(['title' => 'فندق', 'description' => 'خدمة']);
        $feature->translateOrNew('en')->fill(['title' => 'Hotel', 'description' => 'Service']);
        $feature->save();
        app()->setLocale('ar');
        $html = view('pages::pages.pages.partials.sector-editor', ['pageSectors' => Feature::with('translations')->get()])->render();
        $this->assertStringContainsString('بياضات ومفارش فندقية', $html);
        $data = ['section' => 'b2b', 'icon' => 'fa-solid fa-building', 'translations' => []];
        foreach (['ar', 'en'] as $locale) {
            $translation = $feature->translate($locale);
            $data['translations'][$locale] = ['title' => $translation->title, 'description' => $translation->description, 'bullets_text' => implode("\n", \App\Support\B2BSectorDefaults::bullets($feature->id, $locale))];
        }
        app(FeaturesService::class)->storeOrUpdate($data, $feature->id);
        $this->assertTrue((bool) Feature::findOrFail($feature->id)->sector_bullets_managed);
        $this->assertStringContainsString('بياضات ومفارش فندقية', Feature::with('translations')->findOrFail($feature->id)->translate('ar')->bullets_text);
        $feature->section = 'b2c'; $feature->image = 'gallery/screen.webp'; $feature->save();
        $appHtml = view('pages::pages.pages.partials.sector-editor', ['pageSectors' => Feature::with('translations')->get(), 'featureMode' => 'b2c'])->render();
        $this->assertStringContainsString('gallery/screen.webp', $appHtml);
        $this->assertStringNotContainsString('data-field="bullets_text"', $appHtml);
    }
}

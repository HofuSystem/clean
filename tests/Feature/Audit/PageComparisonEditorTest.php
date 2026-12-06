<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Comparison;
use Core\Pages\Services\ComparisonsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PageComparisonEditorTest extends IsolatedAuditTestCase
{
    public function test_editor_uses_existing_comparison_records(): void
    {
        config(['activitylog.enabled' => false]);
        Schema::create('comparisons', function (Blueprint $table): void { $table->id(); $table->integer('order')->nullable(); $table->boolean('is_active')->default(true); $table->timestamps(); $table->softDeletes(); });
        Schema::create('comparison_translations', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('comparison_id'); $table->string('locale'); $table->string('point'); $table->string('us_text'); $table->string('them_text'); });
        $user = new class extends \Illuminate\Foundation\Auth\User { public function can($abilities, $arguments = []): bool { return true; } };
        $guard = Mockery::mock();
        $guard->shouldReceive('user')->andReturn($user);
        $guard->shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('guard')->andReturn($guard);
        Auth::shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('userResolver')->andReturn(fn () => $user);
        \Illuminate\Support\Facades\Gate::before(fn () => true);

        $data = ['order' => 3, 'is_active' => true, 'translations' => ['ar' => ['point' => 'الجودة', 'us_text' => 'عناية', 'them_text' => 'أقل'], 'en' => ['point' => 'Quality', 'us_text' => 'Care', 'them_text' => 'Less']]];
        $comparison = app(ComparisonsService::class)->storeOrUpdate($data);
        app()->setLocale('ar');
        $html = view('pages::pages.pages.partials.comparison-editor', ['pageComparisons' => Comparison::with('translations')->get()])->render();
        $this->assertStringContainsString('الجودة', $html);
        $this->assertStringContainsString('عناية', $html);
        $data['translations']['ar']['point'] = 'جودة معدلة';
        app(ComparisonsService::class)->storeOrUpdate($data, $comparison->id);
        $this->assertSame('جودة معدلة', Comparison::with('translations')->findOrFail($comparison->id)->translate('ar')->point);
        $this->assertSame(1, Comparison::count());
    }
}

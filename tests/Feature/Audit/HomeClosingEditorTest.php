<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class HomeClosingEditorTest extends IsolatedAuditTestCase
{
    public function test_editor_shows_existing_or_default_banner_content(): void
    {
        $user = new class extends \Illuminate\Foundation\Auth\User { public function can($abilities, $arguments = []): bool { return true; } };
        $guard = Mockery::mock();
        $guard->shouldReceive('user')->andReturn($user);
        $guard->shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('guard')->andReturn($guard);
        Auth::shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('userResolver')->andReturn(fn () => $user);
        Gate::before(fn () => true);
        app()->setLocale('ar');
        $item = (object) ['id' => 1, 'sections' => collect()];
        $html = view('pages::pages.pages.partials.home-closing-editor', compact('item'))->render();
        $this->assertStringContainsString('سلّمنا غسيلك', $html);
        $this->assertStringContainsString(':free_delivery', $html);
        $this->assertStringContainsString('data-closing-contact="link"', $html);
        $section = new Section(['template' => 'home-closing-cta']);
        $section->translateOrNew('ar')->fill(['title' => 'عنوان مختلف', 'small_title' => 'أولى', 'description' => 'ثانية', 'link_text' => 'ثالثة', 'steps_text' => json_encode(['prompt' => 'رسالة جديدة', 'link' => 'تواصل الآن'], JSON_UNESCAPED_UNICODE)]);
        $section->translateOrNew('en')->fill(['title' => 'Other heading', 'small_title' => 'First', 'description' => 'Second', 'link_text' => 'Third']);
        $section->id = 12;
        $item->sections = collect([$section]);
        $html = view('pages::pages.pages.partials.home-closing-editor', compact('item'))->render();
        $this->assertStringContainsString('عنوان مختلف', $html);
        $this->assertStringContainsString('data-id="12"', $html);
        $this->assertStringContainsString('رسالة جديدة', $html);
    }

    public function test_public_delivery_copy_uses_setting_and_escapes_text(): void
    {
        $view = file_get_contents(resource_path('views/landing/land.blade.php'));
        $start = strpos($view, '@php($closingDeliveryText');
        $this->assertIsInt($start);
        $end = strpos($view, '@endif', $start) + strlen('@endif');
        $html = Blade::render(substr($view, $start, $end - $start), [
            'closingCopy' => (object) ['link_text' => '<b>:free_delivery</b>'], 'freeDeliveryMin' => 70, 'isRtl' => true,
        ]);
        $this->assertStringContainsString('&lt;b&gt;70&lt;/b&gt;', $html);
    }
}

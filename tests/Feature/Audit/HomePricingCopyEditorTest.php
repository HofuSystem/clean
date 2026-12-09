<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Section;
use Core\Pages\Services\HomepageSectionCopy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Blade;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class HomePricingCopyEditorTest extends IsolatedAuditTestCase
{
    public function test_editor_offers_existing_and_default_copy_without_creating_records(): void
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
        $html = view('pages::pages.pages.partials.home-pricing-copy', compact('item'))->render();
        $this->assertStringContainsString('أو بالقطعة، حسب الخدمة', $html);
        $this->assertStringContainsString('Full price list', $html);

        $section = new Section(['template' => 'home-pricing-copy']);
        $section->translateOrNew('ar')->fill(['title' => 'عرض جديد', 'small_title' => 'حسب القطعة', 'description' => 'تفاصيل الأسعار']);
        $section->translateOrNew('en')->fill(['title' => 'New offer', 'small_title' => 'Per item', 'description' => 'Price details']);
        $section->id = 12;
        $item->sections = collect([$section]);
        $html = view('pages::pages.pages.partials.home-pricing-copy', compact('item'))->render();
        $this->assertStringContainsString('تفاصيل الأسعار', $html);
        $this->assertStringContainsString('data-id="12"', $html);
        $this->assertStringContainsString('type="hidden" data-field="title" data-locale="ar" value="عرض جديد"', $html);
        $this->assertStringNotContainsString('الشارة أعلى العنوان', $html);
        $this->assertStringNotContainsString('Full price list →', $html);

        $defaults = HomepageSectionCopy::editorDefaults($item->sections);
        $this->assertSame('عرض جديد', $defaults['pricing']['ar']['small_title']);
        $this->assertSame('New offer', $defaults['pricing']['en']['small_title']);
        $this->assertSame('قائمة الأسعار كاملة', HomepageSectionCopy::priceTableLinkLabel('ar', 'قائمة الأسعار كاملة ←'));
    }

    public function test_public_pricing_text_uses_saved_copy_and_escapes_it(): void
    {
        $view = file_get_contents(resource_path('views/landing/land.blade.php'));
        $line = collect(explode("\n", $view))->first(fn ($line) => str_contains($line, "home-pricing-copy')?->description"));
        $this->assertNotNull($line);
        $homeCopy = fn ($template) => (object) ['description' => '<script>alert(1)</script>'];
        $html = Blade::render("@php use Core\\Pages\\Services\\HomepageSectionCopy; @endphp\n".$line, ['homeCopy' => $homeCopy, 'isRtl' => true, 'lang' => 'ar']);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }
}

<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Section;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PageHomeHeroEditorTest extends IsolatedAuditTestCase
{
    public function test_introduction_editor_exposes_existing_points_and_statistics_in_both_languages(): void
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
        $point = new Section(['template' => 'home-hero-fact']);
        $point->translateOrNew('ar')->title = 'توصيل مجاني :free_delivery';
        $point->translateOrNew('en')->title = 'Free delivery :free_delivery';
        $point->id = 10;
        $stat = new Section(['template' => 'home-hero-stat']);
        $stat->translateOrNew('ar')->fill(['title' => 'خدمة العملاء', 'small_title' => '24/7']);
        $stat->translateOrNew('en')->fill(['title' => 'Customer service', 'small_title' => '24/7']);
        $stat->id = 11;
        $item = (object) ['id' => 1, 'sections' => collect([$point, $stat])];

        $points = view('pages::pages.pages.partials.home-hero-list', ['item' => $item, 'kind' => 'home-hero-fact'])->render();
        $statistics = view('pages::pages.pages.partials.home-hero-list', ['item' => $item, 'kind' => 'home-hero-stat'])->render();
        $this->assertStringContainsString('توصيل مجاني :free_delivery', $points);
        $this->assertStringContainsString('Free delivery :free_delivery', $points);
        $this->assertStringNotContainsString('data-field="small_title"', $points);
        $this->assertStringContainsString('خدمة العملاء', $statistics);
        $this->assertStringContainsString('value="24/7"', $statistics);
    }
}

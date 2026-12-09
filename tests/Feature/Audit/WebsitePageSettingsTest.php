<?php

namespace Tests\Feature\Audit;

use Core\Pages\Controllers\Dashboard\PagesController;
use Core\Pages\Requests\PagesRequest;
use Core\Pages\Services\PagesService;
use Core\Pages\Services\WebsitePageSettings;
use Core\Settings\Controllers\Dashboard\SettingsController;
use Core\Settings\Requests\SettingsRequest;
use Core\Settings\Services\SettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Blade;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class WebsitePageSettingsTest extends IsolatedAuditTestCase
{
    public function test_page_settings_allow_only_fields_belonging_to_the_page(): void
    {
        $this->assertSame(['website_carpet_price_per_meter' => '18.5'], WebsitePageSettings::allowedValues('pricing', ['website_carpet_price_per_meter' => '18.5']));
        $this->expectException(ValidationException::class);
        WebsitePageSettings::allowedValues('coverage', ['website_carpet_price_per_meter' => '18.5']);
    }

    public function test_editor_renders_only_its_fields_and_respects_settings_permission(): void
    {
        app()->setLocale('ar');
        $html = view('pages::pages.pages.partials.website-page-settings', [
            'settingsGroup' => 'carpets', 'canEditWebsitePageSettings' => true,
            'websitePageSettings' => ['website_carpet_price_per_meter' => '18.5'],
        ])->render();
        $this->assertStringContainsString('website_page_settings[website_carpet_price_per_meter]', $html);
        $this->assertStringContainsString('value="18.5"', $html);
        $this->assertStringContainsString('data-cms-omit="true"', $html);
        $this->assertStringNotContainsString('website_pickup_window_ar', $html);
        $denied = view('pages::pages.pages.partials.website-page-settings', ['settingsGroup' => 'coverage', 'canEditWebsitePageSettings' => false])->render();
        $this->assertStringNotContainsString('<input', $denied);
    }

    public function test_legal_editors_use_only_the_existing_settings_owned_by_the_page(): void
    {
        $policy = ['policy_ar' => '<p>سياسة الخصوصية</p>'];
        $terms = ['terms_en' => '<p>Terms and conditions</p>'];
        $this->assertSame($policy, WebsitePageSettings::allowedValues('privacy', $policy));
        $this->assertSame($terms, WebsitePageSettings::allowedValues('terms', $terms));
        $denied = view('pages::pages.pages.partials.legal-copy-editor', [
            'pageSlug' => 'privacy', 'arabic' => true, 'canEditWebsitePageSettings' => false,
        ])->render();
        $this->assertStringNotContainsString('website_page_settings[', $denied);

        $this->expectException(ValidationException::class);
        WebsitePageSettings::allowedValues('privacy', $terms);
    }

    public function test_settings_save_requires_general_settings_permission(): void
    {
        $service = Mockery::mock(PagesService::class);
        $service->shouldNotReceive('storeOrUpdate');
        $request = PagesRequest::create('/ar/admin/pages/12/edit', 'PUT', ['website_page_settings' => ['website_carpet_price_per_meter' => 2]]);
        $request->setUserResolver(fn () => new class {
            public function hasRole($roles) { return false; }
            public function can($permission) { return false; }
        });
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        (new PagesController($service))->storeOrUpdate($request, 12);
    }

    public function test_pricing_edits_the_existing_bilingual_clothing_duration(): void
    {
        $values = ['website_clothes_duration_ar' => 'من 20 إلى 24 ساعة', 'website_clothes_duration_en' => '20 to 24 hours'];
        $this->assertSame($values, WebsitePageSettings::allowedValues('pricing', $values));
        $html = view('pages::pages.pages.partials.website-page-settings', [
            'settingsGroup' => 'clothes', 'canEditWebsitePageSettings' => true, 'websitePageSettings' => $values,
        ])->render();
        foreach ($values as $key => $value) {
            $this->assertStringContainsString('website_page_settings['.$key.']', $html);
            $this->assertStringContainsString($value, $html);
        }
        $this->assertStringNotContainsString('website_carpet_duration_ar', $html);
    }

    public function test_shared_settings_render_in_clear_groups_and_keep_both_languages(): void
    {
        app()->setLocale('ar');
        $source = file_get_contents(base_path('packages/core/settings/src/resources/views/pages/settings/edit.blade.php'));
        $start = strpos($source, '@php'."\n".'                                            $sharedWebsiteFields');
        $end = strpos($source, '@php'."\n".'                                            $footerLinks', $start);
        $this->assertIsInt($start);
        $this->assertIsInt($end);
        $html = Blade::render(substr($source, $start, $end - $start), ['settings' => [
            'website_header_label_ar' => 'تواصل معنا', 'website_header_label_en' => 'Contact us',
        ]]);
        $this->assertStringContainsString('رأس الموقع والتواصل', $html);
        $this->assertStringContainsString('تذييل الموقع', $html);
        $this->assertStringContainsString('value="تواصل معنا"', $html);
        $this->assertStringContainsString('value="Contact us"', $html);
        $this->assertStringNotContainsString('website_carpet_price_per_meter', $html);
    }

    public function test_page_save_persists_existing_setting_without_touching_other_settings(): void
    {
        config(['activitylog.enabled' => false]);
        Schema::create('settings', function (Blueprint $table): void {
            $table->id(); $table->string('key')->unique(); $table->text('value')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        DB::table('settings')->insert([['key' => 'website_carpet_price_per_meter', 'value' => '18'], ['key' => 'free_delivery', 'value' => '70']]);
        $service = Mockery::mock(PagesService::class);
        $service->shouldReceive('get')->once()->with(12)->andReturn((object) ['slug' => 'pricing']);
        $service->shouldReceive('storeOrUpdate')->once()->andReturn((object) ['id' => 12, 'itemData' => []]);
        $request = PagesRequest::create('/ar/admin/pages/12/edit', 'PUT', ['website_page_settings' => ['website_carpet_price_per_meter' => '22.5']]);
        $request->setUserResolver(fn () => new class { public function hasRole($roles) { return true; } });
        $response = (new PagesController($service))->storeOrUpdate($request, 12);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('22.5', DB::table('settings')->where('key', 'website_carpet_price_per_meter')->value('value'));
        $this->assertSame('70', DB::table('settings')->where('key', 'free_delivery')->value('value'));
    }

    public function test_general_settings_failure_returns_error_without_exposing_exception(): void
    {
        $request = Mockery::mock(SettingsRequest::class);
        $request->shouldReceive('validated')->once()->andThrow(new \RuntimeException('private-diagnostic'));
        $response = (new SettingsController(Mockery::mock(SettingsService::class)))->settingsSave($request);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertStringNotContainsString('private-diagnostic', $response->getContent());
    }
}

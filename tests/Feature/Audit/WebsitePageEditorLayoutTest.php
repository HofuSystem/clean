<?php

namespace Tests\Feature\Audit;

use App\Support\WebsiteRiyadhDistricts;
use App\Support\WebsiteServicePages;
use Core\Pages\Models\Page;
use Core\Pages\Models\Section;
use Core\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Tests\Support\IsolatedAuditTestCase;

class WebsitePageEditorLayoutTest extends IsolatedAuditTestCase
{
    public function test_each_editor_prioritizes_its_own_content_before_advanced_settings(): void
    {
        $user = (new User)->forceFill(['id' => 42]);
        $this->actingAs($user);
        Gate::swap(new \Illuminate\Auth\Access\Gate($this->app, fn () => $user));
        Gate::before(fn () => true);
        app()->setLocale('ar');

        $specialPages = [
            'home' => ['hero', 'data-group="reviews"'],
            'services' => ['services', 'data-group="pages"'],
            'coverage' => ['coverage', 'data-group="areas"'],
            'riyadh' => ['coverage', 'data-group="areas"'],
            'pricing' => ['pricing', 'data-group="carpets"'],
            'gifts' => ['gifts-hero', 'data-gift-group="collections"'],
            'b2b' => ['b2b', 'data-group="intro"'],
            'faq' => ['faq', 'data-group="intro"'],
            'why-us' => ['why-us', 'data-group="intro"'],
            'app' => ['app-features', 'data-group="features"'],
            'contact' => ['contact', 'data-group="requests"'],
            'privacy' => [null, 'name="website_page_settings[policy_ar]"'],
            'terms' => [null, 'name="website_page_settings[terms_ar]"'],
        ];
        foreach (WebsiteServicePages::SLUGS as $slug) {
            $specialPages[$slug] = [null, 'data-gift-group="faq"'];
        }
        foreach (array_keys(WebsiteRiyadhDistricts::content()) as $slug) {
            $specialPages['riyadh/'.$slug] = [null, 'name="translations[ar][title]"'];
        }
        $specialPages['custom-page'] = [null, 'id="page-sections-table"'];
        $specialPages['blogs'] = [null, 'name="blog_intro[ar][title]"'];

        $template = str_replace("@extends('admin::layouts.dashboard')", '', file_get_contents(
            base_path('packages/core/pages/src/resources/views/pages/pages/edit.blade.php')
        ));

        foreach ($specialPages as $slug => [$introTemplate, $expectedContent]) {
            $page = $this->page($slug, 1);
            if ($introTemplate) {
                $intro = (new Section)->forceFill(['id' => 7, 'template' => $introTemplate])
                    ->setRelation('translations', new Collection);
                $page->sections->push($intro);
            }
            $childPages = match ($slug) {
                'services' => new Collection([$this->page(WebsiteServicePages::SLUGS[0], 2)]),
                'coverage', 'riyadh' => new Collection([$this->page('riyadh/al-yasmin', 2)]),
                default => new Collection,
            };
            $paginator = new LengthAwarePaginator([], 0, 12);
            $html = Blade::render($template."\n@yield('content')", [
                'item' => $page,
                'title' => 'Edit page',
                'sectionsData' => [],
                'childPages' => $childPages,
                'testimonials' => collect(),
                'pageSectors' => collect(),
                'pageAppFeatures' => collect(),
                'pageFaqs' => collect(),
                'pageComparisons' => collect(),
                'pageContactRequests' => $paginator,
                'pageArticles' => $page->isBlogIndex() ? $paginator : null,
                'canEditWebsitePageSettings' => true,
                'websitePageSettings' => ['policy_ar' => '<p>نص تجريبي للخصوصية</p>'],
            ]);

            $this->assertStringContainsString($expectedContent, $html, $slug);
            $advanced = strpos($html, 'id="page-advanced-settings"');
            $this->assertIsInt($advanced, $slug);
            $this->assertLessThan($advanced, strpos($html, $expectedContent), $slug);
            $this->assertStringContainsString('name="is_active"', $html, $slug);
            $this->assertStringContainsString('name="translations[ar][meta_title]"', $html, $slug);
            if ($introTemplate && $slug !== 'why-us') {
                $this->assertGreaterThan($advanced, strpos($html, 'name="translations[ar][title]"'), $slug);
            }
            if ($childPages->isNotEmpty()) {
                $this->assertSame(1, substr_count($html, 'id="child-pages"'), $slug);
                $this->assertLessThan($advanced, strpos($html, 'id="child-pages"'), $slug);
            }
            if ($page->isBlogIndex() || in_array($slug, ['privacy', 'terms'], true) || str_starts_with($slug, 'riyadh/')) {
                $this->assertStringNotContainsString('id="page-sections-table"', $html, $slug);
            }
        }
    }

    private function page(string $slug, int $id): Page
    {
        return (new Page)->forceFill(['id' => $id, 'slug' => $slug, 'is_active' => true])
            ->setRelation('translations', new Collection)
            ->setRelation('sections', new Collection);
    }
}

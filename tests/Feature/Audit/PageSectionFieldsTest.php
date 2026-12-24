<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Section;
use Core\Pages\Services\HomepageSectionCopy;
use Core\Settings\Helpers\ToolHelper;
use Illuminate\Database\Eloquent\Collection;
use Tests\Support\IsolatedAuditTestCase;

class PageSectionFieldsTest extends IsolatedAuditTestCase
{
    public function test_page_sections_expose_the_fields_used_by_their_public_templates(): void
    {
        $definitions = ToolHelper::sectionsData();

        foreach ([
            'home-hero-fact' => ['title'],
            'home-hero-stat' => ['title', 'small_title'],
            'home-duration-stat' => ['title'],
            'home-faq-item' => ['title', 'description'],
            'b2b-demo-batch' => ['title', 'small_title', 'description'],
            'pricing-slot-item' => ['title'],
            'pricing-policy-copy' => ['title', 'description'],
            'coverage-bottom-copy' => ['title', 'small_title'],
            'service-card' => ['title', 'small_title', 'description'],
        ] as $template => $expected) {
            $this->assertSame($expected, $definitions[$template]['has'], $template);
        }
    }

    public function test_homepage_headings_have_their_own_fields_and_keep_published_descriptions(): void
    {
        $why = (new Section(['template' => 'why-us']))->setRelation('translations', new Collection);
        $why->translateOrNew('ar')->description = '<p>وصف منشور</p>';
        $journey = (new Section(['template' => 'services']))->setRelation('translations', new Collection);
        $journey->translateOrNew('en')->description = '<p><br></p>';

        $fields = HomepageSectionCopy::editorFields(collect([$why, $journey]), ToolHelper::sectionsData());

        foreach ([
            'order-modes' => ['title', 'small_title'],
            'pricing' => ['title', 'small_title', 'description'],
            'why-us' => ['title', 'small_title', 'description'],
            'services' => ['title', 'small_title'],
            'app-features' => ['title', 'small_title'],
            'testimonials' => ['title', 'small_title', 'description'],
            'faq' => ['title'],
            'home-faq-item' => ['title', 'description'],
            'home-mobile-cta' => ['title', 'small_title'],
        ] as $template => $expected) {
            $this->assertSame($expected, $fields[$template]['has'], $template);
        }
    }
}

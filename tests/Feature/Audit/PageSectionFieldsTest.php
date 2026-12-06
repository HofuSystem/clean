<?php

namespace Tests\Feature\Audit;

use Core\Settings\Helpers\ToolHelper;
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
}

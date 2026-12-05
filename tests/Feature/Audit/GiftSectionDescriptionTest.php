<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Facades\Blade;
use Tests\Support\IsolatedAuditTestCase;

class GiftSectionDescriptionTest extends IsolatedAuditTestCase
{
    public function test_description_does_not_hide_the_section_items(): void
    {
        $blade = file_get_contents(resource_path('views/landing/gifts.blade.php'));
        $cases = [
            ['<div class="occ-row">', '<!-- Gifting Features', 'gift-occasion-item', 'مناسبة تجريبية', 'gift_content_managed'],
            ['<!-- Gifting Features', '<!-- How To Order', 'gift-benefit-item', 'ميزة تجريبية', 'gift_features_managed'],
            ['<!-- How To Order', '<!-- FAQ (', 'gift-step-item', 'خطوة تجريبية', 'gift_content_managed'],
            ['<!-- FAQ (', '<!-- Final CTA Banner', 'gift-faq-item', 'سؤال تجريبي', 'gift_content_managed'],
        ];

        foreach ($cases as [$startMarker, $endMarker, $template, $itemTitle, $managedField]) {
            $start = strpos($blade, $startMarker);
            $end = strpos($blade, $endMarker, $start);
            $this->assertNotFalse($start);
            $this->assertNotFalse($end);
            $section = substr($blade, $start, $end - $start);
            $item = new class($template, $itemTitle) {
                public ?string $icon_class = null;
                public function __construct(public string $template, private string $title) {}
                public function translate(string $locale): object { return (object) ['title' => $this->title, 'description' => 'وصف العنصر']; }
            };
            $page = (object) [$managedField => true, 'sections' => collect([$item])];

            foreach (['<p>وصف القسم</p>', '<p><br></p>', null] as $description) {
                $copyFor = static fn () => (object) ['title' => 'العنوان', 'description' => $description];
                $html = Blade::render($section, compact('page', 'copyFor') + ['lang' => 'ar', 'isRtl' => true]);
                $this->assertStringContainsString($itemTitle, $html);
                if ($description === '<p>وصف القسم</p>') $this->assertStringContainsString('وصف القسم', $html);
            }
        }
    }
}

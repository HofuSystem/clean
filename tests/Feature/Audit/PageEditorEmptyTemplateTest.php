<?php

namespace Tests\Feature\Audit;

use Illuminate\Support\Facades\Blade;
use Tests\Support\IsolatedAuditTestCase;

class PageEditorEmptyTemplateTest extends IsolatedAuditTestCase
{
    public function test_section_template_label_handles_missing_and_existing_templates(): void
    {
        $view = file_get_contents(base_path('packages/core/pages/src/resources/views/pages/pages/edit.blade.php'));
        $map = strpos($view, '$contentTemplateLabels = [');
        $this->assertNotFalse($map);
        $start = strrpos(substr($view, 0, $map), '@php');
        $end = strpos($view, '</td>', $map);
        $this->assertNotFalse($start);
        $this->assertNotFalse($end);
        $fragment = substr($view, $start, $end - $start);

        app()->setLocale('ar');
        foreach ([null, ''] as $template) {
            $sItem = (object) ['template' => $template];
            $this->assertStringContainsString('بدون قالب', Blade::render($fragment, compact('sItem')));
        }
        $sItem = (object) ['template' => 'gifts-occasions'];
        $this->assertStringContainsString('عنوان المناسبات', Blade::render($fragment, compact('sItem')));
        $sItem = (object) ['template' => 'custom-template'];
        $this->assertStringContainsString('custom-template', Blade::render($fragment, compact('sItem')));
        app()->setLocale('en');
        $sItem = (object) ['template' => null];
        $this->assertStringContainsString('No template', Blade::render($fragment, compact('sItem')));
    }
}

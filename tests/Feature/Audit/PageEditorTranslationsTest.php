<?php

namespace Tests\Feature\Audit;

use Tests\Support\IsolatedAuditTestCase;

class PageEditorTranslationsTest extends IsolatedAuditTestCase
{
    public function test_section_messages_follow_the_dashboard_locale(): void
    {
        foreach ([
            'ar' => ['حذف القسم', 'هل أنت متأكد من حذف هذا العنصر', 'تم حفظ القسم بنجاح', 'تم حذف القسم بنجاح'],
            'en' => ['Delete section', 'Are you sure you want to delete this item', 'Section saved successfully', 'Section deleted successfully'],
        ] as $locale => $messages) {
            app()->setLocale($locale);
            foreach (['Delete sections', 'Are you sure you want to delete the sections', 'sections saved', 'sections deleted'] as $index => $key) {
                $this->assertSame($messages[$index], trans($key));
            }
        }
    }
}

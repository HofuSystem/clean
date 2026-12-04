<?php

namespace Tests\Feature\Audit;

use Core\Blog\Models\Blog;
use Tests\Support\IsolatedAuditTestCase;

class BlogContentFormattingTest extends IsolatedAuditTestCase
{
    public function test_existing_alt_and_self_closing_images_are_handled_without_duplicate_attributes(): void
    {
        $blog = new class extends Blog {
            public function getAttribute($key)
            {
                if ($key === 'content') {
                    return '<h1>Heading</h1><a href="https://www.cleanstation.app/a">link</a>'
                        . '<img src="a.png" alt="custom"><img src="b.png" alt=unquoted>'
                        . '<img data-alt="not-an-alt" src="c.png" />';
                }
                if ($key === 'title') return 'Article "title"';
                return parent::getAttribute($key);
            }
        };

        $formatted = $blog->formatted_content;

        $this->assertStringContainsString('<h2>Heading</h2>', $formatted);
        $this->assertStringContainsString('href="https://cleanstation.app/a"', $formatted);
        $this->assertStringContainsString('<img src="a.png" alt="custom">', $formatted);
        $this->assertStringContainsString('<img src="b.png" alt=unquoted>', $formatted);
        $this->assertStringContainsString('<img data-alt="not-an-alt" src="c.png" alt="Article &quot;title&quot;" />', $formatted);
    }
}

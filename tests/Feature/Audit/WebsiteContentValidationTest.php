<?php

namespace Tests\Feature\Audit;

use Core\Pages\Requests\FaqsRequest;
use Core\Pages\Requests\FeaturesRequest;
use Illuminate\Support\Facades\Validator;
use Tests\Support\IsolatedAuditTestCase;

class WebsiteContentValidationTest extends IsolatedAuditTestCase
{
    public function test_sector_requires_bilingual_content_and_accepts_editable_bullets(): void
    {
        $rules = (new FeaturesRequest())->rules();
        $incomplete = ['section' => 'b2b', 'translations' => ['ar' => ['title' => 'عنوان'], 'en' => ['title' => 'Title']]];
        $this->assertTrue(Validator::make($incomplete, $rules)->fails());

        $complete = [
            'section' => 'b2b', 'icon' => 'fa-solid fa-hotel', 'is_active' => 1, 'sort_order' => 0,
            'translations' => [
                'ar' => ['title' => 'عنوان', 'description' => 'وصف', 'bullets_text' => "نقطة أولى\nنقطة ثانية"],
                'en' => ['title' => 'Title', 'description' => 'Description', 'bullets_text' => "First\nSecond"],
            ],
        ];
        $this->assertTrue(Validator::make($complete, $rules)->passes());
        $complete['translations']['en']['bullets_text'] = null;
        $this->assertTrue(Validator::make($complete, $rules)->passes());
    }

    public function test_faq_requires_questions_answers_and_nonnegative_order(): void
    {
        $rules = (new FaqsRequest())->rules();
        $data = ['translations' => [
            'ar' => ['question' => 'سؤال', 'answer' => 'جواب'],
            'en' => ['question' => 'Question', 'answer' => 'Answer'],
        ], 'sort_order' => 1];
        $this->assertTrue(Validator::make($data, $rules)->passes());
        $data['sort_order'] = -1;
        $this->assertTrue(Validator::make($data, $rules)->fails());
        $data['sort_order'] = 1;
        $data['translations']['ar']['answer'] = '';
        $this->assertTrue(Validator::make($data, $rules)->fails());
    }
}

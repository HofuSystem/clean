<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\Faq;
use Core\Pages\Services\FaqsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PageFaqEditorTest extends IsolatedAuditTestCase
{
    public function test_page_editor_and_public_faq_use_the_same_saved_record(): void
    {
        config(['activitylog.enabled' => false]);
        Schema::create('faqs', function (Blueprint $table): void { $table->id(); $table->integer('sort_order')->nullable(); $table->timestamps(); $table->softDeletes(); });
        Schema::create('faq_translations', function (Blueprint $table): void { $table->id(); $table->unsignedBigInteger('faq_id'); $table->string('locale'); $table->string('question'); $table->string('answer'); });
        $user = new class extends \Illuminate\Foundation\Auth\User { public function can($abilities, $arguments = []): bool { return true; } };
        $guard = Mockery::mock();
        $guard->shouldReceive('user')->andReturn($user);
        $guard->shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('guard')->andReturn($guard);
        Auth::shouldReceive('user')->andReturn($user);
        Auth::shouldReceive('userResolver')->andReturn(fn () => $user);
        \Illuminate\Support\Facades\Gate::before(fn () => true);

        $faq = app(FaqsService::class)->storeOrUpdate(['translations' => ['ar' => ['question' => 'سؤال تجريبي', 'answer' => 'إجابة تجريبية'], 'en' => ['question' => 'Test question', 'answer' => 'Test answer']]]);
        app()->setLocale('ar');
        $html = view('pages::pages.pages.partials.faq-editor', ['pageFaqs' => Faq::with('translations')->get()])->render();
        $this->assertStringContainsString('سؤال تجريبي', $html);
        $this->assertStringContainsString('إجابة تجريبية', $html);

        app(FaqsService::class)->storeOrUpdate(['translations' => ['ar' => ['question' => 'السؤال المعدل', 'answer' => 'الإجابة المعدلة'], 'en' => ['question' => 'Updated question', 'answer' => 'Updated answer']]], $faq->id);
        $this->assertSame('السؤال المعدل', Faq::with('translations')->findOrFail($faq->id)->translate('ar')->question);
        $this->assertSame(1, DB::table('faqs')->count());
    }
}

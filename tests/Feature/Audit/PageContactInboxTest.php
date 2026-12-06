<?php

namespace Tests\Feature\Audit;

use Core\Pages\Models\ContactRequest;
use Core\Pages\Services\ContactRequestsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PageContactInboxTest extends IsolatedAuditTestCase
{
    public function test_inbox_uses_existing_contact_requests(): void
    {
        config(['activitylog.enabled' => false]);
        Schema::create('contact_requests', function (Blueprint $table): void { $table->id(); $table->string('name'); $table->string('phone'); $table->string('email')->nullable(); $table->string('type')->nullable(); $table->text('notes'); $table->timestamps(); $table->softDeletes(); });
        $user = new class extends \Illuminate\Foundation\Auth\User { public function can($abilities, $arguments = []): bool { return true; } };
        $guard = Mockery::mock(); $guard->shouldReceive('user')->andReturn($user); $guard->shouldReceive('check')->andReturn(true);
        Auth::shouldReceive('guard')->andReturn($guard); Auth::shouldReceive('user')->andReturn($user); Auth::shouldReceive('userResolver')->andReturn(fn () => $user);
        \Illuminate\Support\Facades\Gate::before(fn () => true);
        $record = app(ContactRequestsService::class)->storeOrUpdate(['name' => 'طلب تجريبي', 'phone' => '000000', 'notes' => 'رسالة اختبار', 'type' => 'general']);
        $html = view('pages::pages.pages.partials.contact-inbox', ['pageContactRequests' => ContactRequest::paginate(20)])->render();
        $this->assertStringContainsString('طلب تجريبي', $html);
        $this->assertStringContainsString('رسالة اختبار', $html);
        app(ContactRequestsService::class)->storeOrUpdate(['name' => 'طلب معدل', 'phone' => '000000', 'notes' => 'رسالة اختبار', 'type' => 'general'], $record->id);
        $this->assertSame('طلب معدل', ContactRequest::findOrFail($record->id)->name);
        $this->assertSame(1, ContactRequest::count());
    }
}

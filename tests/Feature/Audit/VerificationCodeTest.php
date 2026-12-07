<?php

namespace Tests\Feature\Audit;

use Core\Notification\Services\TelegramNotificationService;
use Core\Users\Controllers\Api\AuthenticationController;
use Core\Users\Requests\Api\CodeRequest;
use Core\Users\Services\VerificationCode;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class VerificationCodeTest extends IsolatedAuditTestCase
{
    public function test_only_the_current_nonempty_code_matches(): void
    {
        $this->assertTrue(VerificationCode::matches('1234', 1234));
        $this->assertFalse(VerificationCode::matches('1234', '9090'));
        $this->assertFalse(VerificationCode::matches(null, '9090'));
        $this->assertFalse(VerificationCode::matches('', ''));
        $this->assertFalse(VerificationCode::matches('1234', '01234'));
    }

    public function test_universal_code_cannot_authenticate_a_different_user_code(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable(); $t->boolean('is_active')->default(false); $t->softDeletes();
        });
        DB::table('users')->insert(['phone' => '0500000000', 'verified_code' => '1234', 'is_active' => false]);
        $request = CodeRequest::create('/api/verify', 'POST', ['phone' => '0500000000', 'code' => '9090']);
        $controller = new AuthenticationController(Mockery::mock(TelegramNotificationService::class));
        $response = $controller->verify($request);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertEquals(0, DB::table('users')->where('phone', '0500000000')->value('is_active'));
        $this->assertSame('1234', DB::table('users')->where('phone', '0500000000')->value('verified_code'));
    }
}

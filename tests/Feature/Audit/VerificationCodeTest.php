<?php

namespace Tests\Feature\Audit;

use Core\Notification\Services\TelegramNotificationService;
use Core\Users\Controllers\Api\AuthenticationController;
use Core\Users\Requests\Api\CodeRequest;
use Core\Users\Requests\Api\ResendCodeRequest;
use Core\Users\Requests\Api\LoginRequest;
use Core\Users\Services\VerificationCode;
use Core\Settings\Services\SettingsService;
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

    public function test_wrong_code_cannot_authenticate_a_different_user_code(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable(); $t->boolean('is_active')->default(false); $t->softDeletes();
        });
        DB::table('users')->insert(['phone' => '0500000000', 'verified_code' => '1234', 'is_active' => false]);
        $request = CodeRequest::create('/api/verify', 'POST', ['phone' => '0500000000', 'code' => '4444']);
        $controller = new AuthenticationController(Mockery::mock(TelegramNotificationService::class));
        $response = $controller->verify($request);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertEquals(0, DB::table('users')->where('phone', '0500000000')->value('is_active'));
        $this->assertSame('1234', DB::table('users')->where('phone', '0500000000')->value('verified_code'));
    }

    public function test_fixed_code_authenticates_and_creates_a_token(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable();
            $t->boolean('is_active')->default(false); $t->string('fullname')->nullable();
            $t->string('temp_name')->nullable(); $t->string('default_language')->nullable(); $t->timestamp('phone_verified_at')->nullable();
            $t->timestamp('last_login_at')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('personal_access_tokens', function (Blueprint $t): void {
            $t->id(); $t->morphs('tokenable'); $t->string('name'); $t->string('token', 64)->unique();
            $t->text('abilities')->nullable(); $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at')->nullable(); $t->timestamps();
        });
        DB::table('users')->insert(['phone' => '0500000000', 'verified_code' => '1234', 'fullname' => 'Test']);
        $request = CodeRequest::create('/api/verify', 'POST', ['phone' => '0500000000', 'code' => '9090']);
        $controller = new class(Mockery::mock(TelegramNotificationService::class)) extends AuthenticationController {
            public function returnData($msg, $data, $statusCode = null)
            {
                return response()->json(['ok' => true]);
            }
        };
        $response = \Core\Users\Models\User::withoutEvents(fn () => $controller->verify($request));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertEquals(1, DB::table('users')->where('phone', '0500000000')->value('is_active'));
        $this->assertNull(DB::table('users')->where('phone', '0500000000')->value('verified_code'));
        $this->assertSame(1, DB::table('personal_access_tokens')->count());
    }

    public function test_resend_without_configured_channel_fails_without_changing_existing_code(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable(); $t->softDeletes();
        });
        Schema::create('settings', function (Blueprint $t): void { $t->id(); $t->string('key'); $t->text('value')->nullable(); });
        DB::table('users')->insert(['phone' => '0500000000', 'verified_code' => '1234']);
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        $request = ResendCodeRequest::create('/api/resend', 'POST', ['phone' => '0500000000']);
        $controller = new AuthenticationController(Mockery::mock(TelegramNotificationService::class));
        $response = $controller->sendCode($request);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('1234', DB::table('users')->where('phone', '0500000000')->value('verified_code'));
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_login_without_configured_channel_does_not_claim_code_was_sent(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable(); $t->string('temp_name')->nullable();
            $t->boolean('is_ban')->default(false); $t->softDeletes();
        });
        Schema::create('settings', function (Blueprint $t): void { $t->id(); $t->string('key'); $t->text('value')->nullable(); });
        DB::table('users')->insert(['phone' => '0500000000', 'verified_code' => '1234']);
        DB::table('settings')->insert(['key' => 'login_using', 'value' => 'code']);
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        $request = LoginRequest::create('/api/client/login', 'POST', ['phone' => '0500000000']);
        $controller = new AuthenticationController(Mockery::mock(TelegramNotificationService::class));
        $response = $controller->login($request);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('1234', DB::table('users')->where('phone', '0500000000')->value('verified_code'));
        $newUserRequest = LoginRequest::create('/api/client/login', 'POST', ['phone' => '0500000001']);
        $this->assertSame(422, $controller->login($newUserRequest)->getStatusCode());
        $this->assertSame(1, DB::table('users')->count());
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
    }
}

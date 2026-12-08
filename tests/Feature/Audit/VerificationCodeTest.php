<?php

namespace Tests\Feature\Audit;

use Core\Notification\Services\TelegramNotificationService;
use Core\Notification\Helpers\NotificationsSender;
use Core\Users\Controllers\Api\AuthenticationController;
use Core\Users\Requests\Api\CodeRequest;
use Core\Users\Requests\Api\ResendCodeRequest;
use Core\Users\Requests\Api\LoginRequest;
use Core\Users\Services\VerificationCode;
use Core\Settings\Services\SettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class VerificationCodeTest extends IsolatedAuditTestCase
{
    public function test_rejected_whatsapp_attempt_falls_back_to_sms_with_the_same_code(): void
    {
        Schema::create('users_notifications', function (Blueprint $table): void {
            $table->id(); $table->string('notifications_type'); $table->integer('notifications_id');
            $table->integer('user_id'); $table->string('status'); $table->text('response');
        });
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::preventStrayRequests();
        Http::fake([
            'api.karzoun.app/*' => Http::response(['error' => 'rejected'], 200),
            'www.msegat.com/*' => Http::response(['code' => 1], 200),
        ]);

        NotificationsSender::whatsApp([['id' => 1, 'notificationId' => 2, 'phone' => '0500000000']], 'verify message', 'Verification code 2371');
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'msegat.com') && $request['msg'] === 'Verification code 2371');
        $delivery = DB::table('users_notifications')->sole();
        $this->assertSame('sent', $delivery->status);
        $this->assertSame('SMS request accepted', $delivery->response);
    }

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

    public function test_resend_response_contains_an_opaque_request_id_without_changing_legacy_code_field(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('settings', function (Blueprint $t): void { $t->id(); $t->string('key'); $t->text('value')->nullable(); });
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        DB::table('users')->insert(['phone' => '0598190263', 'verified_code' => '7777']);
        $request = ResendCodeRequest::create('/api/resend', 'POST', ['phone' => '0598190263']);
        $controller = new AuthenticationController(Mockery::mock(TelegramNotificationService::class));
        $response = \Core\Users\Models\User::withoutEvents(fn () => $controller->sendCode($request));
        $this->assertSame(200, $response->getStatusCode());
        $data = $response->getData(true);
        $this->assertSame(8008, $data['code']);
        $this->assertTrue(\Illuminate\Support\Str::isUuid($data['request_id']));
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
    }

    public function test_login_and_resend_request_ids_match_their_notification_records(): void
    {
        Schema::create('users', function (Blueprint $t): void {
            $t->id(); $t->string('phone'); $t->string('verified_code')->nullable(); $t->string('temp_name')->nullable();
            $t->boolean('is_ban')->default(false); $t->timestamps(); $t->softDeletes();
        });
        Schema::create('settings', function (Blueprint $t): void { $t->id(); $t->string('key'); $t->text('value')->nullable(); });
        Schema::create('notifications', function (Blueprint $t): void {
            $t->id(); $t->text('types'); $t->string('for'); $t->text('for_data'); $t->text('payload');
            $t->string('title'); $t->text('body'); $t->integer('sender_id')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        DB::table('settings')->insert([['key' => 'login_using', 'value' => 'code'], ['key' => 'notify_login_using', 'value' => '["sms"]']]);
        DB::table('users')->insert(['phone' => '0500000000', 'verified_code' => '1234']);
        \Illuminate\Support\Facades\Cache::forget('app_database_settings');
        (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);
        $controller = new class(Mockery::mock(TelegramNotificationService::class)) extends AuthenticationController {
            public array $persistedMessages = [];

            protected function dispatchVerificationNotification(\Core\Notification\Models\Notification $notification): void
            {
                $code = DB::table('users')->value('verified_code');
                $this->persistedMessages[] = str_ends_with($notification->body, (string) $code);
            }
        };
        $login = LoginRequest::create('/api/client/login', 'POST', ['phone' => '0500000000']);
        $resend = ResendCodeRequest::create('/api/resend', 'POST', ['phone' => '0500000000']);
        $responses = \Core\Users\Models\User::withoutEvents(function () use ($controller, $login, $resend) {
            $first = $controller->login($login);
            DB::table('settings')->where('key', 'notify_login_using')->update(['value' => '["WhatsApp","whats_app"]']);
            \Illuminate\Support\Facades\Cache::forget('app_database_settings');
            (new \ReflectionProperty(SettingsService::class, 'allSettings'))->setValue(null, null);

            return [$first, $controller->sendCode($resend)];
        });
        $notifications = DB::table('notifications')->orderBy('id')->get();
        $this->assertCount(2, $notifications);
        $this->assertSame(['["sms"]', '["whats_app"]'], $notifications->pluck('types')->all());
        $this->assertSame([true, true], $controller->persistedMessages);
        foreach ($responses as $index => $response) {
            $data = $response->getData(true);
            $this->assertSame(200, $response->getStatusCode());
            $this->assertTrue(\Illuminate\Support\Str::isUuid($data['request_id']));
            $this->assertSame($data['request_id'], json_decode($notifications[$index]->payload, true)['otp_request_id']);
            $this->assertSame(8008, $data['code']);
            $this->assertArrayNotHasKey('channel', $data);
        }
        $this->assertNotSame($responses[0]->getData(true)['request_id'], $responses[1]->getData(true)['request_id']);
        \Illuminate\Support\Facades\Cache::forget('app_database_settings');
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

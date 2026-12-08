<?php

namespace Tests\Feature\Audit;

use Core\B2B\Controllers\FrontEnd\AuthController;
use Core\B2B\Requests\FrontEnd\RegisterRequest;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\IsolatedAuditTestCase;

class B2bRegistrationTest extends IsolatedAuditTestCase
{
    public function test_b2b_form_does_not_treat_submit_attempt_as_confirmed_lead(): void
    {
        $template = file_get_contents(resource_path('views/landing/sections/b2b.blade.php'));
        $this->assertStringContainsString('data-branch-form="b2b"', $template);
        $this->assertStringNotContainsString('b2bLeadSubmit(', $template);
    }

    protected function setUp(): void
    {
        parent::setUp();
        config(['activitylog.enabled' => false, 'app.key' => 'base64:'.base64_encode(str_repeat('a', 32))]);
        Schema::create('settings', function (Blueprint $table): void {
            $table->id(); $table->string('key'); $table->text('value')->nullable();
        });
        (new \ReflectionProperty(\Core\Settings\Services\SettingsService::class, 'allSettings'))->setValue(null, null);
        Schema::create('users', function (Blueprint $table): void {
            $table->id(); $table->string('fullname'); $table->string('phone');
            $table->string('password'); $table->string('business_field'); $table->boolean('is_active');
            $table->string('referral_code')->nullable(); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id(); $table->string('name'); $table->string('guard_name'); $table->timestamps(); $table->softDeletes();
        });
        Schema::create('role_translations', function (Blueprint $table): void {
            $table->id(); $table->integer('role_id'); $table->string('locale'); $table->string('title');
        });
        Schema::create('model_has_roles', function (Blueprint $table): void {
            $table->integer('role_id'); $table->string('model_type'); $table->integer('model_id');
        });
    }

    private function request(): RegisterRequest
    {
        return RegisterRequest::create('/register', 'POST', [
            'company_name' => 'Example Co', 'contact_person' => 'Manager',
            'monthly_items' => 'small', 'phone' => '0500000000', 'type' => 'hotel',
        ]);
    }

    public function test_creates_missing_company_role_and_attaches_it_to_new_user(): void
    {
        app(AuthController::class)->registerStore($this->request());
        $this->assertSame(1, DB::table('users')->count());
        $this->assertSame(1, DB::table('roles')->where('name', 'company')->count());
        $this->assertSame(1, DB::table('model_has_roles')->count());
        $this->assertTrue(\Illuminate\Support\Str::isUuid(session('b2b_lead_event_id')));
    }

    public function test_failure_to_attach_role_rolls_back_user_and_role(): void
    {
        Schema::drop('model_has_roles');
        app(AuthController::class)->registerStore($this->request());
        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(0, DB::table('roles')->count());
        $this->assertFalse(session()->has('b2b_lead_event_id'));
    }

    public function test_restores_the_existing_soft_deleted_company_role(): void
    {
        DB::table('roles')->insert(['id' => 10, 'name' => 'company', 'guard_name' => 'api', 'deleted_at' => now()]);
        app(AuthController::class)->registerStore($this->request());
        $this->assertSame(1, DB::table('users')->count());
        $this->assertNull(DB::table('roles')->where('id', 10)->value('deleted_at'));
        $this->assertSame(10, DB::table('model_has_roles')->value('role_id'));
    }

    public function test_invalid_public_form_does_not_create_a_customer(): void
    {
        $this->post(route('client.register.store'), [])->assertSessionHasErrors([
            'company_name', 'contact_person', 'phone', 'type', 'monthly_items',
        ]);
        $this->assertSame(0, DB::table('users')->count());
    }
}

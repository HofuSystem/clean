<?php

namespace Tests\Feature\Audit;

use Core\PaymentGateways\Controllers\FrontEnd\PaymentGatewayController;
use Core\PaymentGateways\Services\MyFatoorahService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Tests\Support\IsolatedAuditTestCase;

class PaymentReconciliationCommandTest extends IsolatedAuditTestCase
{
    public function test_payment_reconciliation_is_scheduled_without_overlap(): void
    {
        $events = app(\Illuminate\Console\Scheduling\Schedule::class)->events();
        $event = collect($events)->first(fn ($item) => str_contains((string) ($item->command ?? ''), 'payments:reconcile-pending'));
        $this->assertNotNull($event);
        $this->assertTrue($event->withoutOverlapping);
        $this->assertSame('*/5 * * * *', $event->expression);
    }

    public function test_only_eligible_pending_myfatoorah_invoices_are_checked_and_throttled(): void
    {
        Schema::create('payment_transactions', function (Blueprint $t): void {
            $t->id(); $t->string('gateway')->nullable(); $t->string('status');
            $t->string('gateway_transaction_id')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        DB::table('payment_transactions')->insert([
            ['gateway' => 'myfatoorah', 'status' => 'pending', 'gateway_transaction_id' => '123', 'created_at' => now()->subMinutes(10)],
            ['gateway' => 'myfatoorah', 'status' => 'success', 'gateway_transaction_id' => '124', 'created_at' => now()->subMinutes(10)],
            ['gateway' => 'myfatoorah', 'status' => 'pending', 'gateway_transaction_id' => null, 'created_at' => now()->subMinutes(10)],
            ['gateway' => 'other', 'status' => 'pending', 'gateway_transaction_id' => '125', 'created_at' => now()->subMinutes(10)],
            ['gateway' => 'myfatoorah', 'status' => 'pending', 'gateway_transaction_id' => '126', 'created_at' => now()->subMinutes(2)],
        ]);
        Cache::flush();
        $gateway = Mockery::mock(MyFatoorahService::class);
        $gateway->shouldReceive('getPaymentStatus')->once()->with('123', 'InvoiceId')->andReturn(['success' => true, 'data' => ['InvoiceStatus' => 'Pending']]);
        $controller = Mockery::mock(PaymentGatewayController::class);
        $controller->shouldReceive('reconcileConfirmedPayment')->once()->andReturn(false);
        $this->app->instance(MyFatoorahService::class, $gateway);
        $this->app->instance(PaymentGatewayController::class, $controller);

        $this->assertSame(0, Artisan::call('payments:reconcile-pending'));
        $this->assertStringContainsString('Checked: 1; settled: 0', Artisan::output());
        $this->assertSame(0, Artisan::call('payments:reconcile-pending'));
        $this->assertStringContainsString('Checked: 0; settled: 0', Artisan::output());
    }

    public function test_gateway_failures_respect_the_batch_limit(): void
    {
        Schema::create('payment_transactions', function (Blueprint $t): void {
            $t->id(); $t->string('gateway')->nullable(); $t->string('status');
            $t->string('gateway_transaction_id')->nullable(); $t->timestamps(); $t->softDeletes();
        });
        DB::table('payment_transactions')->insert([
            ['gateway' => 'myfatoorah', 'status' => 'pending', 'gateway_transaction_id' => '123', 'created_at' => now()->subMinutes(10)],
            ['gateway' => 'myfatoorah', 'status' => 'pending', 'gateway_transaction_id' => '124', 'created_at' => now()->subMinutes(10)],
        ]);
        Cache::flush();
        $gateway = Mockery::mock(MyFatoorahService::class);
        $gateway->shouldReceive('getPaymentStatus')->once()->andReturn(['success' => false]);
        $controller = Mockery::mock(PaymentGatewayController::class);
        $controller->shouldNotReceive('reconcileConfirmedPayment');
        $this->app->instance(MyFatoorahService::class, $gateway);
        $this->app->instance(PaymentGatewayController::class, $controller);
        $this->assertSame(0, Artisan::call('payments:reconcile-pending', ['--limit' => 1]));
        $this->assertStringContainsString('Checked: 1; settled: 0; errors: 1', Artisan::output());
    }
}

<?php

namespace App\Console\Commands;

use Core\PaymentGateways\Controllers\FrontEnd\PaymentGatewayController;
use Core\PaymentGateways\Models\PaymentTransaction;
use Core\PaymentGateways\Services\MyFatoorahService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

class ReconcilePendingPayments extends Command
{
    protected $signature = 'payments:reconcile-pending {--limit=25} {--hours=48}';
    protected $description = 'Verify recent pending MyFatoorah invoices and settle confirmed payments';

    public function handle(MyFatoorahService $gateway, PaymentGatewayController $controller): int
    {
        $limit = max(1, min(25, (int) $this->option('limit')));
        $hours = max(1, min(168, (int) $this->option('hours')));
        $checked = 0;
        $settled = 0;
        $failed = 0;
        $rows = PaymentTransaction::query()->where('gateway', 'myfatoorah')->where('status', 'pending')
            ->whereNotNull('gateway_transaction_id')->where('gateway_transaction_id', '<>', '')
            ->where('created_at', '>=', now()->subHours($hours))
            ->where('created_at', '<=', now()->subMinutes(5))->lazyById(200);

        foreach ($rows as $row) {
            // Keep pending/failed lookups from monopolizing every scheduled run.
            if (! Cache::add('payment-reconcile-check:'.$row->id, true, now()->addMinutes(15))) {
                continue;
            }
            $checked++;
            try {
                $result = $gateway->getPaymentStatus((string) $row->gateway_transaction_id, 'InvoiceId');
                if (! ($result['success'] ?? false)) {
                    $failed++;
                } elseif ($controller->reconcileConfirmedPayment($row, $result)) {
                    $settled++;
                } elseif ($row->for === 'nano_payment') {
                    $controller->reconcileClosedNanoInvoice($row, $result);
                }
            } catch (Throwable $exception) {
                $failed++;
                // Gateway exceptions may include request data; do not log their content.
                Log::warning('Pending payment reconciliation failed.', ['payment_transaction_id' => $row->id]);
            }
            if ($checked >= $limit) {
                break;
            }
        }
        $this->info("Checked: {$checked}; settled: {$settled}; errors: {$failed}");

        return self::SUCCESS;
    }
}

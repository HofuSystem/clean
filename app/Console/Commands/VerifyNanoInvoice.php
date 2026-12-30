<?php

namespace App\Console\Commands;

use Core\PaymentGateways\Controllers\FrontEnd\PaymentGatewayController;
use Core\PaymentGateways\Models\PaymentTransaction;
use Core\PaymentGateways\Services\MyFatoorahService;
use Core\PaymentGateways\Services\PaymentResultVerifier;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class VerifyNanoInvoice extends Command
{
    protected $signature = 'nano:verify-invoice {reference} {invoice}';

    protected $description = 'Recover a submitted Nano attempt using a verified MyFatoorah invoice';

    public function handle(MyFatoorahService $gateway, PaymentGatewayController $payments): int
    {
        $invoice = (string) $this->argument('invoice');
        $attempt = PaymentTransaction::where('transaction_id', $this->argument('reference'))
            ->where('for', 'nano_payment')->where('stage', 'nano_submitted')->where('status', 'pending')->first();
        if (! $attempt || ! ctype_digit($invoice)) {
            $this->error('No matching pending attempt or invalid invoice number.');

            return self::FAILURE;
        }
        $result = $gateway->getPaymentStatus($invoice, 'InvoiceId');
        if (! ($result['success'] ?? false) || (string) ($result['data']['InvoiceId'] ?? '') !== $invoice) {
            $this->error('Invoice unavailable or mismatched.');

            return self::FAILURE;
        }
        try {
            DB::transaction(function () use ($attempt, $result, $invoice, $payments) {
                $row = PaymentTransaction::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                if ($row->status !== 'pending') {
                    return;
                }
                (new PaymentResultVerifier)->verify($row, $result['data']);
                $row->gateway_transaction_id = $invoice;
                $row->save();
                if (! $payments->reconcileConfirmedPayment($row, $result)) {
                    $payments->reconcileClosedNanoInvoice($row, $result);
                }
            });
        } catch (\UnexpectedValueException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
        $this->info('Payment status: '.$attempt->refresh()->status);

        return self::SUCCESS;
    }
}

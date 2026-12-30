<?php

namespace Core\Orders\Services;

use Core\Orders\Models\Order;
use Core\Orders\Models\OrderQuote;
use Core\Users\Models\User;
use Core\Wallet\Services\WalletBucketAllocationService;
use Illuminate\Validation\ValidationException;

/** Called with both the user and order locked inside the checkout transaction. */
class NanoBalances
{
    public function split(User $user, Order $order, float $total, array $data, array $enabled): array
    {
        $method = $data['method'];
        $points = (int) ($data['points_amount'] ?? 0);
        $wallet = round((float) ($data['wallet_amount'] ?? 0), 2);
        if (($points && ! in_array('points', $enabled, true)) || ($wallet && ! in_array('wallet', $enabled, true))) {
            throw ValidationException::withMessages(['method' => 'Disabled payment method']);
        }
        $value = 0.0;
        if ($points) {
            $basis = clone $order;
            $basis->total_price = $total;
            $value = app(PointsRedemptionService::class)->calculate($user, $basis, $points)['value'];
        }
        if ($method === 'wallet' && ! isset($data['wallet_amount'])) {
            $wallet = round($total - $value, 2);
        }
        $card = round($total - $value - $wallet, 2);
        if ($wallet < 0 || $wallet > round((float) $user->wallet, 2) || $card < 0 ||
            ($method !== 'card' && $card > 0) || ($method === 'points' && (! $points || $wallet > 0))) {
            throw ValidationException::withMessages(['method' => 'Check wallet, points and remaining balance']);
        }

        return ['wallet_amount' => $wallet, 'points_amount' => $points, 'points_value' => $value, 'card_amount' => $card];
    }

    public function reserve(User $user, Order $order, OrderQuote $quote, array $split): void
    {
        if ($split['wallet_amount'] > 0) {
            $hold = $user->walletTransactions()->create([
                'type' => 'withdraw', 'status' => 'pending', 'transaction_type' => 'nano_hold',
                'amount' => $split['wallet_amount'], 'order_id' => $order->id,
            ]);
            $quote->wallet_hold_id = $hold->id;
        }
        if ($split['points_amount'] > 0) {
            $hold = $user->points()->create([
                'title' => 'Nano '.$order->reference_id, 'order_id' => $order->id,
                'operation' => 'withdraw', 'amount' => $split['points_amount'], 'creator_id' => $user->id,
            ]);
            $quote->point_hold_id = $hold->id;
        }
    }

    public function resolve(User $user, Order $order, OrderQuote $quote, bool $paid): void
    {
        $split = $quote->checkout;
        if ($quote->wallet_hold_id) {
            $hold = $user->walletTransactions()->whereOrderId($order->id)->whereStatus('pending')
                ->whereTransactionType('nano_hold')->lockForUpdate()->findOrFail($quote->wallet_hold_id);
            // Replace the temporary hold atomically with the normal bucket-specific ledger entries.
            $hold->update(['status' => 'rejected']);
            if ($paid) {
                $debits = app(WalletBucketAllocationService::class)->createOrderPaymentWithdrawals(
                    $user->id, $order->id, (float) $hold->amount
                );
                foreach ($debits as $debit) {
                    $order->transactions()->create(['type' => 'wallet', 'amount' => $debit->amount,
                        'wallet_transaction_id' => $debit->id, 'notes' => 'Nano '.$order->reference_id]);
                }
            }
        }
        if ($quote->point_hold_id) {
            $point = $user->points()->whereOrderId($order->id)->whereOperation('withdraw')
                ->lockForUpdate()->findOrFail($quote->point_hold_id);
            if ($paid) {
                $order->transactions()->create(['type' => 'points', 'amount' => $split['points_value'],
                    'point_id' => $point->id, 'notes' => 'Nano '.$order->reference_id]);
            } else {
                $user->points()->create(['operation' => 'deposit', 'amount' => $point->amount,
                    'order_id' => $order->id, 'title' => 'Nano release '.$order->reference_id, 'creator_id' => $user->id]);
            }
        }
        $quote->wallet_hold_id = $quote->point_hold_id = null;
    }
}

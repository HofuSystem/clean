<?php

namespace Core\Financials\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class AccountingAccountFilter
{
    public static function apply(Builder $query, string $table, array $fields): void
    {
        // Read the current setting even on long-lived workers. Never export on malformed configuration.
        $raw = DB::table('settings')->where('key', 'testing_accounts')->value('value');
        if ($raw === null || $raw === '') {
            return;
        }
        $ids = json_decode($raw, false, 512, JSON_THROW_ON_ERROR);
        if (! is_array($ids)) {
            throw new \UnexpectedValueException('Invalid testing_accounts setting');
        }
        foreach ($ids as $id) {
            if ((! is_int($id) && ! is_string($id)) || ! ctype_digit((string) $id)) {
                throw new \UnexpectedValueException('Invalid testing account ID');
            }
        }
        if (! $ids) {
            return;
        }
        $ids = array_map('intval', $ids);
        foreach (['user_id', 'client_id'] as $column) {
            if (in_array($column, $fields, true)) {
                self::exclude($query, $column, $ids);
            }
        }
        if ($table === 'companies') {
            self::exclude($query, 'owner_id', $ids);
        }

        $companies = DB::table('companies')->select('id')->whereIn('owner_id', $ids);
        if (in_array('company_id', $fields, true)) {
            self::exclude($query, 'company_id', $companies);
        }

        // Include soft-deleted parents in the exclusion sets.
        $orders = DB::table('orders')->select('id')->where(function (Builder $q) use ($ids, $companies) {
            $q->whereIn('client_id', $ids)->orWhereIn('company_id', $companies);
        });
        if (in_array('order_id', $fields, true)) {
            self::exclude($query, 'order_id', $orders);
        }
        if ($table === 'order_transactions') {
            foreach (['wallet_transaction_id' => 'wallet_transactions', 'point_id' => 'points'] as $column => $source) {
                self::exclude($query, $column, DB::table($source)->select('id')
                    ->whereIn('user_id', $ids)->orWhereIn('order_id', $orders));
            }
        }
        if (in_array($table, ['payment_transactions', 'wallet_transactions', 'order_transactions'], true)) {
            // Older payment attempts may only share a checkout reference.
            $refs = (clone $orders)->select('transaction_id')->where('transaction_id', '<>', '');
            $refs->unionAll(DB::table('payment_transactions')->select('transaction_id')
                ->whereIn('user_id', $ids)->where('transaction_id', '<>', ''));
            $refs->unionAll(DB::table('wallet_transactions')->select('transaction_id')
                ->whereIn('user_id', $ids)->where('transaction_id', '<>', ''));
            self::exclude($query, 'transaction_id', $refs);
        }
    }

    private static function exclude(Builder $query, string $column, array|Builder $values): void
    {
        // Nullable relationships are common for cash sales and standalone top-ups.
        $query->where(fn (Builder $q) => $q->whereNull($column)->orWhereNotIn($column, $values));
    }
}

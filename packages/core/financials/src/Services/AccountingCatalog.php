<?php

namespace Core\Financials\Services;

final class AccountingCatalog
{
    // Only these columns can leave the application. Never serialize a model or gateway payload.
    private const FIELDS = [
        'orders' => 'reference_id type status client_id company_id branch_id city_id b2b_type pay_type online_payment_method coupon_id total_coupon order_price delivery_price total_price total_cost total_provider_invoice paid wallet_amount_used points_amount_used cash_amount_used card_amount_used cashback has_been_refunded b2b_profit lab_cost washer_cost transaction_id',
        'order_items' => 'order_id product_id product_price product_cost quantity width height wash_type final_delete',
        'order_adjustments' => 'order_id adjustment_type previous_total final_total value_delta',
        'invoices' => 'order_id invoice_number type subtotal vat_amount delivery_price total_coupon total_price filed_at',
        'order_invoices' => 'invoice_num order_id user_id',
        'order_transactions' => 'order_id type online_payment_method amount transaction_id point_id wallet_transaction_id',
        'payment_transactions' => 'order_id user_id transaction_id for stage gateway attempt_number wallet_bucket status succeeded_at amount fee payment_method',
        'wallet_transactions' => 'user_id order_id package_id type amount wallet_before wallet_after status transaction_id transaction_type wallet_bucket expired_at',
        'points' => 'user_id order_id operation amount expire_at',
        'companies' => 'name_ar name_en is_active',
        'contracts' => 'company_id client_id months_count month_fees start_date end_date',
        'financials' => 'company_id user_id reference_id amount type collection_date',
        'purchases' => 'item_id provider_id reference_id value_before_tax tax_value value_after_tax collection_date',
        'purchase_items' => 'name',
        'purchase_providers' => 'name',
        'fixed_costs' => 'name amount frequency date',
        'daily_financial_reports' => 'date ad_cost operating_expenses bank_balance',
    ];

    private const WITHOUT_SOFT_DELETES = ['order_adjustments', 'fixed_costs', 'daily_financial_reports'];

    public static function columns(): array
    {
        $catalog = [];
        foreach (self::FIELDS as $table => $columns) {
            $fields = explode(' ', "id $columns created_at updated_at");
            if (! in_array($table, self::WITHOUT_SOFT_DELETES, true)) {
                $fields[] = 'deleted_at';
            }
            $catalog[str_replace('_', '-', $table)] = $fields;
        }

        return $catalog;
    }
}

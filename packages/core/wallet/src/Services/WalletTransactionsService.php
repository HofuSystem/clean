<?php

namespace Core\Wallet\Services;

use Core\Comments\Services\CommentingService;
use Core\Settings\Services\SettingsService;
use Core\Users\Models\User;
use Core\Wallet\DataResources\Api\WalletTransactionResource;
use Core\Wallet\Models\WalletPackage;
use Core\Wallet\Models\WalletTransaction;
use Core\Wallet\DataResources\WalletTransactionsResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class WalletTransactionsService
{
    public function __construct(protected CommentingService $commentingService){}

    public function getTestAccountIds(): array
    {
        $testAccounts = SettingsService::getDataBaseSetting('testing_accounts') ?? [];
        if (is_string($testAccounts)) {
            $testAccounts = json_decode($testAccounts, true) ?? [];
        }
        return is_array($testAccounts) ? array_filter($testAccounts) : [];
    }

    public function selectable(string $key,string $value){
        $selected = ['id'];
        if(!in_array($key,[])){
            $selected[] = $key;
        }
        if(!in_array($value,[])){
            $selected[] = $value;
        }
        return WalletTransaction::select($selected)->get();
    }

    private function protectNanoHold(?int $id, ?string $type = null): void
    {
        if ($type === 'nano_hold' || ($id && WalletTransaction::whereKey($id)->where('transaction_type', 'nano_hold')->exists())) {
            throw ValidationException::withMessages(['transaction_type' => 'حجز النانو مؤقت وتتم تسويته من خلال الدفع فقط.']);
        }
    }

    public function storeOrUpdate(array $data = [],$id = null){
        $this->protectNanoHold($id, $data['transaction_type'] ?? null);
        $recordData = array_filter($data,fn($key) => in_array($key, ['type','amount','wallet_before','wallet_after','status','transaction_id','bank_name','account_number','iban_number','transaction_type','wallet_bucket','user_id','added_by_id','package_id','translations','expired_at','order_id','notes']),ARRAY_FILTER_USE_KEY);
        if(!isset($recordData['status'])){
            $recordData['status'] = 'accepted';
        }

        if (empty($recordData['order_id']) && !empty($data['order_reference'])) {
            $recordData['order_id'] = \Core\Orders\Models\Order::where('reference_id', trim($data['order_reference']))->value('id');
        }

        $record = WalletTransaction::updateOrCreate(['id' => $id],$recordData);

        // Send Push Notification if toggled
        if (!empty($data['send_notification']) && $record->user_id) {
            $user = User::find($record->user_id);
            if ($user) {
                $clientLang = $user->default_language ?: 'ar';
                $amountFormatted = number_format(abs((float) $record->amount), 2);
                $balanceFormatted = number_format((float) $user->wallet, 2);

                if ($record->type === 'withdraw') {
                    $title = trans('تحديث في رصيد المحفظة', [], $clientLang);
                    $message = trans('تم خصم :amount ر.س من رصيد محفظتك، رصيدك الحالي: :balance ر.س', [
                        'amount' => $amountFormatted,
                        'balance' => $balanceFormatted
                    ], $clientLang);
                } else {
                    $title = trans('رصيد جديد في محفظتك!', [], $clientLang);
                    $message = trans('تمت إضافة :amount ر.س إلى رصيد محفظتك، رصيدك الحالي: :balance ر.س', [
                        'amount' => $amountFormatted,
                        'balance' => $balanceFormatted
                    ], $clientLang);
                }

                $payloadData = [
                    'key'           => 'wallet',
                    'key_id'        => $record->id,
                    'type'          => $record->type,
                    'amount'        => $record->amount,
                    'title'         => $title,
                    'body'          => $message,
                ];

                try {
                    \Core\Notification\Models\Notification::create([
                        'types'     => json_encode(['apps']),
                        'for'       => 'users',
                        'for_data'  => json_encode([$user->id]),
                        'payload'   => json_encode($payloadData),
                        'title'     => $title,
                        'body'      => $message,
                        'sender_id' => auth()->id() ?? null,
                    ]);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return $record;
    }

    public function get(int $id){
        return  WalletTransaction::findOrFail($id);
    }

    public function delete(int $id,$final = false){
        $this->protectNanoHold($id);
        $record             = WalletTransaction::findOrFail($id);
        if($final){
            $record->forceDelete();
        }else{
            $record->delete();
        }
        return true;
    }

    public function dataTable($draw){
        $testAccounts = $this->getTestAccountIds();

        $recordsTotalQuery = WalletTransaction::query();
        if (!empty($testAccounts)) {
            $recordsTotalQuery->whereNotIn('user_id', $testAccounts);
        }
        $recordsTotal       = $recordsTotalQuery->count();
        $recordsFiltered    = WalletTransaction::search()->count();
        $records            = WalletTransaction::select(['id','type','amount','wallet_before','wallet_after','status','transaction_id','bank_name','account_number','iban_number','user_id','added_by_id','package_id','created_at','expired_at','order_id','transaction_type','wallet_bucket','notes'])
        ->with(['user:id,fullname,phone,email','addedBy:id,fullname,email','package:id,price,value','order:id,reference_id','orderTransaction.order:id,reference_id'])
        ->search()->dataTable()->get();

        return [
            'draw'              => $draw,
            'recordsTotal'      => $recordsTotal,
            'recordsFiltered'   => $recordsFiltered,
            'data'              => WalletTransactionsResource::collection($records)
        ];
    }

    public function getSummaryStats($period = 'all', $fromDate = null, $toDate = null)
    {
        $testAccounts = $this->getTestAccountIds();

        // 1. Total Current Balances of all active non-test clients (not bound by date)
        $usersQuery = \Illuminate\Support\Facades\DB::table('users')
            ->whereNull('deleted_at');
        if (!empty($testAccounts)) {
            $usersQuery->whereNotIn('id', $testAccounts);
        }
        $totalClientsBalance = (float) $usersQuery->sum('wallet');

        // Date constraints based on period
        $query = \Illuminate\Support\Facades\DB::table('wallet_transactions')
            ->whereNull('deleted_at');

        // Exclude testing accounts
        if (!empty($testAccounts)) {
            $query->whereNotIn('user_id', $testAccounts);
        }

        if ($period === 'custom' && ($fromDate || $toDate)) {
            if ($fromDate) {
                $query->whereDate('created_at', '>=', \Carbon\Carbon::parse($fromDate));
            }
            if ($toDate) {
                $query->whereDate('created_at', '<=', \Carbon\Carbon::parse($toDate));
            }
        } elseif ($period === 'today') {
            $query->whereDate('created_at', \Carbon\Carbon::today());
        } elseif ($period === 'this_month') {
            $query->whereBetween('created_at', [\Carbon\Carbon::now()->startOfMonth(), \Carbon\Carbon::now()->endOfMonth()]);
        } elseif ($period === 'last_month') {
            $query->whereBetween('created_at', [\Carbon\Carbon::now()->subMonth()->startOfMonth(), \Carbon\Carbon::now()->subMonth()->endOfMonth()]);
        } elseif ($period === 'last_3_months') {
            $query->where('created_at', '>=', \Carbon\Carbon::now()->subMonths(3)->startOfDay());
        } elseif ($period === 'this_year') {
            $query->whereBetween('created_at', [\Carbon\Carbon::now()->startOfYear(), \Carbon\Carbon::now()->endOfYear()]);
        }

        // Consolidated aggregate query in 1 single shot!
        $stats = (clone $query)->selectRaw("
            COALESCE(SUM(CASE WHEN (transaction_type IN ('charge', 'deposit', 'remaining_amount') OR package_id IS NOT NULL OR (type = 'deposit' AND (transaction_type IS NULL OR transaction_type NOT IN ('compensation_add', 'promotional_add', 'cashback', 'reward')))) THEN amount ELSE 0 END), 0) as total_recharge,
            COUNT(DISTINCT CASE WHEN (transaction_type IN ('charge', 'deposit', 'remaining_amount') OR package_id IS NOT NULL OR (type = 'deposit' AND (transaction_type IS NULL OR transaction_type NOT IN ('compensation_add', 'promotional_add', 'cashback', 'reward')))) THEN user_id ELSE NULL END) as recharge_users_count,

            COALESCE(SUM(CASE WHEN (transaction_type = 'order_payment' OR (type = 'withdraw' AND (transaction_type IS NULL OR transaction_type NOT IN ('expiry_deduction', 'manual_admin_deduction')))) THEN amount ELSE 0 END), 0) as total_paid_from_wallet,
            COUNT(CASE WHEN (transaction_type = 'order_payment' OR (type = 'withdraw' AND (transaction_type IS NULL OR transaction_type NOT IN ('expiry_deduction', 'manual_admin_deduction')))) THEN 1 ELSE NULL END) as paid_orders_count,

            COALESCE(SUM(CASE WHEN transaction_type IN ('promotional_add', 'cashback', 'reward') THEN amount ELSE 0 END), 0) as total_promotional,
            COUNT(DISTINCT CASE WHEN transaction_type IN ('promotional_add', 'cashback', 'reward') THEN user_id ELSE NULL END) as promo_users_count,

            COALESCE(SUM(CASE WHEN transaction_type = 'compensation_add' THEN amount ELSE 0 END), 0) as total_compensations,
            COUNT(CASE WHEN transaction_type = 'compensation_add' THEN 1 ELSE NULL END) as compensations_count
        ")->first();

        $totalPromotional = (float) ($stats->total_promotional ?? 0);
        $promoUsersCount = (int) ($stats->promo_users_count ?? 0);
        $avgPromotional = $promoUsersCount > 0 ? ($totalPromotional / $promoUsersCount) : 0;

        return [
            'total_clients_balance'   => $totalClientsBalance,
            'total_recharge'          => (float) ($stats->total_recharge ?? 0),
            'recharge_users_count'    => (int) ($stats->recharge_users_count ?? 0),
            'total_paid_from_wallet'  => (float) ($stats->total_paid_from_wallet ?? 0),
            'paid_orders_count'       => (int) ($stats->paid_orders_count ?? 0),
            'total_promotional'       => $totalPromotional,
            'avg_promotional_per_user'=> $avgPromotional,
            'total_compensations'     => (float) ($stats->total_compensations ?? 0),
            'compensations_count'     => (int) ($stats->compensations_count ?? 0),
        ];
    }

    public function order(array $list,$orderBy='order'){
        foreach ($list as  $value) {
            WalletTransaction::find($value['id'])->update([$orderBy=>$value['order']]);
        }
    }
    public function import(array $items){
        foreach ($items as  $index => $item) {
            $items[$index] = $this->storeOrUpdate($item,$item['id'] ?? null);
        }
        return $items;
    }
    public function comment(int $id,string $content,int | null $parent_id){
       return $this->commentingService->comment(
         WalletTransaction::class,
         $id,
         $content,
         request()->user()->id,
         $parent_id
       );
    }
    public function totalCount(){
        $testAccounts = $this->getTestAccountIds();
        $query = WalletTransaction::query();
        if (!empty($testAccounts)) {
            $query->whereNotIn('user_id', $testAccounts);
        }
        return $query->count();
    }
    public function trashCount(){
        $testAccounts = $this->getTestAccountIds();
        $query = WalletTransaction::onlyTrashed();
        if (!empty($testAccounts)) {
            $query->whereNotIn('user_id', $testAccounts);
        }
        return $query->count();
    }
    public function restore(int $id){
        $record = WalletTransaction::onlyTrashed()->findOrFail($id);
        $record->restore();
        return $record;
    }
    public function history($type = null)   {
        $user = auth('api')->user();
        $transactions = WalletTransaction::with('order')
        ->where('user_id',$user->id)
        ->when($type and in_array($type,['deposit','withdraw']),function($query) use ($type){
            $query->where('type',$type);
        })
        ->when($type and !in_array($type,['deposit','withdraw']),function($query) use ($type){
            $query->where('transaction_type',$type);
        })
        ->latest()->get();
        $data ['data'] = WalletTransactionResource::collection($transactions);
        $data ['wallet'] = $user->wallet;
        return $data;
     }

    public function charge(array $data,$user)
    {
        $quote = (new WalletChargePricing)->quote($data['amount'] ?? null, $data['check_id'] ?? null);
        $amount = $quote['credit_amount'];
        $wallet = $user->wallet;
        // Only trusted financial fields reach the ledger; input cannot override them.
        $transaction = $user->walletTransactions()->create([
            'amount' => $amount,
            'transaction_id' => $data['transaction_id'] ?? null,
            'package_id' => $quote['package_id'] ?? ($data['package_id'] ?? null),
            'type' => 'deposit',
            'wallet_before' => $wallet,
            'wallet_after' => $wallet + $amount,
            'transaction_type' => 'charge',
            // This service is reached only from the verified successful gateway
            // callback; the payment row is committed as success in the same DB transaction.
            'wallet_bucket' => 'funded',
            'added_by_id' => $user->id,
            'status' => 'accepted',
        ]);
        $transaction            = WalletTransactionResource::make($transaction);
        return $transaction;
    }

    public function withdraw(array $data, User $user)
    {
        $validated = Validator::make($data, [
            'amount' => 'required|integer|gte:1',
            'bank_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:255',
            'iban_number' => 'required|string|max:255',
        ])->validate();

        return DB::transaction(function () use ($validated, $user) {
            // Re-read under a lock: a second withdrawal must see the first one's balance.
            $user = User::whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $amount = (float) $validated['amount'];

            // Bank withdrawals may use funded money only. Pending withdrawals are
            // included so two concurrent requests cannot reserve the same balance.
            $fundedDeposits = (float) WalletTransaction::query()
                ->where('user_id', $user->id)
                ->where('type', 'deposit')
                ->where('status', 'accepted')
                ->where('wallet_bucket', 'funded')
                ->sum('amount');
            $reservedFundedWithdrawals = (float) WalletTransaction::query()
                ->where('user_id', $user->id)
                ->where('type', 'withdraw')
                ->whereIn('status', ['pending', 'accepted'])
                ->where('wallet_bucket', 'funded')
                ->sum('amount');
            $fundedAvailable = round(max(0, $fundedDeposits - $reservedFundedWithdrawals), 2);
            $withdrawableAmount = round(min($fundedAvailable, max(0, (float) $user->wallet)), 2);

            if ($amount > $withdrawableAmount) {
                throw ValidationException::withMessages(['amount' => trans('There is not enough balance')]);
            }
            $transaction = $user->walletTransactions()->create([
                'amount' => $amount,
                'bank_name' => $validated['bank_name'],
                'account_number' => $validated['account_number'],
                'iban_number' => $validated['iban_number'],
                'type' => 'withdraw',
                'transaction_type' => 'withdraw',
                'wallet_bucket' => 'funded',
                'status' => 'pending',
                'added_by_id' => $user->id,
                'wallet_before' => $user->wallet,
                'wallet_after' => $user->wallet - $amount,
            ]);
            // WalletTransactionObserver reserves the amount and updates the balance.
            return WalletTransactionResource::make($transaction);
        });
    }
    public static function updateUserWallet($userId){
        $depositWallet = WalletTransaction::where('user_id', $userId)
            ->where('type', 'deposit')->where('status', 'accepted')->sum('amount');
        // A pending bank withdrawal reserves funds; rejected/failed requests do not.
        $withdrawWallet = WalletTransaction::where('user_id', $userId)
            ->where('type', 'withdraw')->whereIn('status', ['pending', 'accepted'])->sum('amount');
        $user = User::find($userId);
        $currentWallet = $depositWallet - $withdrawWallet;
        if ($user) {
            $user->update(['wallet' => $currentWallet]);
        }
        return $currentWallet;
    }
}

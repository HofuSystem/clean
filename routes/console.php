<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('app:delete_old_week_notification')->weekly();
Schedule::command('app:send-inactive-new-users-notification')->dailyAt('10:00');
Schedule::command('app:send-abandoned-cart-notification')->everyFiveMinutes();
Schedule::command('app:send-inactive-after-order-notification')->dailyAt('11:00');
Schedule::command('app:send-feed-back')->hourly();
Schedule::command('app:handle-expired-wallet-transaction')->dailyAt('00:00');
Schedule::command('app:handle-expired-contract')->dailyAt('23:59');
Schedule::command('app:order-is-pending-payment-for-ten-minutes')->everyMinute();

Schedule::command('app:order-starts-pickup-in-one-hour')->everyMinute();
Schedule::command('app:order-starts-delivery-in-one-hour')->everyMinute();
Schedule::command('app:order-is-late-for-pickup')->everyMinute();
Schedule::command('app:order-is-late-for-delivery')->everyMinute();

Schedule::command('app:cart-has-been-left-for-more-than-ten-minutes')->everyMinute();
Schedule::command('app:short-performance-report')->dailyAt('23:59');
Schedule::command('app:daily-summary-off-added-or-removed-items')->dailyAt('23:59');
Schedule::command('app:send-celebrate-birthday-notification')->dailyAt('15:00');
Schedule::command('app:send-no-order-period-notification')->dailyAt('12:00');
Schedule::command('app:create-scheduled-orders')->dailyAt('18:00');
Schedule::command('app:prune-system-records')->dailyAt('02:00');
Schedule::command('analytics:send-outbox')->everyMinute()->withoutOverlapping(10);
Schedule::command('payments:reconcile-pending')->everyFiveMinutes()->withoutOverlapping(30);

\Illuminate\Support\Facades\Artisan::command('nano:expire-unused', function (\Core\Orders\Services\NanoCheckout $checkout) {
    $ids = $checkout->unused()->where('created_at', '<=', now()->subMinutes($checkout::START_MINUTES))
        ->orderBy('id')->limit(100)->pluck('id');
    foreach ($ids as $id) {
        try {
            $checkout->expireUnused($id);
        } catch (\Throwable $error) {
            report($error);
        }
    }
});
Schedule::command('nano:expire-unused')->everyFiveMinutes()->withoutOverlapping(10);
Schedule::command('model:prune', ['--model' => [\Core\Orders\Models\CheckoutEvent::class]])->dailyAt('02:15');
Schedule::command('telescope:prune --hours=48')->daily();

//queue
Schedule::command('queue:work database --queue=default --stop-when-empty --max-jobs=25 --max-time=300 --sleep=1 --tries=2 --timeout=80 --memory=256')
    ->everyMinute()
    ->withoutOverlapping(10);
Schedule::command('queue:prune-failed --hours=168')->dailyAt('02:30');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

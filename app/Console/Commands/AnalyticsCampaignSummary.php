<?php

namespace App\Console\Commands;

use Core\B2B\Models\B2bLead;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AnalyticsCampaignSummary extends Command
{
    protected $signature = 'analytics:campaign-summary
        {--from= : First day in YYYY-MM-DD}
        {--to= : Last day in YYYY-MM-DD}
        {--spend= : Optional CSV of daily campaign spend in SAR}
        {--json : Print aggregated results as JSON}';

    protected $description = 'Summarize confirmed laundry purchases and website company inquiries by recorded campaign';

    public function handle(): int
    {
        $dates = [
            'from' => $this->option('from') ?? today()->subDays(29)->toDateString(),
            'to' => $this->option('to') ?? today()->toDateString(),
        ];
        $validator = Validator::make($dates, ['from' => 'required|date_format:Y-m-d', 'to' => 'required|date_format:Y-m-d|after_or_equal:from']);
        if ($validator->fails()) {
            $this->error($validator->errors()->first());
            return self::INVALID;
        }
        $from = Carbon::parse($dates['from'])->startOfDay();
        $until = Carbon::parse($dates['to'])->addDay()->startOfDay();

        try {
            $spend = $this->option('spend') === null ? [] : $this->loadSpend($this->option('spend'), $dates);
        } catch (\InvalidArgumentException $exception) {
            $this->error($exception->getMessage());
            return self::INVALID;
        }

        $groups = [];
        $purchaseIds = DB::table('analytics_outbox')->where('destination', 'ga4')->where('event_name', 'purchase')
            ->whereNotNull('order_id')->where('payload->value', '>', 0)->where('created_at', '<', $until)
            ->selectRaw('MIN(id) AS id')->groupBy('order_id');
        $ranked = DB::table('analytics_outbox as events')
            ->joinSub($purchaseIds, 'purchases', 'events.id', '=', 'purchases.id')
            ->join('orders', 'orders.id', '=', 'events.order_id')
            ->whereNotNull('orders.client_id')->whereIn('orders.type', ['clothes', 'fastorder'])
            ->select('events.payload', 'events.created_at')
            ->selectRaw('ROW_NUMBER() OVER (PARTITION BY orders.client_id ORDER BY events.created_at, events.id) AS purchase_number');

        foreach (DB::query()->fromSub($ranked, 'ranked')->where('created_at', '>=', $from)->cursor() as $order) {
            $payload = json_decode($order->payload, true);
            $firstTouch = $payload['branch_first'] ?? [];
            $group = $this->group($groups, $firstTouch['channel'] ?? null, $firstTouch['campaign'] ?? null);
            $groups[$group]['paid_orders']++;
            $groups[$group]['first_recorded_buyers'] += (int) $order->purchase_number === 1 ? 1 : 0;
        }

        foreach (B2bLead::query()->where('created_at', '>=', $from)->where('created_at', '<', $until)
            ->select('campaign')->cursor() as $lead) {
            $group = $this->group($groups, $lead->campaign['utm_source'] ?? null, $lead->campaign['utm_campaign'] ?? null);
            $groups[$group]['b2b_leads']++;
        }
        foreach ($spend as $campaign) {
            $group = $this->group($groups, $campaign['source'], $campaign['campaign']);
            $groups[$group]['spend_sar'] = $campaign['cents'] / 100;
            if ($groups[$group]['first_recorded_buyers'] > 0) {
                $groups[$group]['cac_sar'] = round($groups[$group]['spend_sar'] / $groups[$group]['first_recorded_buyers'], 2);
            }
        }
        ksort($groups);

        if ($this->option('json')) {
            $this->line(json_encode(array_values($groups), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } else {
            $this->table(['Source', 'Campaign', 'Paid orders', 'First recorded buyers', 'Company inquiries', 'Spend (SAR)', 'CAC (SAR)'], array_values($groups));
        }

        return self::SUCCESS;
    }

    private function group(array &$groups, mixed $source, mixed $campaign): string
    {
        $source = $this->campaignLabel($source);
        $campaign = $this->campaignLabel($campaign);
        $key = $source.'|'.$campaign;
        $groups[$key] ??= [
            'source' => $source,
            'campaign' => $campaign,
            'paid_orders' => 0,
            'first_recorded_buyers' => 0,
            'b2b_leads' => 0,
            'spend_sar' => null,
            'cac_sar' => null,
        ];
        return $key;
    }

    private function campaignLabel(mixed $value): string
    {
        return is_string($value) && mb_strlen($value) <= 100 && preg_match('/^[\p{L}\p{N} _.-]+$/uD', $value)
            ? $value : '(unattributed)';
    }

    private function loadSpend(string $path, array $dates): array
    {
        $file = is_file($path) && is_readable($path) ? fopen($path, 'r') : false;
        if (!$file) {
            throw new \InvalidArgumentException('Unable to read the spend CSV.');
        }

        try {
            $header = fgetcsv($file, escape: '');
            if ($header) {
                $header[0] = ltrim((string) $header[0], "\xEF\xBB\xBF");
            }
            if ($header !== ['date', 'source', 'campaign', 'currency', 'spend']) {
                throw new \InvalidArgumentException('Expected CSV header: date,source,campaign,currency,spend');
            }
            $records = [];
            $seen = [];
            $line = 1;
            while (($row = fgetcsv($file, escape: '')) !== false) {
                $line++;
                if ($row === [null]) {
                    continue;
                }
                [$date, $source, $campaign, $currency, $spend] = array_pad($row, 5, null);
                if (count($row) !== 5 || !is_string($date) || !is_string($spend)
                    || Validator::make(['date' => $date], ['date' => 'required|date_format:Y-m-d'])->fails()
                    || $currency !== 'SAR' || !preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $spend)
                    || $this->campaignLabel($source) === '(unattributed)'
                    || $this->campaignLabel($campaign) === '(unattributed)') {
                    throw new \InvalidArgumentException('Invalid SAR spend row at line '.$line.'.');
                }
                if ($date < $dates['from'] || $date > $dates['to']) {
                    continue;
                }
                $key = $source.'|'.$campaign;
                if (isset($seen[$date.'|'.$key])) {
                    throw new \InvalidArgumentException('Duplicate daily campaign spend at line '.$line.'.');
                }
                $seen[$date.'|'.$key] = true;
                $records[$key] ??= ['source' => $source, 'campaign' => $campaign, 'cents' => 0];
                $records[$key]['cents'] += (int) round((float) $spend * 100);
            }

            return $records;
        } finally {
            fclose($file);
        }
    }
}

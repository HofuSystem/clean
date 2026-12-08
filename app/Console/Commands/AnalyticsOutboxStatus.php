<?php

namespace App\Console\Commands;

use Core\Orders\Models\AnalyticsOutbox;
use Illuminate\Console\Command;

class AnalyticsOutboxStatus extends Command
{
    protected $signature = 'analytics:outbox-status {--json : Print aggregated results as JSON}';

    protected $description = 'Show aggregate analytics delivery status without event payloads or customer data';

    public function handle(): int
    {
        $rows = AnalyticsOutbox::query()
            ->select('destination', 'status', 'event_name')
            ->selectRaw('COUNT(*) AS total, MIN(created_at) AS oldest, MAX(created_at) AS newest')
            ->groupBy('destination', 'status', 'event_name')
            ->orderBy('destination')->orderBy('status')->orderBy('event_name')
            ->get()->map(fn ($row) => [
                'destination' => $row->destination,
                'status' => $row->status,
                'event_name' => $row->event_name,
                'total' => (int) $row->total,
                'oldest' => $row->oldest,
                'newest' => $row->newest,
            ])->all();

        if ($this->option('json')) {
            $this->line(json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        } else {
            $this->table(['Destination', 'Status', 'Event', 'Count', 'Oldest', 'Newest'], $rows);
        }

        return self::SUCCESS;
    }
}

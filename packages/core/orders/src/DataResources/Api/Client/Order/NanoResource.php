<?php

namespace Core\Orders\DataResources\Api\Client\Order;

use Illuminate\Http\Resources\Json\JsonResource;

class NanoResource extends JsonResource
{
    public function toArray($request): array
    {
        $detail = $this->nanoDetail;
        $original = $detail->original;
        unset($original['fingerprint']);
        $original['photos'] = array_map(fn ($index) => url("api/client/nano/orders/{$this->id}/photos/$index"), array_keys($original['photos']));
        $quote = $this->nanoQuote;
        $visible = $quote && $quote->state !== 'withdrawn';

        return [
            'id' => $this->id, 'reference_id' => $this->reference_id, 'type' => 'nano', 'status' => $this->status,
            'service' => $detail->service, 'created_at' => $this->created_at, 'original' => $original, 'note' => $this->note,
            'inspection_at' => $detail->inspection_at, 'cancel_reason' => $this->admin_cancel_reason,
            'history' => array_map(fn ($row) => array_intersect_key($row, ['status' => 1, 'at' => 1]), $detail->history),
            'quote' => $visible ? $quote->only(['id', 'lines', 'gross', 'execute_at', 'execute_to', 'note', 'state', 'accepted_at']) : null,
            'checkout' => $visible ? $quote->checkout : null,
            'hide_payment_option' => $this->status !== 'awaiting_approval',
            'total_price' => $visible ? ($quote->checkout['total'] ?? $quote->gross) : null, 'paid' => (float) $this->paid,
        ];
    }
}

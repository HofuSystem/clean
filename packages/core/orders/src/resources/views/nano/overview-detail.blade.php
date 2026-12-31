@php
    $labels = \Core\Orders\Controllers\Dashboard\NanoController::LABELS;
    $quote = $order->nanoQuote;
    $original = $order->nanoDetail->original;
    $detail = $order->nanoDetail;
    $action = route('dashboard.nano.update',$order->id);
    $next = ($quote?->state === 'paying' || !$canUpdate) ? [] : (\Core\Orders\Services\NanoWorkflow::NEXT[$order->status] ?? []);
    $lines = $quote?->lines ?? $original['lines'];
    $amount = $quote?->checkout['total'] ?? $quote?->gross ?? $original['estimate'];
@endphp
<aside class="nano-overview__detail" aria-label="تفاصيل الطلب {{ $order->reference_id }}">
    <header class="nano-detail__header">
        <span class="nano-chip nano-chip--amber">{{ $labels[$order->status] ?? $order->status }}</span>
        <bdi>{{ $order->reference_id }}</bdi>
    </header>
    <h2>{{ $service['ar'] }}</h2>
    <p class="nano-detail__muted">{{ $order->client?->fullname }} · {{ $order->district?->name }}</p>
    <dl class="nano-detail__fields">
        <dt>الحالة</dt>
        <dd>{{ $labels[$order->status] ?? $order->status }}</dd>
    </dl>
    <h3>بنود الطلب</h3>
    <table class="nano-detail__lines">
        <thead><tr><th scope="col">البند</th><th scope="col">الكمية</th><th scope="col">السعر</th><th scope="col">المجموع</th></tr></thead>
        <tbody>
            @foreach($lines as $line)
                <tr><td>{{ $line['ar'] }}</td><td>{{ $line['area'] ?? $line['quantity'] }}</td><td>{{ $line['unit_price'] ?? '—' }}</td><td>{{ $line['total'] ?? '—' }}</td></tr>
            @endforeach
        </tbody>
    </table>
    @if($original['photos'])
        <h3>صور المعاينة</h3>
        <div class="nano-detail__photos">
            @foreach($original['photos'] as $index=>$photo)
                <a href="{{ route('dashboard.nano.photo',[$order->id,$index]) }}"><img src="{{ route('dashboard.nano.photo',[$order->id,$index]) }}" alt="صورة المعاينة {{ $index+1 }}" loading="lazy"></a>
            @endforeach
        </div>
    @endif
    <dl class="nano-detail__fields">
        <dt>{{ $quote ? 'موعد التنفيذ المقترح' : 'موعد المعاينة المفضل' }}</dt>
        <dd><bdi>{{ $quote?->execute_at ?? $detail->inspection_at ?? $original['slot'] }}</bdi></dd>
        <dt>الإجمالي شامل الضريبة</dt>
        <dd class="nano-detail__total">{{ $amount === null ? 'بعد المعاينة' : number_format($amount,2).' ر.س' }}</dd>
        @if($quote?->note || $order->note)
            <dt>ملاحظة للعميل</dt><dd>{{ $quote?->note ?? $order->note }}</dd>
        @endif
    </dl>
    @if(in_array('awaiting_approval',$next,true))
        <details class="nano-detail__edit">
            <summary class="nano-overview__button">تعديل العرض وإرساله للعميل</summary>
            @include('orders::nano.actions',['next'=>['awaiting_approval']])
        </details>
    @elseif($canView)
        <a class="nano-overview__button" href="{{ route('dashboard.nano.show',$order->id) }}">إدارة الطلب</a>
    @endif
    <h3 class="nano-detail__history-title">سجل الطلب</h3>
    <ul class="nano-detail__history">
        @foreach(array_reverse($detail->history) as $event)
            <li><bdi>{{ substr(str_replace('T',' ',$event['at']),0,16) }}</bdi> · {{ $labels[$event['status']] ?? $event['status'] }}</li>
        @endforeach
    </ul>
    @if($quote)
        <div class="nano-detail__settlement">
            <h3>التسوية مع Smart Fabric</h3>
            <p>حالة الدفع {{ $quote->state === 'paid' ? 'مدفوع' : ($attempt ? 'قيد المتابعة' : 'بانتظار الدفع') }}</p>
            <p>المبلغ المحصل {{ number_format($order->paid,2) }} ر.س</p>
        </div>
    @endif
    @if(in_array('canceled',$next,true))
        <details class="nano-detail__cancel">
            <summary>إلغاء الطلب (اختيار السبب إجباري)</summary>
            <form method="post" action="{{ $action }}">
                @csrf
                <input type="hidden" name="status" value="canceled">
                <label for="nano-cancel-reason">سبب الإلغاء</label>
                <input class="form-control" id="nano-cancel-reason" name="reason" required maxlength="500">
                <button class="btn btn-outline-danger btn-sm mt-2">تأكيد الإلغاء</button>
            </form>
        </details>
    @endif
</aside>

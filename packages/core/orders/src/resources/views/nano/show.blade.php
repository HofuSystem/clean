@extends('orders::nano.layout')
@section('nano')
@php
    $labels = \Core\Orders\Controllers\Dashboard\NanoController::LABELS;
    $detail = $order->nanoDetail;
    $original = $detail->original;
    $address = $original['address'];
    $quote = $order->nanoQuote;
    $next = ($quote?->state==='paying') ? [] : (\Core\Orders\Services\NanoWorkflow::NEXT[$order->status] ?? []);
    $action = route('dashboard.nano.update',$order->id);
@endphp
<div class="row">
    <div class="col-lg-4">
        <section class="card card-body mb-4">
            <h2>{{ $service['ar'] }} <span class="badge badge-light-primary">{{ $labels[$order->status] }}</span></h2>
            <p class="text-muted mb-2">{{ $quote?->state === 'paid' ? 'طلب معتمد ومدفوع' : ($order->status === 'canceled' ? 'طلب ملغى' : 'طلب مبدئي') }}</p>
            <strong>{{ $order->client?->fullname }}</strong>
            <bdi>{{ $order->client?->phone }}</bdi>
            <p>{{ $order->district?->name }} {{ $address['name'] ?? '' }} {{ $address['location'] ?? '' }} {{ $address['description'] ?? '' }}</p>
            @if(isset($address['lat'],$address['lng']))
                <a href="https://www.google.com/maps?q={{ $address['lat'] }},{{ $address['lng'] }}" rel="noopener noreferrer" target="_blank">فتح الموقع</a>
            @endif
            <p>الموعد المفضل <bdi>{{ $original['slot'] }}</bdi></p>
            @if($detail->inspection_at)<p>المعاينة <bdi>{{ $detail->inspection_at }}</bdi></p>@endif
            <p>{{ $order->note }}</p>
            @if($original['facades'])<p>عدد الواجهات التقريبي {{ $original['facades'] }}</p>@endif
            <div class="d-flex flex-wrap gap-2">
                @foreach($original['photos'] as $i=>$path)
                    <a target="_blank" rel="noopener" href="{{ route('dashboard.nano.photo',[$order->id,$i]) }}"><img width="90" class="rounded" alt="صورة المعاينة {{ $i+1 }}" src="{{ route('dashboard.nano.photo',[$order->id,$i]) }}"></a>
                @endforeach
            </div>
        </section>
        <section class="card card-body mb-4"><h2>سجل الطلب</h2>
            @foreach($detail->history as $event)
                <p>{{ $labels[$event['status']] }} <small><bdi>{{ substr(str_replace('T',' ',$event['at']),0,16) }}</bdi></small></p>
            @endforeach
            {{ $order->admin_cancel_reason }}
        </section>
    </div>
    <div class="col-lg-8">
        <section class="card card-body mb-4">
            <h2>طلب العميل الأصلي</h2>
            @foreach($original['lines'] as $line)
                <p>{{ $line['ar'] }} × {{ $line['quantity'] }} @if($line['area']) · {{ $line['width'] }} × {{ $line['height'] }} م @endif</p>
            @endforeach
            تقديري · {{ $original['estimate'] ?? 'بعد المعاينة' }}
        </section>
        @if($quote)
            <section class="card card-body mb-4">
                <h2>عرض رقم {{ $quote->id }} · {{ ['open'=>'بانتظار الاعتماد','paying'=>'الدفع قيد المتابعة','paid'=>'مدفوع','withdrawn'=>'مسحوب'][$quote->state] }}</h2>
                @if($attempt && $quote->state==='paying')
                    <p>مرجع الدفع <bdi>{{ $attempt->transaction_id }}</bdi> · {{ $attempt->amount }} ريال</p>
                    @if($attempt->gateway_transaction_id)
                        <p>رقم فاتورة البوابة <bdi>{{ $attempt->gateway_transaction_id }}</bdi></p>
                    @elseif($attempt->stage==='nano_submitted')
                        <p class="alert alert-warning">أُرسلت محاولة الدفع ولم يصل رقم الفاتورة بعد. إذا استمرت الحالة، راجع مرجع الدفع لدى البوابة قبل أي تحصيل آخر.</p>
                    @else
                        <p>لم يبدأ العميل الدفع بعد. ينتهي الرابط بعد 15 دقيقة من إنشائه.</p>
                    @endif
                @endif
                <p>التنفيذ <bdi>{{ $quote->execute_at }} – {{ $quote->execute_to }}</bdi></p>
                @foreach($quote->lines as $line)
                    <div>{{ $line['ar'] }} · {{ $line['area'] ?? $line['quantity'] }} {{ $line['area'] ? 'م²' : 'قطعة' }} × {{ $line['unit_price'] }} = {{ $line['total'] }} ريال</div>
                @endforeach
                <p>{{ $quote->note }}</p>
                <strong>الإجمالي {{ $quote->gross }} ريال · الخصم {{ $quote->checkout['discount'] ?? 0 }} · المدفوع {{ $order->paid }}</strong>
            </section>
        @endif
        @include('orders::nano.actions')
    </div>
</div>
@endsection

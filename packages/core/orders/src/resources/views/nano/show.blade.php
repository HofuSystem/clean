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
        @if(in_array('awaiting_approval',$next))
            <form class="card" method="post" action="{{ $action }}" id="quote-form">
                @csrf
                <input type="hidden" name="status" value="awaiting_approval">
                <h2>إرسال عرض سعر {{ $quote ? 'بديل' : '' }}</h2>
                <div id="lines">
                    @foreach($quote?->lines ?? $original['lines'] as $i=>$line)
                        <div class="row align-items-center border-bottom mb-2" data-line>
                            <label class="col-md-4">الصنف
                                <select required class="form-select" name="items[{{ $i }}][product_id]">
                                    @foreach($service['products'] as $item)
                                        <option value="{{ $item['id'] }}" data-price="{{ $item['price'] }}" @disabled($item['status']!=='active') @selected($item['id']===$line['product_id'])>{{ $item['ar'] }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @foreach(match($detail->service){'furniture'=>['quantity'=>'العدد'],'carpet'=>['height'=>'الطول','width'=>'العرض'],default=>['area'=>'المساحة م²']} + ['unit_price'=>'سعر الوحدة'] as $field=>$label)
                                <label class="col-md-2">{{ $label }}<input class="form-control" name="items[{{ $i }}][{{ $field }}]" value="{{ $line[$field] }}" type="number" step="{{ $field==='quantity'?1:0.01 }}" min="{{ $field==='quantity'?1:0.01 }}" required></label>
                            @endforeach
                            <button type="button" class="btn btn-outline-danger col-md-2" data-remove>حذف</button>
                        </div>
                    @endforeach
                </div>
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <button type="button" class="btn btn-outline-primary" id="add-line">إضافة بند</button>
                    <strong>الإجمالي شامل الضريبة <output id="sum"></output> ريال</strong>
                </div>
                <div class="row">
                    <label class="col-md-4">يوم التنفيذ<input name="execute_date" class="form-control" type="date" required></label>
                    <label class="col-md-4">من<input name="from" class="form-control" type="time" required></label>
                    <label class="col-md-4">إلى<input name="to" class="form-control" type="time" required></label>
                </div>
                <label>تفاصيل المعاينة للعميل<textarea class="form-control" name="note" maxlength="1000">{{ $quote?->note }}</textarea></label>
                <button class="btn btn-primary">حفظ وإرسال العرض للعميل</button>
            </form>
            <script>
                (() => {
                    const lines = document.getElementById('lines');
                    let counter = lines.children.length;
                    function total() {
                        let sum = 0;
                        for (const row of lines.children) {
                            let amount = 1;
                            for (const field of row.querySelectorAll('input')) amount *= Number(field.value);
                            sum += Math.round(amount * 100);
                        }
                        document.getElementById('sum').value = (sum/100).toFixed(2);
                    }
                    document.getElementById('add-line').onclick = () => {
                        const row = lines.firstElementChild.cloneNode(true);
                        for (const el of row.querySelectorAll('[name]')) {
                            el.name = el.name.replace(/\[\d+\]/, '['+counter+']');
                            if (el.tagName === 'INPUT') el.value = '';
                        }
                        counter++;
                        lines.append(row);
                        total();
                    };
                    lines.onclick = e => {
                        if (e.target.hasAttribute('data-remove') && lines.children.length>1) {
                            e.target.closest('[data-line]').remove();
                            total();
                        }
                    };
                    lines.onchange = ({target}) => {
                        if (target.tagName !== 'SELECT') return;
                        target.closest('[data-line]').querySelector('input[name$="[unit_price]"]').value = target.selectedOptions[0]?.dataset.price || '';
                        total();
                    };
                    lines.oninput = total;
                    total();
                })();
            </script>
        @endif
        @foreach($next as $status)
            @continue(in_array($status,['confirmed','awaiting_approval']))
            <form method="post" action="{{ $action }}" class="card">
                @csrf
                <input type="hidden" name="status" value="{{ $status }}">
                @if($status==='inspection_scheduled')
                    <label>موعد المعاينة<input class="form-control" name="inspection_at" type="datetime-local" required></label>
                @elseif($status==='canceled')
                    <label>سبب الإلغاء<input class="form-control" name="reason" required maxlength="500"></label>
                @endif
                <button class="btn {{ $status==='canceled'?'btn-outline-danger':'btn-primary' }}">{{ $status==='awaiting_pricing' ? 'تأكيد المعاينة والانتقال للتسعير' : ($status==='canceled' ? 'إلغاء الطلب' : 'تحديث إلى '.$labels[$status]) }}</button>
            </form>
        @endforeach
    </div>
</div>
@endsection

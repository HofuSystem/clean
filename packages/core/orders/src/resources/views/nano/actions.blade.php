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

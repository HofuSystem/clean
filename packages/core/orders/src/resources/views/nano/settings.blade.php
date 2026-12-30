@extends('orders::nano.layout')
@section('nano')
<form method="post" action="{{ route('dashboard.nano.save') }}" class="card">
    @csrf
    <h2>إتاحة الخدمة</h2>
    <label><input name="enabled" type="checkbox" value="1" @checked($config['enabled'])>إظهار تبويب النانو واستقبال طلبات جديدة</label>
    <div class="row">
        <label class="col-md-4">المدن المشمولة بالكامل
            <select class="form-select" name="cities[]" multiple required>
                @foreach($cities as $id=>$name)<option value="{{ $id }}" @selected(in_array($id,$config['cities']))>{{ $name }}</option>@endforeach
            </select>
        </label>
        <div class="col-md-4">الدفع بعد اعتماد العرض
            @foreach(['card'=>'الدفع الإلكتروني','wallet'=>'المحفظة','points'=>'النقاط'] as $key=>$method)
                <label><input type="checkbox" name="methods[]" value="{{ $key }}" @checked(in_array($key,$config['methods']))>{{ $method }}</label>
            @endforeach
        </div>
        <div class="col-md-4">
            <label>الحد الأقصى للصور<input class="form-control" name="max_photos" type="number" min="1" max="10" value="{{ $config['max_photos'] }}" required></label>
            <label>رابط صورة الغلاف<input class="form-control" name="banner" type="url" dir="ltr" value="{{ $config['banner'] }}"></label>
        </div>
        @foreach(['ar'=>'رسالة التواصل','en'=>'رسالة التواصل بالإنجليزية'] as $lang=>$label)
            <label class="col-md-6">{{ $label }}<textarea dir="auto" name="{{ $lang }}" class="form-control" required>{{ $config[$lang] }}</textarea></label>
        @endforeach
    </div>
    <h2>المواعيد المبدئية بتوقيت الرياض</h2>
    <p>اكتب كل فترة في سطر مستقل بصيغة <bdi>09:00-12:00</bdi>. تظهر المواعيد للأسبوعين القادمين.</p>
    <div class="row">
        @foreach($services as $key=>$service)
            <fieldset class="col-lg-6 mb-2"><legend class="fs-6">{{ $service['ar'] }}</legend>
                <div class="d-flex flex-wrap gap-2">
                    @foreach(['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'] as $day=>$name)
                        <label><input type="checkbox" name="schedule[{{ $key }}][days][]" value="{{ $day }}" @checked(in_array($day,$config['services'][$key]['days']))>{{ $name }}</label>
                    @endforeach
                </div>
                <textarea aria-label="فترات {{ $service['ar'] }}" name="schedule[{{ $key }}][slots]" rows="4" class="form-control" dir="ltr" required>{{ implode("\n",$config['services'][$key]['slots']) }}</textarea>
            </fieldset>
        @endforeach
    </div>
    <button class="btn btn-primary align-self-start mt-3">حفظ الإعدادات والمواعيد</button>
</form>
<h2 class="mt-4">الأقسام والمنتجات</h2>
<p>سعر الأثاث بالقطعة والسجاد بالمتر المربع. أسعار الرخام والتظليل إرشادية، وأدخل صفرًا لعرض عبارة «بعد المعاينة».</p>
@foreach($services as $key=>$service)
    <section class="card"><h3>{{ $service['ar'] }}</h3>
        @foreach(array_merge([$service],$service['products'],[[]]) as $item)
            <details class="border-bottom">
                <summary>{{ $loop->first ? 'تعديل القسم' : ($item['ar'] ?? '+ إضافة صنف') }}
                    @if($item && !$loop->first) · {{ $item['price'] ?? 'بعد المعاينة' }} @endif
                    @if(($item['status'] ?? '')==='not-active')<span class="badge">معطل</span>@endif
                </summary>
                <form class="row py-2" method="post" action="{{ route('dashboard.nano.catalog',$key) }}">
                    @csrf
                    <input type="hidden" name="kind" value="{{ $loop->first?'category':'product' }}">
                    @if(!$loop->first)
                        <input type="hidden" name="product_id" value="{{ $item['id'] ?? '' }}">
                        <label class="col-md-3">السعر شامل الضريبة<input name="price" class="form-control" type="number" min="0" step=".01" value="{{ $item['price'] ?? 0 }}" required></label>
                    @endif
                    <label class="col-md-3">الحالة<select class="form-select" name="status"><option value="active">مفعل</option><option value="not-active" @selected(($item['status'] ?? '')==='not-active')>معطل</option></select></label>
                    <label class="col-md-6">رابط الصورة<input class="form-control" type="url" name="image" dir="ltr" value="{{ $item['image'] ?? '' }}"></label>
                    @foreach(['ar'=>'بالعربية','en'=>'بالإنجليزية'] as $lang=>$label)
                        <label class="col-md-4">الاسم {{ $label }}<input dir="auto" class="form-control" name="{{ $lang }}" value="{{ $item[$lang] ?? '' }}" required></label>
                        <label class="col-md-8">الوصف {{ $label }}<input dir="auto" class="form-control" name="description_{{ $lang }}" value="{{ $item['description_'.$lang] ?? '' }}"></label>
                    @endforeach
                    @if(!$loop->first)
                        @foreach($config['cities'] as $city)
                            <label class="col-md-4">سعر خاص في {{ $cities[$city] ?? $city }}
                                <input type="number" min=".01" step=".01" class="form-control" placeholder="السعر الأساسي" name="city_prices[{{ $city }}]" value="{{ $item['city_prices'][$city] ?? '' }}">
                            </label>
                        @endforeach
                    @endif
                    <div><button class="btn btn-primary">حفظ</button></div>
                </form>
            </details>
        @endforeach
    </section>
@endforeach
@endsection

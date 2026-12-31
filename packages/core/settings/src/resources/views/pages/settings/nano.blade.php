<div class="tab-pane fade" id="pills-nano" role="tabpanel" aria-labelledby="pills-nano-tab" tabindex="0">
    <fieldset class="row g-4 mb-5">
        <legend class="fs-5 fw-bold">إتاحة الخدمة والدفع</legend>
        <div class="col-12">
            <div class="form-check form-switch">
                <input type="hidden" name="nano_tab" value="0">
                <input class="form-check-input" type="checkbox" name="nano_tab" id="nano_tab" value="1" @checked($nano['enabled'])>
                <label class="form-check-label" for="nano_tab">إظهار النانو واستقبال طلبات جديدة</label>
            </div>
        </div>
        <div class="col-md-6">
            <label for="nano_cities">مدن التغطية</label>
            <select class="form-select advance-select" multiple name="nano_cities[]" id="nano_cities">
                @foreach($cities as $city)
                    <option value="{{ $city->id }}" @selected(in_array($city->id,$nano['cities']))>{{ $city->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-6">
            <label for="nano_allowed_payment_methods">طرق الدفع بعد اعتماد عرض السعر</label>
            <select class="form-select advance-select" multiple name="nano_allowed_payment_methods[]" id="nano_allowed_payment_methods">
                @foreach(['card'=>'الدفع الإلكتروني','wallet'=>'المحفظة','points'=>'النقاط'] as $key=>$label)
                    <option value="{{ $key }}" @selected(in_array($key,$nano['methods']))>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </fieldset>
    <fieldset class="row g-4 mb-5">
        <legend class="fs-5 fw-bold">المعاينة والتواصل</legend>
        <label class="col-md-4" for="nano_max_photos">الحد الأقصى لصور المعاينة
            <input class="form-control" id="nano_max_photos" name="nano_max_photos" type="number" min="1" max="10" value="{{ $nano['max_photos'] }}">
        </label>
        <div class="w-100 m-0"></div>
        @foreach(['ar'=>'بالعربية','en'=>'بالإنجليزية'] as $lang=>$label)
            <label class="col-md-6" for="nano_contact_{{ $lang }}">رسالة التواصل {{ $label }}
                <textarea dir="auto" class="form-control" id="nano_contact_{{ $lang }}" maxlength="500" name="nano_contact_{{ $lang }}">{{ $nano[$lang] }}</textarea>
            </label>
        @endforeach
    </fieldset>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-light-primary" href="{{ route('dashboard.category-date-times.index',['type'=>'nano']) }}">فترات النانو</a>
        <a class="btn btn-light-primary" href="{{ route('dashboard.sliders.index',['type'=>'nano']) }}">بانرات النانو</a>
        <a class="btn btn-light-primary" href="{{ route('dashboard.categories.index',['type'=>'nano']) }}">أقسام النانو</a>
        <a class="btn btn-light-primary" href="{{ route('dashboard.products.index',['type'=>'nano']) }}">منتجات النانو</a>
    </div>
</div>

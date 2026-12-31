@extends('admin::layouts.dashboard')
@section('content')
<div class="container-fluid py-4" dir="rtl">
    <h1 class="fs-3 mb-5">فترات التوصيل</h1>
    @include('categories::pages.category-date-times.types')
    @if(session('nano_saved'))<div role="status" class="alert alert-success">{{ session('nano_saved') }}</div>@endif
    @if($errors->any())<div role="alert" class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card">
        <nav class="card-header nav nav-tabs align-items-center gap-2" aria-label="خدمات النانو">
            @foreach($services as $code=>$service)
                <a class="nav-link {{ $key===$code?'active fw-bold':'' }}" href="{{ route('dashboard.category-date-times.nano',['service'=>$code]) }}">{{ $service['ar'] }}</a>
            @endforeach
        </nav>
        <form method="post" action="{{ route('dashboard.category-date-times.nano.edit') }}">
            @csrf
            <input type="hidden" name="service" value="{{ $key }}">
            <div class="card-body">
                <fieldset class="mb-5">
                    <legend class="fs-5 fw-bold">أيام العمل</legend>
                    <div class="d-flex flex-wrap gap-4">
                        @foreach(['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت'] as $day=>$name)
                            <label class="d-inline-flex gap-2 align-items-center">
                                <input class="form-check-input m-0" type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day,old('days',$schedule['days'])))>{{ $name }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset>
                    <legend class="fs-5 fw-bold">فترات {{ $services[$key]['ar'] }}</legend>
                    <p>تظهر المواعيد المبدئية للأسبوعين القادمين بتوقيت الرياض. يؤكد الفريق الموعد مع العميل.</p>
                    <div id="nano-ranges">
                        @foreach(array_values(old('ranges',$ranges)) as $i=>$range)
                            <div class="row align-items-end g-3 mb-3">
                                @foreach(['from'=>'من','to'=>'إلى'] as $field=>$label)
                                    <label class="col-5 col-md-3">{{ $label }}
                                        <input class="form-control" type="time" name="ranges[{{ $i }}][{{ $field }}]" value="{{ $range[$field]??'' }}" required>
                                    </label>
                                @endforeach
                                <div class="col-2"><button class="btn btn-light-danger" type="button" data-remove>حذف</button></div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-light-primary" id="add-range">إضافة فترة</button>
                </fieldset>
            </div>
            <div class="card-footer"><button class="btn btn-primary">حفظ الأيام والفترات</button></div>
        </form>
    </div>
</div>
<script>
(() => {
    const rows = document.getElementById('nano-ranges');
    const add = document.getElementById('add-range');
    let next = rows.children.length;
    function refresh() {
        rows.querySelectorAll('[data-remove]').forEach(button => button.disabled = rows.children.length === 1);
        add.disabled = rows.children.length >= 48;
    }
    add.onclick = () => {
        const row = rows.firstElementChild.cloneNode(true);
        row.querySelectorAll('input').forEach(input => {
            input.name = input.name.replace(/^ranges\[\d+\]/,'ranges[' + next + ']');
            input.value = '';
        });
        rows.append(row);
        next++;
        refresh();
        row.querySelector('input').focus();
    };
    rows.onclick = event => {
        if (event.target.hasAttribute('data-remove') && rows.children.length > 1) {
            event.target.closest('.row').remove();
            refresh();
        }
    };
    refresh();
})();
</script>
@endsection

@extends('admin::layouts.dashboard')
@section('content')
@php
    $base = $product ? 'dashboard.products.nano' : 'dashboard.categories.nano';
    $url = $item ? route($base.'.edit',$item['id']) : route($base.'.create');
@endphp
<div class="container-fluid py-4" dir="rtl">
    <h1 class="fs-3 mb-5">{{ $title }}</h1>
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <form action="{{ $url }}" method="post" enctype="multipart/form-data" class="card">
        @csrf
        @if($item) @method('PUT') @endif
        <div class="card-body row g-4">
            @if(!$item)
                <label class="col-md-6">القسم
                    <select class="form-select" name="service" required>
                        @foreach($services as $key=>$service)
                            <option value="{{ $key }}" @selected(old('service',$selected)===$key)>{{ $service['ar'] }}</option>
                        @endforeach
                    </select>
                </label>
            @else
                <input type="hidden" name="service" value="{{ $selected }}">
                <div class="col-md-6">القسم<strong class="d-block mt-3">{{ $services[$selected]['ar'] }}</strong></div>
            @endif
            <label class="col-md-6">الحالة
                <select name="status" class="form-select">
                    <option value="active">مفعّل</option>
                    <option value="not-active" @selected(old('status',$item['status']??'')==='not-active')>معطّل</option>
                </select>
            </label>
            @foreach(['ar'=>'بالعربية','en'=>'بالإنجليزية'] as $lang=>$label)
                <div class="col-md-6">
                    <label class="w-100 mb-4">الاسم {{ $label }}<input class="form-control" name="{{ $lang }}" value="{{ old($lang,$item[$lang]??'') }}" maxlength="255" dir="auto" required></label>
                    <label class="w-100">الوصف {{ $label }}<textarea class="form-control" name="description_{{ $lang }}" rows="3" maxlength="1000" dir="auto">{{ old('description_'.$lang,$item['description_'.$lang]??'') }}</textarea></label>
                </div>
            @endforeach
            <label class="col-md-6">الصورة<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control"></label>
            <label class="col-md-6">أو رابط الصورة<input class="form-control" type="url" name="image" dir="ltr" value="{{ old('image',$item['image']??'') }}"></label>
            @if($product)
                <fieldset class="col-12 border-top pt-4">
                    <legend class="fs-5 fw-bold">الأسعار شاملة الضريبة</legend>
                    <p>الأثاث بالقطعة وباقي الخدمات بالمتر المربع. يمكن إدخال صفر للرخام والتظليل لتحديد السعر بعد المعاينة.</p>
                    <div class="row g-3">
                        <label class="col-md-4">السعر الأساسي بالريال<input type="number" class="form-control" name="price" min="0" step="0.01" value="{{ old('price',$item['price']??0) }}" required></label>
                        @foreach($cities as $city=>$name)
                            <label class="col-md-4">سعر {{ $name }}<input type="number" min="0.01" step="0.01" class="form-control" placeholder="السعر الأساسي" name="city_prices[{{ $city }}]" value="{{ old('city_prices.'.$city,$item['city_prices'][$city]??'') }}"></label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>
        <div class="card-footer d-flex gap-3"><button class="btn btn-primary">حفظ</button><a class="btn btn-light" href="{{ route($base) }}">إلغاء</a></div>
    </form>
</div>
@endsection

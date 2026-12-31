@extends('admin::layouts.dashboard')
@section('content')
@php
    $base = $product ? 'dashboard.products.nano' : 'dashboard.categories.nano';
    $filter = request('service');
    $search = trim((string) request('q'));
@endphp
<div class="container-fluid py-4" dir="rtl">
    <div class="d-flex align-items-center flex-wrap gap-3 mb-5">
        <h1 class="fs-3 mb-0 flex-grow-1">{{ $title }}</h1>
        @if($product)
            <a class="btn btn-primary" href="{{ route($base.'.create', ['service'=>$filter]) }}">إضافة منتج</a>
        @endif
    </div>
    @if(session('nano_saved'))<div role="status" class="alert alert-success">{{ session('nano_saved') }}</div>@endif
    <div class="card">
        @if($product)
            <form method="get" class="card-header align-items-center gap-3 py-3">
                <input class="form-control w-auto" type="search" name="q" value="{{ $search }}" aria-label="اسم المنتج" placeholder="البحث باسم المنتج">
                <select class="form-select w-auto" name="service" aria-label="القسم">
                    <option value="">جميع الأقسام</option>
                    @foreach($services as $key=>$service)
                        <option value="{{ $key }}" @selected($filter===$key)>{{ $service['ar'] }}</option>
                    @endforeach
                </select>
                <button class="btn btn-light-primary">بحث</button>
                <a href="{{ route($base) }}" class="btn btn-link">مسح الفلاتر</a>
            </form>
        @endif
        <div class="card-body table-responsive">
            <table class="table table-row-bordered align-middle text-nowrap">
                <thead><tr class="fw-bold text-muted">
                    <th>{{ $product?'المنتج':'القسم' }}</th>
                    @if($product)<th>القسم</th><th>السعر الأساسي شامل الضريبة</th>@else<th>عدد المنتجات</th>@endif
                    <th>الحالة</th><th>الإجراءات</th>
                </tr></thead>
                <tbody>
                @php($count = 0)
                @foreach($services as $key=>$service)
                    @continue($product && $filter && $filter!==$key)
                    @foreach($product ? $service['products'] : [$service] as $item)
                        @continue($product && $search!=='' && mb_stripos($item['ar'].' '.$item['en'],$search)===false)
                        @php($count++)
                        <tr>
                            <td>
                                <div class="d-flex align-items-center gap-3">
                                    @if($item['image'])<img class="rounded" width="44" height="44" style="object-fit:cover" src="{{ $item['image'] }}" alt="">@endif
                                    <div><strong>{{ $item['ar'] }}</strong><small class="d-block text-muted">{{ $item['en'] }}</small></div>
                                </div>
                            </td>
                            @if($product)
                                <td>{{ $service['ar'] }}</td>
                                <td>{{ $item['price'] ? number_format($item['price'],2).' ريال / '.($key==='furniture'?'قطعة':'م²') : 'بعد المعاينة' }}</td>
                            @else
                                <td><a href="{{ route('dashboard.products.nano',['service'=>$key]) }}">{{ count($service['products']) }} منتجات</a></td>
                            @endif
                            <td><span class="badge {{ $item['status']==='active'?'badge-light-success':'badge-light-secondary' }}">{{ $item['status']==='active'?'مفعّل':'معطّل' }}</span></td>
                            <td><a class="btn btn-sm btn-light-primary" href="{{ route($base.'.edit',$item['id']) }}">تعديل</a></td>
                        </tr>
                    @endforeach
                @endforeach
                @if(!$count)<tr><td colspan="5" class="text-center py-5">لا توجد نتائج</td></tr>@endif
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

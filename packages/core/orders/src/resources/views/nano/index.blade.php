@extends('orders::nano.layout')
@section('nano')
@php($labels = \Core\Orders\Controllers\Dashboard\NanoController::LABELS)
<div class="d-flex gap-2 flex-wrap mb-3">
    @foreach(['pending_contact','inspection_scheduled','awaiting_approval','confirmed','finished'] as $key)
        <a class="metric" href="{{ route('dashboard.nano.index',['status'=>$key]) }}">{{ $labels[$key] }}<strong>{{ $counts[$key] ?? 0 }}</strong></a>
    @endforeach
</div>
<div class="card">
    <form class="d-flex flex-wrap gap-2 align-items-center mb-3">
        <input aria-label="رقم الطلب" name="reference" value="{{ request('reference') }}" placeholder="رقم الطلب" class="form-control w-auto">
        <select name="status" aria-label="الحالة" class="form-select w-auto">
            <option value="">كل الحالات</option>
            @foreach($labels as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn btn-primary">بحث</button>
    </form>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>رقم الطلب</th><th>العميل</th><th>الخدمة</th><th>الحي</th><th>الموعد</th><th>السعر بالريال</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->reference_id }}</td><td>{{ $order->client?->fullname }}</td>
                        <td>{{ \Core\Orders\Controllers\Dashboard\NanoController::SERVICES[$order->nanoDetail->service] }}</td>
                        <td>{{ $order->district?->name }}</td>
                        <td dir="ltr">{{ $order->nanoQuote?->execute_at ?? $order->nanoDetail->inspection_at ?? $order->nanoDetail->original['slot'] }}</td>
                        <td>{{ $order->nanoQuote?->checkout['total'] ?? $order->nanoQuote?->gross ?? $order->nanoDetail->original['estimate'] ?? 'بعد المعاينة' }}</td>
                        <td><span class="badge">{{ $labels[$order->status] ?? $order->status }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.nano.show',$order->id) }}">فتح</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-5 text-center">لا توجد طلبات مطابقة</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
</div>
@endsection

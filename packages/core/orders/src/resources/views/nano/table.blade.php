@php($labels = \Core\Orders\Controllers\Dashboard\NanoController::LABELS)
    <form action="{{ $listUrl }}" class="d-flex flex-wrap gap-2 align-items-center mb-3">
        @if($embedded)<input type="hidden" name="type" value="nano">@endif
        <input aria-label="رقم الطلب" name="reference" value="{{ request('reference') }}" placeholder="رقم الطلب" class="form-control w-auto">
        <select name="status" aria-label="الحالة" class="form-select w-auto">
            <option value="">كل الحالات</option>
            @foreach($labels as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach
        </select>
        <button class="btn btn-primary">بحث</button>
    </form>
    <div class="table-responsive">
        <table class="table align-middle text-center table-row-dashed fs-6 gy-5">
            <thead><tr class="bg-primary text-white"><th scope="col" class="text-white">رقم الطلب</th><th scope="col" class="text-white">العميل</th><th scope="col" class="text-white">الخدمة</th><th scope="col" class="text-white">الحي</th><th scope="col" class="text-white">الموعد</th><th scope="col" class="text-white">السعر بالريال</th><th scope="col" class="text-white">الحالة</th><th scope="col" class="text-white">الإجراء</th></tr></thead>
            <tbody>
                @forelse($orders as $order)
                    <tr>
                        <td>{{ $order->reference_id }}</td><td>{{ $order->client?->fullname }}</td>
                        <td>{{ \Core\Orders\Controllers\Dashboard\NanoController::SERVICES[$order->nanoDetail->service] }}</td>
                        <td>{{ $order->district?->name }}</td>
                        <td dir="ltr">{{ $order->nanoQuote?->execute_at ?? $order->nanoDetail->inspection_at ?? $order->nanoDetail->original['slot'] }}</td>
                        <td>{{ $order->nanoQuote?->checkout['total'] ?? $order->nanoQuote?->gross ?? $order->nanoDetail->original['estimate'] ?? 'بعد المعاينة' }}</td>
                        <td><span class="badge badge-light-primary">{{ $labels[$order->status] ?? $order->status }}</span></td>
                        <td><a class="btn btn-sm btn-outline-primary" href="{{ route('dashboard.nano.show',$order->id) }}">فتح</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="py-5 text-center">لا توجد طلبات مطابقة</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}

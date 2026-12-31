@extends('admin::layouts.dashboard')
@section('content')
@php
    $labels = \Core\Orders\Controllers\Dashboard\NanoController::LABELS;
    $services = \Core\Orders\Controllers\Dashboard\NanoController::SERVICES;
    $url = ['type'=>'nano', 'nano_overview'=>1];
    $metrics = [
        'pending_contact'=>[$labels['pending_contact'],$counts['pending_contact']??0,'amber'],
        'inspection_scheduled'=>[$labels['inspection_scheduled'],$counts['inspection_scheduled']??0,'blue'],
        'awaiting_approval'=>[$labels['awaiting_approval'],$counts['awaiting_approval']??0,'navy'],
        'confirmed'=>['مؤكدة',$counts['confirmed']??0,'green'],
        'finished'=>['منفذة هذا الشهر',$finishedThisMonth,'navy'],
    ];
@endphp
<div class="nano-overview" dir="rtl" lang="ar">
    @if(session('nano_saved'))<div class="alert alert-success" role="status">{{ session('nano_saved') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
    <header class="nano-overview__header">
        <div>
            <h1>طلبات النانو</h1>
            <p>بالتنسيق مع Smart Fabric</p>
        </div>
        @can('dashboard.orders.export')
            <a class="nano-overview__button" href="{{ route('dashboard.orders.export',['type'=>'nano','trash'=>request('trash')]) }}">تصدير</a>
        @endcan
    </header>
    <div class="nano-overview__metrics" aria-label="حالات طلبات النانو">
        @foreach($metrics as $status=>[$label,$count,$tone])
            <a class="nano-overview__metric" href="{{ route('dashboard.orders.index', $url + ['status'=>$status,'month'=>$status==='finished'?1:null]) }}"
                @if(request('status')===$status) aria-current="true" @endif>
                <span>{{ $label }}</span><strong class="nano-ink-{{ $tone }}">{{ $count }}</strong>
            </a>
        @endforeach
    </div>
    <div class="nano-overview__grid">
        <section class="nano-overview__listing" aria-label="قائمة الطلبات">
            @if(request('status') || request('trash'))
                <div class="nano-overview__filter">
                    {{ request('trash') ? 'الطلبات المحذوفة' : (request('month') ? 'منفذة هذا الشهر' : ($labels[request('status')] ?? '')) }}
                    <a href="{{ route('dashboard.orders.index',$url) }}">عرض جميع الطلبات</a>
                </div>
            @endif
            <div class="nano-overview__scroll">
                <table class="nano-overview__table">
                    <thead>
                        <tr>
                            @foreach(['رقم الطلب','العميل','الخدمة','الحي','الموعد','السعر','الحالة','منذ','الإجراء'] as $label)
                                <th scope="col">{{ $label }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($orders as $row)
                            @php
                                $rowQuote = $row->nanoQuote;
                                $rowOriginal = $row->nanoDetail?->original ?? [];
                                $rowUrl = route('dashboard.orders.index',$url + ['order'=>$row->id] + request()->only('page','status','month','trash'));
                                $tone = match($row->status) {
                                    'inspection_scheduled' => 'blue',
                                    'awaiting_approval' => 'amber',
                                    'confirmed','finished' => 'green',
                                    default => 'navy',
                                };
                                $amount = $rowQuote?->checkout['total'] ?? $rowQuote?->gross ?? $rowOriginal['estimate'] ?? null;
                            @endphp
                            <tr @class(['is-selected'=>$selected?->id===$row->id])>
                                <td><a href="{{ $rowUrl }}" @if($selected?->id===$row->id) aria-current="true" @endif><bdi>{{ $row->reference_id }}</bdi></a></td>
                                <td>{{ $row->client?->fullname ?? '—' }}</td>
                                <td class="nano-overview__service">{{ $services[$row->nanoDetail?->service] ?? '—' }}</td>
                                <td>{{ $row->district?->name ?? '—' }}</td>
                                <td><bdi>{{ $rowQuote?->execute_at ?? $row->nanoDetail?->inspection_at ?? $rowOriginal['slot'] ?? '—' }}</bdi></td>
                                <td>{{ $amount === null ? 'بعد المعاينة' : number_format($amount,2).' ر.س' }}</td>
                                <td><span class="nano-chip nano-chip--{{ $tone }}">{{ $labels[$row->status] ?? $row->status }}</span></td>
                                <td>{{ $row->created_at?->locale('ar')->diffForHumans() ?? '—' }}</td>
                                <td><a class="nano-overview__open" href="{{ $rowUrl }}">فتح</a></td>
                            </tr>
                        @empty
                            <tr><td class="nano-overview__empty" colspan="9">لا توجد طلبات مطابقة</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($orders->hasPages())<div class="nano-overview__pagination">{{ $orders->links() }}</div>@endif
        </section>
        @if($detail)
            @include('orders::nano.overview-detail',$detail)
        @else
            <aside class="nano-overview__detail nano-overview__empty" aria-label="تفاصيل الطلب">
                {{ request('trash') ? 'هذه القائمة تعرض الطلبات المحذوفة.' : 'تفاصيل الطلب تظهر هنا عند اختياره.' }}
            </aside>
        @endif
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('control/core-assets/nano-overview.css') }}">
@endpush

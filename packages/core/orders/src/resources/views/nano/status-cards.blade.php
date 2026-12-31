@php($labels = \Core\Orders\Controllers\Dashboard\NanoController::LABELS)
<div class="row row-cols-1 row-cols-sm-2 row-cols-lg-5 g-2 mb-3" aria-label="حالات طلبات النانو">
    @foreach(['pending_contact','inspection_scheduled','awaiting_approval','confirmed','finished'] as $key)
        <div class="col">
            <a class="card card-body h-100 border rounded-3 text-primary p-3" href="{{ route('dashboard.orders.index',['type'=>'nano','nano_overview'=>1,'status'=>$key]) }}">
                <span class="fw-bold">{{ $labels[$key] }}</span>
                <strong class="d-block mt-1">{{ $counts[$key] ?? 0 }}</strong>
            </a>
        </div>
    @endforeach
</div>

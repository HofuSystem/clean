<ul class="nav nav-pills flex-row flex-wrap mb-3" id="pills-tab">
    <li class="nav-item">
        @isset($nanoOrders)
            <a class="nav-link" href="{{ route('dashboard.orders.index') }}">{{ trans('All') }}</a>
        @else
        <button data-type="all"
            class="nav-link  type-switch @if (!request()->has('type')) active @endif"
            id="pills-type-tab" data-bs-toggle="pill" data-bs-target="#pills-type" type="button"
            role="tab" aria-controls="pills-type" aria-selected="true">{{ trans('All') }}</button>
        @endisset
    </li>
    @foreach ($types->reject(fn ($type) => $type === 'nano') as $type)
        <li class="nav-item" role="presentation">
            @isset($nanoOrders)
                <a class="nav-link" href="{{ route('dashboard.orders.index',['type'=>$type]) }}">{{ trans($type) }}</a>
            @else
            <button data-type="{{ $type }}"
                class="nav-link  type-switch @if (request('type') == $type) active @endif"
                id="pills-{{ $type }}-tab" data-bs-toggle="pill"
                data-bs-target="#pills-{{ $type }}" type="button" role="tab"
                aria-controls="pills-{{ $type }}"
                aria-selected="true">{{ trans($type) }}</button>
            @endisset
        </li>
    @endforeach
    <li class="nav-item"><a class="nav-link {{ isset($nanoOrders) ? 'active' : '' }}" href="{{ route('dashboard.orders.index',['type'=>'nano']) }}" @if(isset($nanoOrders)) aria-current="page" @endif>طلبات النانو</a></li>
</ul>
